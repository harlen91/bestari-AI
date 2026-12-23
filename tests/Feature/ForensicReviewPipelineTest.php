<?php

namespace Tests\Feature;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Actions\StartReviewSessionAction;
use App\Models\JournalRubric;
use App\Models\ReviewSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use RuntimeException;
use Tests\TestCase;

class ForensicReviewPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function createSampleDocx(): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText('This study proposes a hybrid classifier that significantly outperforms all baseline models on regional agricultural datasets.');
        $section->addText('Introduction');
        $section->addText('Agricultural yield prediction remains challenging across tropical climates. Prior studies rarely evaluated model calibration under distribution shift.');
        $section->addText('Methods');
        $section->addText('We split the dataset randomly into training and testing subsets without specifying the random seed or hyperparameter search range.');
        $section->addText('We applied stratified ten-fold cross-validation across identical data partitions for baseline evaluation.');
        $section->addText('Results and Discussion');
        $section->addText('The proposed model achieved 94.2 percent accuracy, while no statistical significance test was reported in Table 1.');
        $section->addText('Conclusion');
        $section->addText('Our method delivers superior generalization performance across all agricultural domains.');
        $section->addText('References');
        $section->addText('Smith, J. (2024). Deep learning for crop forecasting. Journal of Agronomy, 18(2), 101-118.');
        $section->addText('Lee, K. (2023). Evaluation of tabular ensembles. Computers in Agriculture, 12(4), 45-60.');
        $section->addText('Brown, A. (2015). Early neural networks in farming. Old Journal, 5(1), 10-20.');

        $tmpPath = sys_get_temp_dir().'/bestari_test_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'sample-manuscript.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_full_five_stage_pipeline_completes_with_verbatim_quotes_and_single_praise(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        config(['services.sumopod.api_key' => 'test-sumopod-key']);

        Http::fakeSequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'findings' => [
                                [
                                    'pillar' => 'claim_evidence',
                                    'severity' => 'critical',
                                    'section_reference' => 'abstract',
                                    'verbatim_quote' => 'This study proposes a hybrid classifier that significantly outperforms all baseline models on regional agricultural datasets.',
                                    'forensic_analysis' => 'The claim of statistical significance is not substantiated by hypothesis testing in the results section.',
                                    'suggested_comment' => 'Provide paired statistical significance tests for the claimed improvement.',
                                ],
                                [
                                    'pillar' => 'novelty',
                                    'severity' => 'major',
                                    'section_reference' => 'abstract',
                                    'verbatim_quote' => 'Invented quote that does not exist anywhere inside the manuscript text at all.',
                                    'forensic_analysis' => 'Should be discarded by VerbatimQuoteValidator.',
                                    'suggested_comment' => 'Should not appear.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ])
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'findings' => [
                                [
                                    'pillar' => 'methodology',
                                    'severity' => 'major',
                                    'section_reference' => 'methods',
                                    'verbatim_quote' => 'We split the dataset randomly into training and testing subsets without specifying the random seed or hyperparameter search range.',
                                    'forensic_analysis' => 'Missing random seed and search range prevents reproducible evaluation.',
                                    'suggested_comment' => 'Document the exact random seed and hyperparameter tuning grid.',
                                ],
                                [
                                    'pillar' => 'methodology',
                                    'severity' => 'praise',
                                    'section_reference' => 'methods',
                                    'verbatim_quote' => 'We applied stratified ten-fold cross-validation across identical data partitions for baseline evaluation.',
                                    'forensic_analysis' => 'Strong baseline fairness practice.',
                                    'suggested_comment' => 'Commendable use of stratified cross-validation across identical splits.',
                                ],
                                [
                                    'pillar' => 'methodology',
                                    'severity' => 'praise',
                                    'section_reference' => 'methods',
                                    'verbatim_quote' => 'The proposed model achieved 94.2 percent accuracy, while no statistical significance test was reported in Table 1.',
                                    'forensic_analysis' => 'Second praise should be capped.',
                                    'suggested_comment' => 'Should be skipped due to max 1 praise cap.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ])
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'findings' => [
                                [
                                    'pillar' => 'citation',
                                    'severity' => 'minor',
                                    'section_reference' => 'references',
                                    'verbatim_quote' => 'Brown, A. (2015). Early neural networks in farming. Old Journal, 5(1), 10-20.',
                                    'forensic_analysis' => 'Older foundational reference is balanced by two recent 2023-2024 entries.',
                                    'suggested_comment' => 'Consider adding more recent 2024-2026 comparative benchmarks.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ])
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'recommended_decision' => 'major',
                            'rubric_scores' => [
                                ['key' => 'novelty', 'score' => 3, 'justification' => 'Incremental application without full theoretical framing.'],
                                ['key' => 'methodology', 'score' => 2, 'justification' => 'Reproducibility details missing.'],
                            ],
                            'comments_to_author' => "## Ringkasan Evaluasi\n\nNaskah membutuhkan revisi mayor terkait uji statistik dan replikabilitas.",
                            'confidential_to_editor' => 'Recommend Major Revision due to missing significance test and missing hyperparameters.',
                        ]),
                    ],
                ]],
            ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $rubric = JournalRubric::where('is_system_preset', true)->firstOrFail();
        $initialCredits = $user->review_credits;

        $session = app(StartReviewSessionAction::class)->execute($user, $this->createSampleDocx(), [
            'manuscript_code' => 'MS-2026-PIPE',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Agricultural Informatics',
            'journal_rubric_id' => $rubric->id,
            'output_language' => 'en',
            'retention_hours' => 168,
        ]);

        $session->refresh();
        $user->refresh();

        $this->assertSame($initialCredits - 1, $user->review_credits);
        $this->assertSame('completed', $session->status);
        $this->assertSame(100, $session->progress_percentage);
        $this->assertSame('major', $session->final_recommendation);

        $this->assertSame(6, $session->chunks()->count());
        $refChunk = $session->chunks()->where('section_name', 'references')->first();
        $this->assertSame(2, $refChunk->extracted_metadata['recent_references_2022_2026']);

        // Unanchored invented quote filtered out, second praise capped to 1
        $this->assertSame(4, $session->findings()->count());
        $this->assertSame(1, $session->findings()->where('severity', 'praise')->count());
        $this->assertNotNull($session->output);
        $this->assertStringContainsString('revisi mayor', strtolower((string) $session->output->comments_to_author));
    }

    public function test_permanent_failure_refunds_credit_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $user->update(['review_credits' => 4]);

        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'MS-FAIL-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Education',
            'output_language' => 'id',
            'status' => 'parsing',
            'progress_percentage' => 15,
            'credit_refunded' => false,
        ]);

        $handler = app(HandleReviewPipelineFailureAction::class);
        $handler->execute($session->id, new RuntimeException('PDF scan detected'));
        $handler->execute($session->id, new RuntimeException('Duplicate failure event'));

        $this->assertSame('failed', $session->fresh()->status);
        $this->assertTrue($session->fresh()->credit_refunded);
        $this->assertSame(5, $user->fresh()->review_credits);
    }
}
