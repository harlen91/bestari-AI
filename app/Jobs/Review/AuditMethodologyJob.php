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

class AuditMethodologyJob implements ShouldQueue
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
            'progress_percentage' => 65,
            'current_stage_label' => 'Memeriksa replikabilitas metodologi dan validitas eksperimen',
        ]);

        $chunksBySection = $session->chunks
            ->mapWithKeys(fn ($chunk): array => [$chunk->section_name => (string) $chunk->raw_text])
            ->all();

        $languageRule = $session->output_language === 'en'
            ? 'Write forensic_analysis and suggested_comment in academic English. Keep verbatim_quote exactly in the original manuscript language.'
            : 'Tulis forensic_analysis dan suggested_comment dalam bahasa Indonesia akademik yang tegas dan konstruktif. Pertahankan verbatim_quote persis sesuai bahasa asli naskah.';

        $systemPrompt = implode("\n", [
            'You are a forensic academic peer reviewer auditing research methodology.',
            'Inspect procedure replicability, parameter/hyperparameter completeness, potential data leakage, baseline fairness, statistical testing or ablation studies, and table/figure interpretation depth.',
            'Output at most ONE finding with severity "praise" for a genuinely strong methodological practice; all other findings must be "critical", "major", or "minor".',
            $languageRule,
            'Return ONLY valid JSON: {"findings": [{"pillar": "methodology", "severity": "critical"|"major"|"minor"|"praise", "section_reference": "methods"|"results_discussion", "verbatim_quote": "exact 1-2 sentence quote copied verbatim", "forensic_analysis": "...", "suggested_comment": "..."}]}.',
            'Every finding MUST include a verbatim_quote copied word-for-word from the manuscript text.',
        ]);

        $userPrompt = json_encode([
            'target_tier' => $session->target_tier,
            'discipline' => $session->discipline,
            'sections' => [
                'methods' => $chunksBySection['methods'] ?? '',
                'results_discussion' => $chunksBySection['results_discussion'] ?? '',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $model = (string) config('services.sumopod.model_reasoning', 'deepseek-v4.1-flash:netra');
        $result = $client->chatJsonWithUsage($model, $systemPrompt, $userPrompt);
        $response = $result['data'];

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'methodology',
            'model_name' => $result['model'],
            'prompt_tokens' => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'total_tokens' => $result['usage']['total_tokens'],
            'duration_ms' => $result['duration_ms'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'status' => 'completed',
        ]);

        ForensicFinding::where('review_session_id', $session->id)
            ->where('pillar', 'methodology')
            ->delete();

        $allowedSeverities = ['critical', 'major', 'minor', 'praise'];
        $praiseCount = 0;

        foreach (($response['findings'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $quote = trim((string) ($item['verbatim_quote'] ?? ''));
            if (! VerbatimQuoteValidator::isAnchored($quote, $chunksBySection)) {
                continue;
            }

            $severity = in_array(($item['severity'] ?? ''), $allowedSeverities, true)
                ? (string) $item['severity']
                : 'major';

            if ($severity === 'praise') {
                if ($praiseCount >= 1) {
                    continue;
                }
                $praiseCount++;
            }

            $fallbackSection = (string) ($item['section_reference'] ?? 'methods');
            $sectionRef = VerbatimQuoteValidator::findBestSection($quote, $chunksBySection, $fallbackSection);

            ForensicFinding::create([
                'review_session_id' => $session->id,
                'pillar' => 'methodology',
                'severity' => $severity,
                'section_reference' => $sectionRef,
                'verbatim_quote' => $quote,
                'forensic_analysis' => trim((string) ($item['forensic_analysis'] ?? '')),
                'suggested_comment' => trim((string) ($item['suggested_comment'] ?? '')),
                'is_included_in_report' => true,
            ]);
        }

        $session->update([
            'current_stage_index' => 3,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
