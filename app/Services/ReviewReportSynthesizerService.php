<?php

namespace App\Services;

use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;

class ReviewReportSynthesizerService
{
    public function __construct(
        protected SumoPodClient $client
    ) {}

    public function synthesize(ReviewSession $session, string $stageName = 'synthesize'): ReviewOutput
    {
        $session->loadMissing(['journalRubric', 'findings', 'output']);

        $includedFindings = $session->findings
            ->where('is_included_in_report', true)
            ->values();

        $criteria = $this->resolveCriteria($session);
        $languageInstruction = $session->output_language === 'en'
            ? 'Write all review output fields in clear, constructive academic English.'
            : 'Tulis seluruh isi laporan reviu dalam bahasa Indonesia akademik yang baku, konstruktif, dan objektif.';

        $revisionInstruction = $session->isRevisionRound()
            ? 'This is Revision Round '.$session->round_number.'. Summarize clearly which prior findings are resolved, partial, or unresolved based on resolution_status and author_rebuttal_text.'
            : '';

        $systemPrompt = implode("\n", array_filter([
            'You are a senior academic peer reviewer synthesizing forensic manuscript findings into a structured OJS review report.',
            $languageInstruction,
            $revisionInstruction,
            'Return ONLY valid JSON with keys:',
            '- recommended_decision: one of "accept", "minor", "major", "reject"',
            '- rubric_scores: array of objects with keys {key, label, score, max_score, justification}',
            '- comments_to_author: structured Markdown report organized clearly for OJS submission',
            '- confidential_to_editor: concise confidential editorial memo summarizing fatal risks and decision rationale',
            'Never use generic filler praise. Base every critique on the provided findings and verbatim quotes.',
        ]));

        $payload = [
            'manuscript_code' => $session->manuscript_code,
            'round_number' => $session->round_number,
            'target_tier' => $session->target_tier,
            'discipline' => $session->discipline,
            'author_rebuttal_text' => $session->author_rebuttal_text,
            'criteria_schema' => $criteria,
            'selected_findings' => $includedFindings->map(fn ($finding): array => [
                'pillar' => $finding->pillar,
                'severity' => $finding->severity,
                'section_reference' => $finding->section_reference,
                'verbatim_quote' => $finding->verbatim_quote,
                'forensic_analysis' => $finding->forensic_analysis,
                'suggested_comment' => $finding->suggested_comment,
                'resolution_status' => $finding->resolution_status,
                'is_deterministic' => (bool) $finding->is_deterministic,
            ])->all(),
        ];

        $model = (string) config('services.sumopod.model_fast', 'gemini-2.5-flash');
        $result = $this->client->chatJsonWithUsage(
            $model,
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
        );
        $response = $result['data'];

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => $stageName,
            'model_name' => $result['model'],
            'prompt_tokens' => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'total_tokens' => $result['usage']['total_tokens'],
            'duration_ms' => $result['duration_ms'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'status' => 'completed',
        ]);

        $allowedDecisions = ['accept', 'minor', 'major', 'reject'];
        $decision = strtolower(trim((string) ($response['recommended_decision'] ?? 'major')));
        if (! in_array($decision, $allowedDecisions, true)) {
            $decision = 'major';
        }

        $scores = $this->normalizeRubricScores($response['rubric_scores'] ?? [], $criteria);
        $commentsToAuthor = trim((string) ($response['comments_to_author'] ?? ''));
        $confidentialToEditor = trim((string) ($response['confidential_to_editor'] ?? ''));

        $output = ReviewOutput::updateOrCreate(
            ['review_session_id' => $session->id],
            [
                'rubric_scores' => $scores,
                'comments_to_author' => $commentsToAuthor,
                'confidential_to_editor' => $confidentialToEditor,
            ]
        );

        $session->update([
            'final_recommendation' => $decision,
        ]);

        return $output;
    }

    public function resolveCriteria(ReviewSession $session): array
    {
        $schema = $session->journalRubric?->criteria_schema;

        if (is_array($schema) && $schema !== []) {
            return array_values($schema);
        }

        return [
            ['key' => 'novelty', 'label' => 'Kebaruan & Orisinalitas', 'description' => 'Nilai kontribusi ilmiah naskah.', 'max_score' => 5, 'weight' => 25],
            ['key' => 'methodology', 'label' => 'Ketepatan Metodologi', 'description' => 'Replikabilitas dan validitas desain.', 'max_score' => 5, 'weight' => 25],
            ['key' => 'evidence', 'label' => 'Konsistensi Klaim & Bukti', 'description' => 'Kesesuaian hasil dengan klaim.', 'max_score' => 5, 'weight' => 20],
            ['key' => 'citation', 'label' => 'Kemutakhiran Sitasi', 'description' => 'Proporsi rujukan terbaru dan relevan.', 'max_score' => 5, 'weight' => 15],
            ['key' => 'clarity', 'label' => 'Kejelasan Editorial', 'description' => 'Struktur IMRaD dan ketepatan bahasa.', 'max_score' => 5, 'weight' => 15],
        ];
    }

    protected function normalizeRubricScores(mixed $rawScores, array $criteria): array
    {
        $indexed = [];
        if (is_array($rawScores)) {
            foreach ($rawScores as $row) {
                if (is_array($row) && isset($row['key'])) {
                    $indexed[(string) $row['key']] = $row;
                }
            }
        }

        $normalized = [];
        foreach ($criteria as $criterion) {
            $key = (string) ($criterion['key'] ?? '');
            $maxScore = max(1, (int) ($criterion['max_score'] ?? 5));
            $item = $indexed[$key] ?? [];
            $score = (int) ($item['score'] ?? 3);
            $score = max(1, min($maxScore, $score));

            $normalized[] = [
                'key' => $key,
                'label' => (string) ($criterion['label'] ?? $key),
                'score' => $score,
                'max_score' => $maxScore,
                'weight' => (int) ($criterion['weight'] ?? 0),
                'justification' => trim((string) ($item['justification'] ?? '')),
            ];
        }

        return $normalized;
    }
}
