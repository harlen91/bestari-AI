<?php

namespace Tests\Feature;

use App\Actions\StartReviewSessionAction;
use App\Livewire\Subscriber\ReviewWorkbench;
use App\Models\JournalRubric;
use App\Models\ReviewSession;
use App\Models\User;
use App\Services\ReviewPipelineRunner;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class StepByStepPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function createSampleDocx(): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText('This study proposes a hybrid classifier that significantly outperforms all baseline models on regional datasets.');
        $section->addText('Introduction');
        $section->addText('Prediction remains challenging across tropical climates. Prior studies rarely evaluated calibration under distribution shift.');
        $section->addText('Methods');
        $section->addText('We split the dataset randomly into training and testing subsets without specifying the random seed.');
        $section->addText('Results and Discussion');
        $section->addText('The proposed model achieved 94.2 percent accuracy, while no statistical significance test was reported.');
        $section->addText('Conclusion');
        $section->addText('Our method delivers superior generalization performance across all agricultural domains.');
        $section->addText('References');
        $section->addText('Smith, J. (2024). Deep learning for crop forecasting. Journal of Agronomy, 18(2), 101-118.');

        $tmpPath = sys_get_temp_dir().'/bestari_step_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'step-manuscript.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_step_by_step_pipeline_runs_one_stage_at_a_time_without_queue_and_completes(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        config([
            'bestari.pipeline_mode' => 'step_by_step',
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-step-key',
        ]);

        Http::fakeSequence()
            ->push([
                'choices' => [['message' => ['content' => json_encode([
                    'findings' => [[
                        'pillar' => 'claim_evidence',
                        'severity' => 'critical',
                        'section_reference' => 'abstract',
                        'verbatim_quote' => 'This study proposes a hybrid classifier that significantly outperforms all baseline models on regional datasets.',
                        'forensic_analysis' => 'No statistical significance test provided.',
                        'suggested_comment' => 'Add significance testing.',
                    ]],
                ])]]],
                'usage' => ['prompt_tokens' => 400, 'completion_tokens' => 120, 'total_tokens' => 520],
            ])
            ->push([
                'choices' => [['message' => ['content' => json_encode([
                    'findings' => [[
                        'pillar' => 'methodology',
                        'severity' => 'major',
                        'section_reference' => 'methods',
                        'verbatim_quote' => 'We split the dataset randomly into training and testing subsets without specifying the random seed.',
                        'forensic_analysis' => 'Reproducibility gap.',
                        'suggested_comment' => 'Specify the random seed.',
                    ]],
                ])]]],
                'usage' => ['prompt_tokens' => 350, 'completion_tokens' => 100, 'total_tokens' => 450],
            ])
            ->push([
                'choices' => [['message' => ['content' => json_encode([
                    'findings' => [],
                ])]]],
                'usage' => ['prompt_tokens' => 200, 'completion_tokens' => 40, 'total_tokens' => 240],
            ])
            ->push([
                'choices' => [['message' => ['content' => json_encode([
                    'recommended_decision' => 'major',
                    'rubric_scores' => [['key' => 'novelty', 'score' => 3, 'justification' => 'Needs deeper validation.']],
                    'comments_to_author' => '## Evaluasi\n\nPerlu revisi mayor.',
                    'confidential_to_editor' => 'Major revision advised.',
                ])]]],
                'usage' => ['prompt_tokens' => 500, 'completion_tokens' => 180, 'total_tokens' => 680],
            ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $rubric = JournalRubric::where('is_system_preset', true)->firstOrFail();

        $session = app(StartReviewSessionAction::class)->execute($user, $this->createSampleDocx(), [
            'manuscript_code' => 'STEP-001',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Informatics',
            'journal_rubric_id' => $rubric->id,
            'output_language' => 'en',
            'retention_hours' => 168,
        ]);

        // StartReviewSessionAction must NOT run stages synchronously in step_by_step mode
        $this->assertSame('step_by_step', $session->execution_mode);
        $this->assertSame('queued', $session->status);
        $this->assertSame(0, $session->current_stage_index);

        $runner = app(ReviewPipelineRunner::class);

        $session = $runner->runNextStage($session);
        $this->assertSame(1, $session->current_stage_index);
        $this->assertSame('parsing', $session->status);

        $session = $runner->runNextStage($session);
        $this->assertSame(2, $session->current_stage_index);

        $session = $runner->runNextStage($session);
        $this->assertSame(3, $session->current_stage_index);

        $session = $runner->runNextStage($session);
        $this->assertSame(4, $session->current_stage_index);

        $session = $runner->runNextStage($session);
        $this->assertSame(5, $session->current_stage_index);
        $this->assertSame('completed', $session->status);
        $this->assertSame(100, $session->progress_percentage);
        $this->assertSame(5, $session->stageLogs()->count());
        $this->assertSame(1890, (int) $session->stageLogs()->sum('total_tokens'));
    }

    public function test_failed_step_by_step_session_can_be_retried_and_re_deducts_refunded_credit(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        config([
            'bestari.pipeline_mode' => 'step_by_step',
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-step-key',
        ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $user->update(['review_credits' => 3]);

        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'RETRY-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Education',
            'output_language' => 'id',
            'execution_mode' => 'step_by_step',
            'status' => 'failed',
            'progress_percentage' => 40,
            'current_stage_index' => 2,
            'credit_refunded' => true,
            'error_message' => 'Temporary timeout',
        ]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode(['findings' => []])]]],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 20, 'total_tokens' => 120],
            ], 200),
        ]);

        Livewire::actingAs($user)
            ->test(ReviewWorkbench::class, ['session' => $session])
            ->assertSee('Ulangi dari Tahap Gagal')
            ->call('retrySession')
            ->assertDispatched('bestari-next-step');

        $this->assertSame(2, $user->fresh()->review_credits);
        $this->assertFalse($session->fresh()->credit_refunded);
        $this->assertSame('auditing', $session->fresh()->status);
        $this->assertSame(2, $session->fresh()->current_stage_index);
    }
}
