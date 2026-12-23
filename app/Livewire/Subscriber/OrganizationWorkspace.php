<?php

namespace App\Livewire\Subscriber;

use App\Exceptions\InsufficientCreditsException;
use App\Models\JournalRubric;
use App\Models\Organization;
use App\Models\ReviewSession;
use App\Services\OrganizationService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tim Editorial B2B | Bestari.ai')]
class OrganizationWorkspace extends Component
{
    public ?int $selectedOrganizationId = null;

    public bool $showCreateForm = false;

    public string $orgName = '';

    public string $journalIssn = '';

    public int $initialCredits = 0;

    public int $transferAmount = 1;

    public string $inviteEmail = '';

    public string $inviteRole = 'reviewer';

    public string $rubricName = '';

    public string $rubricTier = 'sinta_1_2';

    public string $rubricDiscipline = '';

    public string $feedbackMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $firstOrg = auth()->user()->organizations()->orderBy('name')->first();
        $this->selectedOrganizationId = $firstOrg?->id;
    }

    public function selectOrganization(int $orgId): void
    {
        if (! auth()->user()->organizations()->whereKey($orgId)->exists()) {
            return;
        }

        $this->selectedOrganizationId = $orgId;
        $this->feedbackMessage = '';
        $this->errorMessage = '';
    }

    public function createOrganization(OrganizationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $validated = $this->validate([
            'orgName' => ['required', 'string', 'min:3', 'max:120'],
            'journalIssn' => ['nullable', 'string', 'max:30'],
            'initialCredits' => ['required', 'integer', 'min:0', 'max:10000'],
        ], [
            'orgName.required' => 'Nama jurnal atau tim editorial wajib diisi.',
        ]);

        try {
            $org = $service->createOrganization(
                auth()->user(),
                $validated['orgName'],
                $validated['journalIssn'] ?? null,
                (int) $validated['initialCredits']
            );
        } catch (InsufficientCreditsException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->selectedOrganizationId = $org->id;
        $this->orgName = '';
        $this->journalIssn = '';
        $this->initialCredits = 0;
        $this->showCreateForm = false;
        $this->feedbackMessage = "Workspace tim {$org->name} berhasil dibuat.";
    }

    public function transferCredits(OrganizationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $org = $this->activeOrganization();
        if (! $org) {
            return;
        }

        $this->validate([
            'transferAmount' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        try {
            $service->transferCredits(auth()->user(), $org, $this->transferAmount);
        } catch (InsufficientCreditsException|InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->feedbackMessage = "Berhasil memindahkan {$this->transferAmount} kredit ke pool tim {$org->name}.";
        $this->transferAmount = 1;
    }

    public function inviteMember(OrganizationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $org = $this->activeOrganization();
        if (! $org) {
            return;
        }

        $validated = $this->validate([
            'inviteEmail' => ['required', 'email'],
            'inviteRole' => ['required', 'in:chief_editor,section_editor,reviewer'],
        ], [
            'inviteEmail.required' => 'Masukkan email anggota yang sudah terdaftar di Bestari.ai.',
        ]);

        try {
            $service->addMemberByEmail(auth()->user(), $org, $validated['inviteEmail'], $validated['inviteRole']);
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->inviteEmail = '';
        $this->inviteRole = 'reviewer';
        $this->feedbackMessage = 'Anggota tim berhasil ditambahkan.';
    }

    public function removeMember(int $targetUserId, OrganizationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $org = $this->activeOrganization();
        if (! $org) {
            return;
        }

        try {
            $service->removeMember(auth()->user(), $org, $targetUserId);
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->feedbackMessage = 'Anggota telah dihapus dari tim editorial.';
    }

    public function createSharedRubric(OrganizationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $org = $this->activeOrganization();
        if (! $org) {
            return;
        }

        $validated = $this->validate([
            'rubricName' => ['required', 'string', 'min:3', 'max:120'],
            'rubricTier' => ['required', 'in:sinta_1_2,sinta_3_6,scopus_q1_q2,scopus_q3_q4'],
            'rubricDiscipline' => ['nullable', 'string', 'max:120'],
        ], [
            'rubricName.required' => 'Nama rubrik bersama wajib diisi.',
        ]);

        try {
            $service->createSharedRubric(auth()->user(), $org, [
                'name' => $validated['rubricName'],
                'tier_category' => $validated['rubricTier'],
                'discipline' => $validated['rubricDiscipline'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->rubricName = '';
        $this->rubricDiscipline = '';
        $this->feedbackMessage = 'Rubrik bersama jurnal berhasil ditambahkan.';
    }

    protected function activeOrganization(): ?Organization
    {
        if (! $this->selectedOrganizationId) {
            return null;
        }

        $org = Organization::with(['memberships.user', 'owner'])->find($this->selectedOrganizationId);
        if (! $org || ! $org->hasMember(auth()->user())) {
            return null;
        }

        return $org;
    }

    public function render()
    {
        $user = auth()->user();
        $organizations = $user->organizations()->orderBy('name')->get();

        if (! $this->selectedOrganizationId && $organizations->isNotEmpty()) {
            $this->selectedOrganizationId = $organizations->first()->id;
        }

        $activeOrg = $this->activeOrganization();
        $myRole = $activeOrg?->roleFor($user);
        $isEditor = $activeOrg?->isEditor($user) ?? false;

        $orgRubrics = $activeOrg
            ? JournalRubric::query()->where('organization_id', $activeOrg->id)->orderBy('name')->get()
            : collect();

        $orgSessions = $activeOrg
            ? ReviewSession::query()
                ->where('organization_id', $activeOrg->id)
                ->with(['user', 'journalRubric'])
                ->latest()
                ->take(20)
                ->get()
            : collect();

        return view('livewire.subscriber.organization-workspace', [
            'user' => $user,
            'organizations' => $organizations,
            'activeOrg' => $activeOrg,
            'myRole' => $myRole,
            'isEditor' => $isEditor,
            'orgRubrics' => $orgRubrics,
            'orgSessions' => $orgSessions,
        ]);
    }
}
