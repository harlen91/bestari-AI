<?php

namespace App\Livewire\Admin;

use App\Models\JournalRubric;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Preset Rubrik Sistem | Bestari.ai')]
class ManageSystemRubrics extends Component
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
            ['key' => 'novelty', 'label' => 'Kebaruan & Orisinalitas', 'description' => '', 'max_score' => 5, 'weight' => 40],
            ['key' => 'methodology', 'label' => 'Ketepatan Metodologi', 'description' => '', 'max_score' => 5, 'weight' => 35],
            ['key' => 'clarity', 'label' => 'Kejelasan & Sitasi', 'description' => '', 'max_score' => 5, 'weight' => 25],
        ];
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $rubric = JournalRubric::where('is_system_preset', true)->findOrFail($id);
        $this->editingId = $rubric->id;
        $this->name = $rubric->name;
        $this->tier_category = $rubric->tier_category;
        $this->discipline = $rubric->discipline;
        $this->criteria = is_array($rubric->criteria_schema) ? array_values($rubric->criteria_schema) : [];
        $this->showModal = true;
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

        $payload = [
            'user_id' => null,
            'name' => trim($this->name),
            'tier_category' => $this->tier_category,
            'discipline' => trim($this->discipline),
            'criteria_schema' => $normalized,
            'is_system_preset' => true,
        ];

        if ($this->editingId) {
            JournalRubric::where('is_system_preset', true)->findOrFail($this->editingId)->update($payload);
            $this->feedbackMessage = 'Preset rubrik sistem berhasil diperbarui.';
        } else {
            JournalRubric::create($payload);
            $this->feedbackMessage = 'Preset rubrik sistem baru berhasil ditambahkan.';
        }

        $this->closeModal();
    }

    public function deleteRubric(int $id): void
    {
        JournalRubric::where('is_system_preset', true)->findOrFail($id)->delete();
        $this->feedbackMessage = 'Preset rubrik sistem telah dihapus.';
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
        return view('livewire.admin.manage-system-rubrics', [
            'rubrics' => JournalRubric::where('is_system_preset', true)->orderBy('tier_category')->orderBy('name')->get(),
        ]);
    }
}
