<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BatchDeskEvaluationService;
use App\Services\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class BatchDeskEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeDocx(string $filename, array $sections): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        foreach ($sections as $heading => $body) {
            $section->addText($heading);
            $section->addText($body);
        }

        $tmpPath = sys_get_temp_dir().'/bestari_batch_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_batch_desk_eval_classifies_manuscripts_and_exports_csv_with_zero_credits(): void
    {
        $editor = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 5]);
        $member = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $outsider = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($editor, 'Jurnal Evaluasi Massal');
        $orgService->addMemberByEmail($editor, $org, $member->email, 'reviewer');

        $longFiller = str_repeat('This empirical evaluation examines statistical calibration, reproducible methodology, and structured benchmarking across regional datasets. ', 30);

        $goodRefs = implode("\n", [
            '[1] Smith, J. (2024). Modern calibration. IEEE Access.',
            '[2] Lee, K. (2025). Tabular robustness. NeurIPS.',
            '[3] Doe, M. (2023). Evaluation methods. ICML.',
            '[4] Patel, R. (2024). Benchmark suites. JMLR.',
            '[5] Chen, W. (2025). Cross-domain shifts. ACL.',
        ]);

        $goodFile = $this->makeDocx('good-paper.docx', [
            'Abstract' => 'We study calibration [1] and robustness [2]. '.$longFiller,
            'Introduction' => 'Prior studies benchmarked shifts [3] and evaluation suites [4]. '.$longFiller,
            'Methods' => 'We followed reproducible protocols [5] with stratified folds. '.$longFiller,
            'Results and Discussion' => 'Our findings align with [1] and [2] across all folds. '.$longFiller,
            'Conclusion' => 'Consistent improvements were observed across all evaluated benchmarks and metrics.',
            'References' => $goodRefs,
        ]);

        $warnFile = $this->makeDocx('orphan-citation.docx', [
            'Abstract' => 'Preliminary study citing [1] and orphan reference [9]. '.$longFiller,
            'Introduction' => 'Background context on calibration and domain adaptation across settings. '.$longFiller,
            'Methods' => 'Random split applied with fixed validation protocol across trials. '.$longFiller,
            'Results and Discussion' => 'Results show moderate gains over simple linear baselines. '.$longFiller,
            'Conclusion' => 'Further validation is needed for wider generalization across domains.',
            'References' => $goodRefs,
        ]);

        $badFile = $this->makeDocx('too-short.docx', [
            'Abstract' => 'Very brief note without full sections or references.',
        ]);

        $batch = app(BatchDeskEvaluationService::class)->evaluate($editor, [$goodFile, $warnFile, $badFile], [
            'title' => 'Edisi Mei 2026',
            'target_tier' => 'sinta_3_6',
            'discipline' => 'Informatika',
            'organization_id' => $org->id,
        ]);

        // Zero credits deducted
        $this->assertSame(5, $editor->fresh()->review_credits);
        $this->assertSame(3, $batch->total_manuscripts);
        $this->assertSame(1, $batch->proceed_count);
        $this->assertSame(1, $batch->desk_reject_count);

        $items = $batch->items->keyBy('original_filename');
        $this->assertSame('proceed_peer_review', $items['good-paper.docx']->recommendation);
        $this->assertSame('major_fix_before_review', $items['orphan-citation.docx']->recommendation);
        $this->assertSame(1, $items['orphan-citation.docx']->orphan_citations_count);
        $this->assertSame('desk_reject', $items['too-short.docx']->recommendation);

        // CSV export allowed for editor & org member, forbidden for outsider
        $csvResponse = $this->actingAs($member)->get(route('reviews.batch.export-csv', $batch));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('good-paper.docx', $csv);
        $this->assertStringContainsString('Desk Reject', $csv);

        $this->actingAs($outsider)->get(route('reviews.batch.export-csv', $batch))->assertForbidden();
    }
}
