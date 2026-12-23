<?php

namespace Tests\Feature;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Actions\StartReviewSessionAction;
use App\Models\JournalRubric;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use RuntimeException;
use Tests\TestCase;

class OrganizationSharedCreditsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSampleDocx(): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText('This manuscript evaluates shared editorial workflows across multiple Indonesian academic journals using structured screening.');
        $section->addText('Introduction');
        $section->addText('Editorial boards require transparent and reproducible review rubrics across reviewers and section editors for timely decisions.');
        $section->addText('Methods');
        $section->addText('We analyzed anonymized peer-review turnaround data collected over two consecutive publishing semesters in 2025.');
        $section->addText('Results and Discussion');
        $section->addText('Structured rubric adoption reduced screening variance and improved feedback consistency between editorial members.');
        $section->addText('Conclusion');
        $section->addText('Shared team workspaces support fair and auditable peer-review operations.');
        $section->addText('References');
        $section->addText('Smith, J. (2024). Editorial workflows in open journals. Journal of Publishing, 10(2), 11-22.');

        $tmpPath = sys_get_temp_dir().'/bestari_org_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'org-manuscript.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_org_shared_credit_deduction_refund_and_isolation(): void
    {
        Storage::fake('private');
        config(['bestari.pipeline_mode' => 'step_by_step']);

        $chief = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 5]);
        $reviewer = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 2]);
        $outsider = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 3]);

        $service = app(OrganizationService::class);
        $org = $service->createOrganization($chief, 'Jurnal Informatika Nusantara', '2549-1234', 3);

        $this->assertSame(2, $chief->fresh()->review_credits);
        $this->assertSame(3, $org->fresh()->shared_credits);
        $this->assertSame('chief_editor', $org->roleFor($chief));

        $service->addMemberByEmail($chief, $org, $reviewer->email, 'reviewer');
        $this->assertSame('reviewer', $org->roleFor($reviewer));

        $rubric = $service->createSharedRubric($chief, $org, [
            'name' => 'Rubrik Resmi JIN',
            'tier_category' => 'sinta_1_2',
            'discipline' => 'Informatika',
        ]);

        // Shared rubric visible to reviewer, hidden from outsider
        $this->assertTrue(JournalRubric::query()->accessibleBy($reviewer)->whereKey($rubric->id)->exists());
        $this->assertFalse(JournalRubric::query()->accessibleBy($outsider)->whereKey($rubric->id)->exists());
        $this->assertTrue(Gate::forUser($reviewer)->allows('view', $rubric));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $rubric));

        // Reviewer runs session using org shared pool (personal credits stay 2)
        $session = app(StartReviewSessionAction::class)->execute($reviewer, $this->makeSampleDocx(), [
            'organization_id' => $org->id,
            'journal_rubric_id' => $rubric->id,
            'manuscript_code' => 'JIN-2026-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Informatika',
            'output_language' => 'id',
            'retention_hours' => 168,
        ]);

        $this->assertSame($org->id, $session->organization_id);
        $this->assertSame(2, $reviewer->fresh()->review_credits);
        $this->assertSame(2, $org->fresh()->shared_credits);

        // Team member (chief) can view & update; outsider gets forbidden
        $this->assertTrue(Gate::forUser($chief)->allows('view', $session));
        $this->assertTrue(Gate::forUser($chief)->allows('update', $session));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $session));
        $this->actingAs($outsider)->get(route('reviews.show', $session))->assertForbidden();

        // Failure refunds back to org shared_credits idempotently
        $handler = app(HandleReviewPipelineFailureAction::class);
        $handler->execute($session->id, new RuntimeException('Simulated error'));
        $handler->execute($session->id, new RuntimeException('Duplicate failure'));

        $this->assertSame(3, $org->fresh()->shared_credits);
        $this->assertSame(2, $reviewer->fresh()->review_credits);
    }

    public function test_role_permissions_for_member_management(): void
    {
        $chief = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now(), 'review_credits' => 4]);
        $reviewer = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $extra = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $service = app(OrganizationService::class);
        $org = $service->createOrganization($chief, 'Jurnal Sains Terapan');
        $service->addMemberByEmail($chief, $org, $reviewer->email, 'reviewer');

        // Reviewer cannot invite members
        try {
            $service->addMemberByEmail($reviewer, $org, $extra->email, 'reviewer');
            $this->fail('Reviewer should not invite members.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Editor', $e->getMessage());
        }

        // Chief cannot remove owner
        try {
            $service->removeMember($chief, $org, $chief->id);
            $this->fail('Owner should not be removable.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Pemilik', $e->getMessage());
        }

        // Chief can remove reviewer
        $service->removeMember($chief, $org, $reviewer->id);
        $this->assertFalse($org->fresh()->hasMember($reviewer));
    }
}
