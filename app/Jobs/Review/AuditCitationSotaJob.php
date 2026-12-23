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

class AuditCitationSotaJob implements ShouldQueue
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
        $session = ReviewSession::with('chunks')->find($this->sessionId);
        if (! $session) {
            return;
        }

        $session->update([
            'status' => 'auditing',
            'progress_percentage' => 85,
            'current_stage_label' => 'Mengevaluasi kemutakhiran sitasi 2022-2026 dan klaim SOTA',
        ]);

        $chunksBySection = $session->chunks
            ->mapWithKeys(fn ($chunk): array => [$chunk->section_name => (string) $chunk->raw_text])
            ->all();

        $referencesMeta = $session->chunks
            ->firstWhere('section_name', 'references')
            ?->extracted_metadata ?? [];

        $languageRule = $session->output_language === 'en'
            ? 'Write forensic_analysis and suggested_comment in academic English. Keep verbatim_quote exactly in the original manuscript language.'
            : 'Tulis forensic_analysis dan suggested_comment dalam bahasa Indonesia akademik yang tegas dan konstruktif. Pertahankan verbatim_quote persis sesuai bahasa asli naskah.';

        $systemPrompt = implode("\n", [
            'You are a forensic academic peer reviewer auditing citation currency (2022-2026), citation stuffing, and state-of-the-art (SOTA) claims.',
            'STRICT RULE: You must NOT claim to verify external DOIs, URLs, or external databases outside the provided input text.',
            'Use the deterministic reference statistics supplied in reference_metadata to assess recency honestly.',
            $languageRule,
            'Return ONLY valid JSON: {"findings": [{"pillar": "citation"|"editorial", "severity": "critical"|"major"|"minor", "section_reference": "introduction"|"references"|"results_discussion", "verbatim_quote": "exact 1-2 sentence quote or reference entry copied verbatim", "forensic_analysis": "...", "suggested_comment": "..."}]}.',
            'Every finding MUST include an exact verbatim_quote copied word-for-word from the manuscript text.',
        ]);

        $userPrompt = json_encode([
            'target_tier' => $session->target_tier,
            'discipline' => $session->discipline,
            'reference_metadata' => $referencesMeta,
            'citation_cross_check' => $referencesMeta['cross_check'] ?? null,
            'sections' => [
                'introduction' => $chunksBySection['introduction'] ?? '',
                'results_discussion' => $chunksBySection['results_discussion'] ?? '',
                'references' => $chunksBySection['references'] ?? '',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $model = (string) config('services.sumopod.model_fast', 'gemini-2.5-flash');
        $result = $client->chatJsonWithUsage($model, $systemPrompt, $userPrompt);
        $response = $result['data'];

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'citation_sota',
            'model_name' => $result['model'],
            'prompt_tokens' => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'total_tokens' => $result['usage']['total_tokens'],
            'duration_ms' => $result['duration_ms'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'status' => 'completed',
        ]);

        ForensicFinding::where('review_session_id', $session->id)
            ->whereIn('pillar', ['citation', 'editorial'])
            ->where('is_deterministic', false)
            ->delete();

        $allowedPillars = ['citation', 'editorial'];
        $allowedSeverities = ['critical', 'major', 'minor'];

        foreach (($response['findings'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $quote = trim((string) ($item['verbatim_quote'] ?? ''));
            if (! VerbatimQuoteValidator::isAnchored($quote, $chunksBySection)) {
                continue;
            }

            $pillar = in_array(($item['pillar'] ?? ''), $allowedPillars, true)
                ? (string) $item['pillar']
                : 'citation';

            $severity = in_array(($item['severity'] ?? ''), $allowedSeverities, true)
                ? (string) $item['severity']
                : 'minor';

            $fallbackSection = (string) ($item['section_reference'] ?? 'references');
            $sectionRef = VerbatimQuoteValidator::findBestSection($quote, $chunksBySection, $fallbackSection);

            ForensicFinding::create([
                'review_session_id' => $session->id,
                'pillar' => $pillar,
                'severity' => $severity,
                'section_reference' => $sectionRef,
                'verbatim_quote' => $quote,
                'forensic_analysis' => trim((string) ($item['forensic_analysis'] ?? '')),
                'suggested_comment' => trim((string) ($item['suggested_comment'] ?? '')),
                'is_included_in_report' => true,
            ]);
        }

        $session->update([
            'current_stage_index' => 4,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
