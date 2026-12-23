<?php

namespace Tests\Feature;

use App\Jobs\Review\AuditCitationSotaJob;
use App\Jobs\Review\ParseManuscriptJob;
use App\Models\ForensicFinding;
use App\Models\ManuscriptChunk;
use App\Models\ReviewSession;
use App\Models\User;
use App\Services\CitationCrossCheckService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class CitationCrossCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_ieee_numeric_orphan_and_uncited_references(): void
    {
        $service = new CitationCrossCheckService;

        $result = $service->analyze([
            'introduction' => 'Prior approaches improved accuracy [1] and robustness [3-4]. A recent claim cites [9] without listing it.',
            'methods' => 'We adapted the baseline protocol from [1].',
            'references' => implode("\n", [
                '[1] Smith, J. (2024). Neural baselines. IEEE Access.',
                '[2] Uncited, A. (2023). Unused study on signal processing. IEEE TSP.',
                '[3] Lee, K. (2025). Robust learning under shift. NeurIPS.',
                '[4] Doe, M. (2024). Evaluation benchmarks. ICML.',
            ]),
        ]);

        $this->assertSame('numeric', $result['style']);
        $this->assertSame(4, $result['in_text_count']);
        $this->assertSame(4, $result['reference_count']);
        $this->assertSame(['[9]'], $result['orphan_citations']);
        $this->assertCount(1, $result['uncited_references']);
        $this->assertStringContainsString('[2]', $result['uncited_references'][0]);
    }

    public function test_detects_apa_author_year_orphan_and_uncited_references(): void
    {
        $service = new CitationCrossCheckService;

        $result = $service->analyze([
            'introduction' => 'Several studies confirm this trend (Smith, 2024; Orphan, 2023). Furthermore, Doe et al. (2022) noted stability limits.',
            'references' => implode("\n", [
                'Smith, J. (2024). Deep learning models for forecasting. Journal of AI, 12(1), 1-15.',
                'Doe, M., & Lee, K. (2022). Stability limits in tabular data. Data Science Review, 5(2), 30-45.',
                'Forgotten, R. (2021). Legacy method never referenced in text. Old Journal, 2(1), 8-12.',
            ]),
        ]);

        $this->assertSame('author_year', $result['style']);
        $this->assertSame(3, $result['in_text_count']);
        $this->assertSame(3, $result['reference_count']);
        $this->assertContains('(Orphan, 2023)', $result['orphan_citations']);
        $this->assertCount(1, $result['uncited_references']);
        $this->assertStringContainsString('Forgotten', $result['uncited_references'][0]);
    }

    public function test_parse_job_saves_deterministic_findings_and_citation_job_preserves_them(): void
    {
        Storage::fake('private');
        config(['services.sumopod.api_key' => 'test-sumopod-key']);

        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText('This study extends earlier classification benchmarks [1] and evaluates cross-domain transfer performance [9].');
        $section->addText('Introduction');
        $section->addText('Robust cross-domain classification requires careful evaluation of statistical calibration and dataset shifts over time.');
        $section->addText('Methods');
        $section->addText('We applied standard stratified ten-fold cross-validation across identical data partitions for fair comparison.');
        $section->addText('Results and Discussion');
        $section->addText('The evaluated framework consistently matched baseline performance under controlled perturbation testing conditions.');
        $section->addText('Conclusion');
        $section->addText('Empirical results confirm consistent behavior on regional benchmark corpora across tested configurations.');
        $section->addText('References');
        $section->addText('[1] Smith, J. (2024). Classification benchmarks. Journal of Computing, 10(2), 10-20.');
        $section->addText('[2] Unused, B. (2023). Never cited reference entry in this manuscript. Science Journal, 4(1), 5-9.');

        $relPath = 'manuscripts/test-cite.docx';
        $absPath = Storage::disk('private')->path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        IOFactory::createWriter($phpWord, 'Word2007')->save($absPath);

        $user = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'CITE-2026-001',
            'file_path' => $relPath,
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Computer Science',
            'output_language' => 'id',
            'status' => 'queued',
            'progress_percentage' => 5,
        ]);

        app()->call([new ParseManuscriptJob($session->id), 'handle']);

        $refChunk = ManuscriptChunk::where('review_session_id', $session->id)
            ->where('section_name', 'references')
            ->firstOrFail();

        $this->assertSame('numeric', $refChunk->extracted_metadata['cross_check']['style']);
        $this->assertSame(['[9]'], $refChunk->extracted_metadata['cross_check']['orphan_citations']);
        $this->assertCount(1, $refChunk->extracted_metadata['cross_check']['uncited_references']);

        $detFindings = ForensicFinding::where('review_session_id', $session->id)
            ->where('is_deterministic', true)
            ->get();
        $this->assertCount(2, $detFindings);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'findings' => [[
                                'pillar' => 'citation',
                                'severity' => 'minor',
                                'section_reference' => 'references',
                                'verbatim_quote' => '[1] Smith, J. (2024). Classification benchmarks. Journal of Computing, 10(2), 10-20.',
                                'forensic_analysis' => 'Citation is recent and relevant.',
                                'suggested_comment' => 'Add more 2025-2026 benchmarks.',
                            ]],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        app()->call([new AuditCitationSotaJob($session->id), 'handle']);

        $this->assertSame(2, ForensicFinding::where('review_session_id', $session->id)->where('is_deterministic', true)->count());
        $this->assertSame(1, ForensicFinding::where('review_session_id', $session->id)->where('is_deterministic', false)->count());
    }
}
