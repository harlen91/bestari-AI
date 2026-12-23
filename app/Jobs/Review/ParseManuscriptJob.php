<?php

namespace App\Jobs\Review;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Exceptions\ManuscriptParsingException;
use App\Models\ForensicFinding;
use App\Models\ManuscriptChunk;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Services\CitationCrossCheckService;
use App\Services\ManuscriptParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ParseManuscriptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(
        public string $sessionId
    ) {}

    public function handle(ManuscriptParserService $parser, CitationCrossCheckService $crossChecker): void
    {
        $session = ReviewSession::find($this->sessionId);
        if (! $session || ! $session->file_path) {
            throw new ManuscriptParsingException('Sesi atau berkas naskah tidak tersedia untuk diparsing.');
        }

        $session->update([
            'status' => 'parsing',
            'progress_percentage' => 15,
            'current_stage_label' => 'Mengekstrak teks dan memetakan struktur IMRaD',
        ]);

        $startedAt = hrtime(true);

        $absolutePath = Storage::disk('private')->path($session->file_path);
        $extension = pathinfo($session->file_path, PATHINFO_EXTENSION);

        $sections = $parser->parse($absolutePath, $extension);

        $rawSectionsMap = [];
        foreach ($sections as $sectionName => $payload) {
            $rawSectionsMap[$sectionName] = (string) ($payload['raw_text'] ?? '');
        }
        $crossCheck = $crossChecker->analyze($rawSectionsMap);

        if (isset($sections['references'])) {
            $sections['references']['extracted_metadata']['cross_check'] = $crossCheck;
        }

        ManuscriptChunk::where('review_session_id', $session->id)->delete();

        foreach ($sections as $sectionName => $payload) {
            ManuscriptChunk::create([
                'review_session_id' => $session->id,
                'section_name' => $sectionName,
                'raw_text' => $payload['raw_text'],
                'extracted_metadata' => $payload['extracted_metadata'],
            ]);
        }

        ForensicFinding::where('review_session_id', $session->id)
            ->where('is_deterministic', true)
            ->delete();

        if ($crossCheck['in_text_count'] > 0) {
            $this->recordDeterministicCitationFindings($session, $crossCheck);
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'parse',
            'model_name' => null,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'duration_ms' => max(0, $durationMs),
            'estimated_cost_usd' => 0,
            'status' => 'completed',
        ]);

        $session->update([
            'current_stage_index' => 1,
        ]);
    }

    protected function recordDeterministicCitationFindings(ReviewSession $session, array $crossCheck): void
    {
        $isEnglish = $session->output_language === 'en';
        $styleLabel = $crossCheck['style'] === 'numeric' ? 'IEEE/numerik' : 'APA/Harvard';

        foreach (array_slice($crossCheck['orphan_citations'], 0, 3) as $orphan) {
            ForensicFinding::create([
                'review_session_id' => $session->id,
                'pillar' => 'citation',
                'severity' => 'major',
                'section_reference' => 'references',
                'verbatim_quote' => $orphan,
                'forensic_analysis' => $isEnglish
                    ? "Deterministic cross-check ({$styleLabel}) detected in-text citation {$orphan} without a matching entry in the References section."
                    : "Pemeriksaan silang deterministik ({$styleLabel}) menemukan sitasi dalam teks {$orphan} tanpa entri padanan pada Daftar Pustaka.",
                'suggested_comment' => $isEnglish
                    ? "Citation {$orphan} appears in the manuscript body but is missing from the References list. Please add the complete bibliographic entry or remove the unused citation."
                    : "Sitasi {$orphan} muncul pada isi naskah tetapi tidak ditemukan di Daftar Pustaka. Mohon lengkapi entri bibliografi atau hapus sitasi yang tidak terpakai.",
                'is_included_in_report' => true,
                'is_deterministic' => true,
            ]);
        }

        foreach (array_slice($crossCheck['uncited_references'], 0, 3) as $uncited) {
            ForensicFinding::create([
                'review_session_id' => $session->id,
                'pillar' => 'citation',
                'severity' => 'minor',
                'section_reference' => 'references',
                'verbatim_quote' => $uncited,
                'forensic_analysis' => $isEnglish
                    ? "Deterministic cross-check ({$styleLabel}) flagged this reference entry as never cited in the manuscript body."
                    : "Pemeriksaan silang deterministik ({$styleLabel}) menandai entri pustaka ini tidak pernah disitir pada isi naskah.",
                'suggested_comment' => $isEnglish
                    ? "The reference entry \"{$uncited}\" does not appear to be cited in the body text. Please cite it in the relevant section or remove it from the References list."
                    : "Entri pustaka \"{$uncited}\" tidak terdeteksi disitir pada isi naskah. Mohon sitir pada bagian yang relevan atau hapus dari Daftar Pustaka.",
                'is_included_in_report' => true,
                'is_deterministic' => true,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
