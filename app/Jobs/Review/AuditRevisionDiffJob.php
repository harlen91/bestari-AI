<?php

namespace App\Jobs\Review;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Models\ForensicFinding;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Services\SumoPodClient;
use App\Support\VerbatimQuoteValidator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class AuditRevisionDiffJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(
        public string $sessionId
    ) {}

    public function handle(SumoPodClient $client): void
    {
        $session = ReviewSession::with(['chunks', 'parentSession.findings'])->find($this->sessionId);
        if (! $session) {
            return;
        }

        $parentFindings = $session->parentSession?->findings
            ?->where('is_included_in_report', true)
            ->values();

        if (! $parentFindings || $parentFindings->isEmpty()) {
            app()->call([new AuditClaimEvidenceJob($session->id), 'handle']);

            return;
        }

        $session->update([
            'status' => 'auditing',
            'progress_percentage' => 40,
            'current_stage_label' => 'Memverifikasi tindak lanjut revisi dan tanggapan penulis (Putaran '.$session->round_number.')',
        ]);

        $chunksBySection = $session->chunks
            ->mapWithKeys(fn ($chunk): array => [$chunk->section_name => (string) $chunk->raw_text])
            ->all();

        $languageRule = $session->output_language === 'en'
            ? 'Write forensic_analysis and suggested_comment in academic English. Keep verbatim_quote strictly copied from the revised manuscript text.'
            : 'Tulis forensic_analysis dan suggested_comment dalam bahasa Indonesia akademik yang tegas dan konstruktif. Pertahankan verbatim_quote persis sesuai teks naskah revisi.';

        $systemPrompt = implode("\n", [
            'You are a forensic academic peer reviewer verifying a Round-'.$session->round_number.' revised manuscript against prior Round-'.max(1, $session->round_number - 1).' findings and the author rebuttal letter.',
            'Evaluate EVERY parent finding in previous_findings carefully.',
            'Determine whether the author actually addressed each critique inside the revised manuscript text (do not trust the rebuttal alone without textual evidence).',
            'Mark resolution_status strictly as "resolved", "partial", or "unresolved".',
            $languageRule,
            'Return ONLY valid JSON: {"findings": [{"parent_finding_id": 123, "resolution_status": "resolved"|"partial"|"unresolved", "pillar": "claim_evidence"|"novelty"|"methodology"|"citation"|"editorial", "severity": "critical"|"major"|"minor"|"praise", "section_reference": "abstract"|"introduction"|"methods"|"results_discussion"|"conclusion"|"references", "verbatim_quote": "exact quote from revised manuscript if present, else empty string", "forensic_analysis": "...", "suggested_comment": "..."}]}.',
        ]);

        $previousFindingsPayload = $parentFindings->map(fn (ForensicFinding $finding): array => [
            'parent_finding_id' => $finding->id,
            'pillar' => $finding->pillar,
            'severity' => $finding->severity,
            'section_reference' => $finding->section_reference,
            'original_quote' => $finding->verbatim_quote,
            'original_analysis' => $finding->forensic_analysis,
            'original_comment' => $finding->suggested_comment,
        ])->all();

        $userPrompt = json_encode([
            'target_tier' => $session->target_tier,
            'discipline' => $session->discipline,
            'round_number' => $session->round_number,
            'author_rebuttal_text' => (string) ($session->author_rebuttal_text ?? ''),
            'previous_findings' => $previousFindingsPayload,
            'revised_sections' => $chunksBySection,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $model = (string) config('services.sumopod.model_reasoning', 'deepseek-v4.1-flash:netra');
        $result = $client->chatJsonWithUsage($model, $systemPrompt, $userPrompt);
        $response = $result['data'];

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'revision_diff',
            'model_name' => $result['model'],
            'prompt_tokens' => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'total_tokens' => $result['usage']['total_tokens'],
            'duration_ms' => $result['duration_ms'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'status' => 'completed',
        ]);

        ForensicFinding::where('review_session_id', $session->id)
            ->whereNotNull('parent_finding_id')
            ->delete();

        $parentById = $parentFindings->keyBy('id');
        $allowedPillars = ['claim_evidence', 'novelty', 'methodology', 'citation', 'editorial'];
        $allowedSeverities = ['critical', 'major', 'minor', 'praise'];
        $allowedResolutions = ['resolved', 'partial', 'unresolved'];

        foreach (($response['findings'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $parentId = isset($item['parent_finding_id']) ? (int) $item['parent_finding_id'] : null;
            $parent = $parentId ? $parentById->get($parentId) : null;

            if (! $parent) {
                continue;
            }

            $resolution = strtolower(trim((string) ($item['resolution_status'] ?? 'unresolved')));
            if (! in_array($resolution, $allowedResolutions, true)) {
                $resolution = 'unresolved';
            }

            $pillar = in_array(($item['pillar'] ?? ''), $allowedPillars, true)
                ? (string) $item['pillar']
                : $parent->pillar;

            $defaultSeverity = $resolution === 'resolved' ? 'praise' : $parent->severity;
            $severity = in_array(($item['severity'] ?? ''), $allowedSeverities, true)
                ? (string) $item['severity']
                : $defaultSeverity;

            $quote = trim((string) ($item['verbatim_quote'] ?? ''));
            $isAnchored = $quote !== '' && VerbatimQuoteValidator::isAnchored($quote, $chunksBySection);
            $fallbackSection = (string) ($item['section_reference'] ?? $parent->section_reference);
            $sectionRef = $isAnchored
                ? VerbatimQuoteValidator::findBestSection($quote, $chunksBySection, $fallbackSection)
                : $fallbackSection;

            ForensicFinding::create([
                'review_session_id' => $session->id,
                'parent_finding_id' => $parent->id,
                'pillar' => $pillar,
                'severity' => $severity,
                'section_reference' => $sectionRef,
                'verbatim_quote' => $isAnchored ? $quote : null,
                'forensic_analysis' => trim((string) ($item['forensic_analysis'] ?? '')),
                'suggested_comment' => trim((string) ($item['suggested_comment'] ?? '')),
                'is_included_in_report' => true,
                'is_deterministic' => false,
                'resolution_status' => $resolution,
            ]);
        }

        $session->update([
            'current_stage_index' => 2,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
