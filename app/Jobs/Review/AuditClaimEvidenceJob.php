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

class AuditClaimEvidenceJob implements ShouldQueue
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
            'progress_percentage' => 40,
            'current_stage_label' => 'Mengaudit konsistensi klaim-bukti dan kebaruan',
        ]);

        $chunksBySection = $session->chunks
            ->mapWithKeys(fn ($chunk): array => [$chunk->section_name => (string) $chunk->raw_text])
            ->all();

        $strictCalibration = in_array($session->target_tier, ['sinta_1_2', 'scopus_q1_q2'], true)
            ? 'Apply strict high-tier journal standards (SINTA 1-2 / Scopus Q1-Q2): explicitly reject novelty claims based solely on changing a dataset, geographic location, or minor case study without methodological or theoretical contribution.'
            : 'Apply balanced peer-review standards appropriate for the target journal tier while keeping all claims strictly evidence-anchored.';

        $languageRule = $session->output_language === 'en'
            ? 'Write forensic_analysis and suggested_comment in academic English. Keep verbatim_quote exactly in the original manuscript language.'
            : 'Tulis forensic_analysis dan suggested_comment dalam bahasa Indonesia akademik yang tegas dan konstruktif. Pertahankan verbatim_quote persis sesuai bahasa asli naskah.';

        $systemPrompt = implode("\n", [
            'You are a forensic academic peer reviewer auditing claim-to-evidence consistency and novelty.',
            $strictCalibration,
            $languageRule,
            'Return ONLY valid JSON: {"findings": [{"pillar": "claim_evidence"|"novelty", "severity": "critical"|"major"|"minor", "section_reference": "abstract"|"introduction"|"results_discussion"|"conclusion", "verbatim_quote": "exact 1-2 sentence quote copied verbatim from manuscript", "forensic_analysis": "...", "suggested_comment": "..."}]}.',
            'Every single finding MUST include an exact verbatim_quote copied word-for-word from the provided text. Do NOT invent quotes or produce generic unanchored comments.',
        ]);

        $userPrompt = json_encode([
            'target_tier' => $session->target_tier,
            'discipline' => $session->discipline,
            'sections' => [
                'abstract' => $chunksBySection['abstract'] ?? '',
                'introduction' => $chunksBySection['introduction'] ?? '',
                'results_discussion' => $chunksBySection['results_discussion'] ?? '',
                'conclusion' => $chunksBySection['conclusion'] ?? '',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $model = (string) config('services.sumopod.model_reasoning', 'deepseek-v4.1-flash:netra');
        $result = $client->chatJsonWithUsage($model, $systemPrompt, $userPrompt);
        $response = $result['data'];

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'claim_evidence',
            'model_name' => $result['model'],
            'prompt_tokens' => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'total_tokens' => $result['usage']['total_tokens'],
            'duration_ms' => $result['duration_ms'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'status' => 'completed',
        ]);

        ForensicFinding::where('review_session_id', $session->id)
            ->whereIn('pillar', ['claim_evidence', 'novelty'])
            ->delete();

        $allowedPillars = ['claim_evidence', 'novelty'];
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
                : 'claim_evidence';

            $severity = in_array(($item['severity'] ?? ''), $allowedSeverities, true)
                ? (string) $item['severity']
                : 'major';

            $fallbackSection = (string) ($item['section_reference'] ?? 'results_discussion');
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
            'current_stage_index' => 2,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
