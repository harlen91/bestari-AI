<?php

namespace Tests\Feature;

use App\Actions\StartReviewSessionAction;
use App\Jobs\Review\AuditRevisionDiffJob;
use App\Livewire\Subscriber\CreateReviewSession;
use App\Livewire\Subscriber\ReviewWorkbench;
use App\Models\ForensicFinding;
use App\Models\ManuscriptChunk;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Models\User;
use App\Services\ReviewPipelineRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class RevisionDiffPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSampleDocx(string $bodyText): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText($bodyText);
        $section->addText('Methods');
        $section->addText('We applied paired t-tests with fixed random seed 42 and documented all hyperparameters in Table 2.');
        $section->addText('Results and Discussion');
        $section->addText('Statistical significance reached p < 0.01 across five repeated trials, confirming robust gains.');

        $tmpPath = sys_get_temp_dir().'/bestari_rev_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'revised-manuscript.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_create_review_session_prefills_parent_and_blocks_other_user(): void
    {
        $owner = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 5]);
        $other = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 5]);

        $parent = ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'JTI-2026-010',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Information Systems',
            'output_language' => 'en',
            'round_number' => 1,
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);

        Livewire::actingAs($owner)
            ->withQueryParams(['parent' => $parent->id])
            ->test(CreateReviewSession::class)
            ->assertSet('parent_session_id', $parent->id)
            ->assertSet('nextRoundNumber', 2)
            ->assertSet('manuscript_code', 'JTI-2026-010-R2')
            ->assertSet('target_tier', 'scopus_q1_q2')
            ->assertSet('discipline', 'Information Systems')
            ->assertSee('Mode Verifikasi Revisi Putaran 2');

        $this->actingAs($other)
            ->get(route('reviews.create', ['parent' => $parent->id]))
            ->assertForbidden();
    }

    public function test_revision_diff_pipeline_links_parent_findings_and_allows_override(): void
    {
        Storage::fake('private');
        config([
            'services.sumopod.api_key' => 'test-sumopod-key',
            'bestari.pipeline_mode' => 'step_by_step',
        ]);

        $owner = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 5]);

        $parent = ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'REV-2026-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Data Science',
            'output_language' => 'id',
            'round_number' => 1,
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);

        $f1 = ForensicFinding::create([
            'review_session_id' => $parent->id,
            'pillar' => 'methodology',
            'severity' => 'critical',
            'section_reference' => 'methods',
            'verbatim_quote' => 'No statistical significance test reported.',
            'forensic_analysis' => 'Missing paired test.',
            'suggested_comment' => 'Add paired t-test.',
            'is_included_in_report' => true,
        ]);

        $f2 = ForensicFinding::create([
            'review_session_id' => $parent->id,
            'pillar' => 'novelty',
            'severity' => 'major',
            'section_reference' => 'abstract',
            'verbatim_quote' => 'Novel method applied to local dataset.',
            'forensic_analysis' => 'Needs stronger theoretical framing.',
            'suggested_comment' => 'Clarify theoretical contribution.',
            'is_included_in_report' => true,
        ]);

        $child = app(StartReviewSessionAction::class)->execute(
            $owner,
            $this->makeSampleDocx('This revised manuscript clarifies the methodological setup and addresses reviewer feedback on testing procedures.'),
            [
                'parent_session_id' => $parent->id,
                'manuscript_code' => 'REV-2026-001-R2',
                'target_tier' => 'sinta_1_2',
                'discipline' => 'Data Science',
                'output_language' => 'id',
                'retention_hours' => 168,
                'author_rebuttal_text' => 'We added paired t-test with seed 42 and expanded discussion.',
            ]
        );

        $this->assertSame($parent->id, $child->parent_session_id);
        $this->assertSame(2, $child->round_number);
        $this->assertTrue($child->isRevisionRound());

        $stages = app(ReviewPipelineRunner::class)->stagesFor($child);
        $this->assertSame(AuditRevisionDiffJob::class, $stages[2]['job']);
        $this->assertSame('revision_diff', $stages[2]['name']);

        ManuscriptChunk::create([
            'review_session_id' => $child->id,
            'section_name' => 'methods',
            'raw_text' => 'We applied paired t-tests with fixed random seed 42 and documented all hyperparameters in Table 2.',
            'extracted_metadata' => [],
        ]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'findings' => [
                                [
                                    'parent_finding_id' => $f1->id,
                                    'resolution_status' => 'resolved',
                                    'pillar' => 'methodology',
                                    'severity' => 'praise',
                                    'section_reference' => 'methods',
                                    'verbatim_quote' => 'We applied paired t-tests with fixed random seed 42 and documented all hyperparameters in Table 2.',
                                    'forensic_analysis' => 'Paired t-test and seed 42 are now explicitly documented.',
                                    'suggested_comment' => 'Concern resolved satisfactorily.',
                                ],
                                [
                                    'parent_finding_id' => $f2->id,
                                    'resolution_status' => 'partial',
                                    'pillar' => 'novelty',
                                    'severity' => 'major',
                                    'section_reference' => 'abstract',
                                    'verbatim_quote' => '',
                                    'forensic_analysis' => 'Framing improved slightly but lacks formal comparison.',
                                    'suggested_comment' => 'Strengthen theoretical positioning.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        app()->call([new AuditRevisionDiffJob($child->id), 'handle']);

        $this->assertDatabaseHas('forensic_findings', [
            'review_session_id' => $child->id,
            'parent_finding_id' => $f1->id,
            'resolution_status' => 'resolved',
        ]);
        $this->assertDatabaseHas('forensic_findings', [
            'review_session_id' => $child->id,
            'parent_finding_id' => $f2->id,
            'resolution_status' => 'partial',
        ]);
        $this->assertDatabaseHas('review_stage_logs', [
            'review_session_id' => $child->id,
            'stage_name' => 'revision_diff',
            'status' => 'completed',
        ]);

        $revFinding = ForensicFinding::where('review_session_id', $child->id)
            ->where('parent_finding_id', $f2->id)
            ->firstOrFail();

        Livewire::actingAs($owner)
            ->test(ReviewWorkbench::class, ['session' => $child])
            ->call('updateFindingResolution', $revFinding->id, 'resolved')
            ->assertSee('Terselesaikan');

        $this->assertSame('resolved', $revFinding->fresh()->resolution_status);
    }
}
