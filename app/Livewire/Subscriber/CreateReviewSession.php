<?php

namespace App\Livewire\Subscriber;

use App\Actions\StartReviewSessionAction;
use App\Exceptions\InsufficientCreditsException;
use App\Models\JournalRubric;
use App\Models\ReviewSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Unggah Naskah Baru | Bestari.ai')]
class CreateReviewSession extends Component
{
    use WithFileUploads;

    public $manuscript = null;

    public string $manuscript_code = '';

    public string $target_tier = 'sinta_1_2';

    public string $discipline = '';

    public ?int $journal_rubric_id = null;

    public string $output_language = 'id';

    public int $retention_hours = 168;

    public string $errorMessage = '';

    public ?string $parent_session_id = null;

    public ?string $parentManuscriptCode = null;

    public int $nextRoundNumber = 1;

    public int $parentFindingCount = 0;

    public string $author_rebuttal_text = '';

    public ?int $organization_id = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->output_language = in_array($user->preferred_language, ['id', 'en'], true) ? $user->preferred_language : 'id';
        $this->retention_hours = in_array($user->default_retention_hours, [24, 168, 720], true) ? $user->default_retention_hours : 168;

        $orgParam = (int) request()->query('org', 0);
        if ($orgParam > 0 && $user->organizations()->whereKey($orgParam)->exists()) {
            $this->organization_id = $orgParam;
        }

        $defaultRubric = JournalRubric::query()->accessibleBy($user)->where('is_system_preset', true)->first();
        $this->journal_rubric_id = $defaultRubric?->id;

        $parentParam = trim((string) request()->query('parent', ''));
        if ($parentParam !== '') {
            $parent = ReviewSession::query()->withCount([
                'findings as included_findings_count' => fn ($q) => $q->where('is_included_in_report', true),
            ])->find($parentParam);

            if ($parent) {
                Gate::authorize('view', $parent);

                $this->parent_session_id = $parent->id;
                $this->parentManuscriptCode = $parent->manuscript_code;
                $this->nextRoundNumber = $parent->round_number + 1;
                $this->parentFindingCount = $parent->included_findings_count;

                $baseCode = preg_replace('/-R\d+$/i', '', $parent->manuscript_code) ?? $parent->manuscript_code;
                $this->manuscript_code = mb_substr($baseCode, 0, 74).'-R'.$this->nextRoundNumber;
                $this->target_tier = $parent->target_tier;
                $this->discipline = $parent->discipline;
                $this->output_language = $parent->output_language;

                if ($parent->journal_rubric_id && JournalRubric::query()->accessibleBy($user)->whereKey($parent->journal_rubric_id)->exists()) {
                    $this->journal_rubric_id = $parent->journal_rubric_id;
                }
            }
        }
    }

    public function submit(StartReviewSessionAction $action): void
    {
        $this->errorMessage = '';

        $validated = $this->validate([
            'manuscript' => ['required', 'file', 'mimes:pdf,docx', 'max:15360'],
            'manuscript_code' => ['required', 'string', 'max:80'],
            'target_tier' => ['required', 'in:sinta_1_2,sinta_3_6,scopus_q1_q2,scopus_q3_q4'],
            'discipline' => ['required', 'string', 'max:120'],
            'journal_rubric_id' => ['nullable', 'integer'],
            'output_language' => ['required', 'in:id,en'],
            'retention_hours' => ['required', 'in:24,168,720'],
            'author_rebuttal_text' => ['nullable', 'string', 'max:30000'],
        ], [
            'manuscript.required' => 'Pilih berkas naskah .pdf atau .docx terlebih dahulu.',
            'manuscript.mimes' => 'Format berkas harus .pdf atau .docx.',
            'manuscript.max' => 'Ukuran maksimum berkas naskah adalah 15 MB.',
            'manuscript_code.required' => 'Kode naskah wajib diisi (contoh: MS-2026-014).',
            'discipline.required' => 'Bidang ilmu / disiplin wajib diisi.',
        ]);

        if ($this->parent_session_id) {
            $validated['parent_session_id'] = $this->parent_session_id;
        }

        if ($this->organization_id) {
            $validated['organization_id'] = $this->organization_id;
        }

        if ($validated['journal_rubric_id']) {
            $rubricExists = JournalRubric::query()
                ->accessibleBy(auth()->user())
                ->whereKey($validated['journal_rubric_id'])
                ->exists();

            if (! $rubricExists) {
                $this->errorMessage = 'Rubrik yang dipilih tidak dapat diakses oleh akun Anda.';

                return;
            }
        }

        try {
            $session = $action->execute(auth()->user(), $this->manuscript, $validated);
        } catch (InsufficientCreditsException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->redirectRoute('reviews.show', ['session' => $session->id], navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $organizations = $user->organizations()->orderBy('name')->get();
        $selectedOrg = $this->organization_id ? $organizations->firstWhere('id', $this->organization_id) : null;

        return view('livewire.subscriber.create-review-session', [
            'user' => $user,
            'organizations' => $organizations,
            'selectedOrg' => $selectedOrg,
            'availableCredits' => $selectedOrg ? $selectedOrg->shared_credits : $user->review_credits,
            'rubrics' => JournalRubric::query()->accessibleBy($user)->orderByDesc('is_system_preset')->orderBy('name')->get(),
        ]);
    }
}
