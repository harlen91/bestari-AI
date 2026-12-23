<?php

namespace App\Livewire\Subscriber;

use App\Models\JournalRubric;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Rubrik OJS Pribadi | Bestari.ai')]
class ManageRubrics extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $tier_category = 'sinta_1_2';

    public string $discipline = 'general';

    public array $criteria = [];

    public string $feedbackMessage = '';

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->criteria = [
            ['key' => 'novelty', 'label' => 'Kebaruan & Kontribusi', 'description' => 'Sejauh mana temuan naskah memperluas pengetahuan sebelumnya.', 'max_score' => 5, 'weight' => 40],
            ['key' => 'methodology', 'label' => 'Ketepatan Metodologi', 'description' => 'Kejelasan prosedur, parameter, dan validitas analisis.', 'max_score' => 5, 'weight' => 35],
            ['key' => 'clarity', 'label' => 'Kejelasan Bahasa & Sitasi', 'description' => 'Keterbacaan akademik dan kemutakhiran pustaka.', 'max_score' => 5, 'weight' => 25],
        ];
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $rubric = JournalRubric::findOrFail($id);
        Gate::authorize('update', $rubric);

        $this->editingId = $rubric->id;
        $this->name = $rubric->name;
        $this->tier_category = $rubric->tier_category;
        $this->discipline = $rubric->discipline;
        $this->criteria = is_array($rubric->criteria_schema) ? array_values($rubric->criteria_schema) : [];
        $this->showModal = true;
    }

    public function duplicatePreset(int $id): void
    {
        $preset = JournalRubric::where('is_system_preset', true)->findOrFail($id);

        JournalRubric::create([
            'user_id' => auth()->id(),
            'name' => $preset->name.' (Salinan)',
            'tier_category' => $preset->tier_category,
            'discipline' => $preset->discipline,
            'criteria_schema' => $preset->criteria_schema,
            'is_system_preset' => false,
        ]);

        $this->feedbackMessage = "Preset '{$preset->name}' berhasil disalin ke rubrik pribadi Anda.";
    }

    public function addCriterion(): void
    {
        $this->criteria[] = [
            'key' => 'kriteria_'.(count($this->criteria) + 1),
            'label' => '',
            'description' => '',
            'max_score' => 5,
            'weight' => 10,
        ];
    }

    public function removeCriterion(int $index): void
    {
        if (count($this->criteria) <= 1) {
            return;
        }

        unset($this->criteria[$index]);
        $this->criteria = array_values($this->criteria);
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'tier_category' => ['required', 'in:sinta_1_2,sinta_3_6,scopus_q1_q2,scopus_q3_q4'],
            'discipline' => ['required', 'string', 'max:100'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.label' => ['required', 'string', 'max:120'],
            'criteria.*.description' => ['nullable', 'string', 'max:400'],
            'criteria.*.max_score' => ['required', 'integer', 'min:1', 'max:100'],
            'criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $normalized = [];
        foreach ($this->criteria as $idx => $row) {
            $label = trim((string) $row['label']);
            $key = trim((string) ($row['key'] ?? ''));
            if ($key === '') {
                $key = Str::slug($label, '_').'_'.$idx;
            }

            $normalized[] = [
                'key' => $key,
                'label' => $label,
                'description' => trim((string) ($row['description'] ?? '')),
                'max_score' => (int) $row['max_score'],
                'weight' => (int) $row['weight'],
            ];
        }

        if ($this->editingId) {
            $rubric = JournalRubric::findOrFail($this->editingId);
            Gate::authorize('update', $rubric);
            $rubric->update([
                'name' => trim($this->name),
                'tier_category' => $this->tier_category,
                'discipline' => trim($this->discipline),
                'criteria_schema' => $normalized,
            ]);
            $this->feedbackMessage = 'Rubrik pribadi berhasil diperbarui.';
        } else {
            JournalRubric::create([
                'user_id' => auth()->id(),
                'name' => trim($this->name),
                'tier_category' => $this->tier_category,
                'discipline' => trim($this->discipline),
                'criteria_schema' => $normalized,
                'is_system_preset' => false,
            ]);
            $this->feedbackMessage = 'Rubrik pribadi baru berhasil ditambahkan.';
        }

        $this->closeModal();
    }

    public function deleteRubric(int $id): void
    {
        $rubric = JournalRubric::findOrFail($id);
        Gate::authorize('delete', $rubric);
        $rubric->delete();

        $this->feedbackMessage = 'Rubrik pribadi telah dihapus.';
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->tier_category = 'sinta_1_2';
        $this->discipline = 'general';
        $this->criteria = [];
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.subscriber.manage-rubrics', [
            'personalRubrics' => JournalRubric::where('user_id', auth()->id())->where('is_system_preset', false)->latest()->get(),
            'systemRubrics' => JournalRubric::where('is_system_preset', true)->orderBy('tier_category')->get(),
        ]);
    }
}
