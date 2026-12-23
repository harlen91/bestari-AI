<?php

namespace App\Livewire\Subscriber;

use App\Models\DeskEvaluationBatch;
use App\Services\BatchDeskEvaluationService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Batch Desk-Evaluation | Bestari.ai')]
class BatchDeskEvaluation extends Component
{
    use WithFileUploads;

    public array $manuscripts = [];

    public string $title = '';

    public string $target_tier = 'sinta_1_2';

    public string $discipline = '';

    public ?int $organization_id = null;

    public ?string $selectedBatchId = null;

    public string $feedbackMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $latest = $this->accessibleBatchesQuery()->latest()->first();
        $this->selectedBatchId = $latest?->id;
    }

    public function runBatch(BatchDeskEvaluationService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $validated = $this->validate([
            'title' => ['required', 'string', 'min:3', 'max:140'],
            'target_tier' => ['required', 'in:sinta_1_2,sinta_3_6,scopus_q1_q2,scopus_q3_q4'],
            'discipline' => ['required', 'string', 'max:120'],
            'organization_id' => ['nullable', 'integer'],
            'manuscripts' => ['required', 'array', 'min:1', 'max:10'],
            'manuscripts.*' => ['file', 'mimes:pdf,docx', 'max:15360'],
        ], [
            'title.required' => 'Judul batch skrining wajib diisi.',
            'discipline.required' => 'Bidang ilmu / disiplin wajib diisi.',
            'manuscripts.required' => 'Pilih minimal 1 berkas naskah (.pdf atau .docx).',
            'manuscripts.max' => 'Maksimal 10 naskah dalam satu batch skrining.',
            'manuscripts.*.mimes' => 'Semua berkas harus berformat .pdf atau .docx.',
            'manuscripts.*.max' => 'Ukuran setiap berkas maksimal 15 MB.',
        ]);

        try {
            $batch = $service->evaluate(auth()->user(), $this->manuscripts, [
                'title' => $validated['title'],
                'target_tier' => $validated['target_tier'],
                'discipline' => $validated['discipline'],
                'organization_id' => $validated['organization_id'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->selectedBatchId = $batch->id;
        $this->manuscripts = [];
        $this->title = '';
        $this->feedbackMessage = "Skrining selesai untuk {$batch->total_manuscripts} naskah (0 kredit digunakan).";
    }

    public function selectBatch(string $batchId): void
    {
        if ($this->accessibleBatchesQuery()->whereKey($batchId)->exists()) {
            $this->selectedBatchId = $batchId;
        }
    }

    protected function accessibleBatchesQuery()
    {
        $user = auth()->user();
        $orgIds = $user->organizationIds();

        return DeskEvaluationBatch::query()->where(function ($q) use ($user, $orgIds): void {
            $q->where('user_id', $user->id);
            if ($orgIds !== []) {
                $q->orWhereIn('organization_id', $orgIds);
            }
        });
    }

    public function render()
    {
        $batches = $this->accessibleBatchesQuery()->latest()->take(10)->get();
        $activeBatch = $this->selectedBatchId
            ? $this->accessibleBatchesQuery()->with(['items', 'organization'])->find($this->selectedBatchId)
            : $batches->first()?->load(['items', 'organization']);

        return view('livewire.subscriber.batch-desk-evaluation', [
            'organizations' => auth()->user()->organizations()->orderBy('name')->get(),
            'batches' => $batches,
            'activeBatch' => $activeBatch,
        ]);
    }
}
