<?php

namespace App\Livewire\Admin;

use App\Models\PromoCode;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Kode Promo | Bestari.ai')]
class ManagePromoCodes extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = 'all';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $description = '';

    public string $type = 'percent_discount';

    public int $value = 10;

    public ?string $max_uses = null;

    public int $max_uses_per_user = 1;

    public string $expires_at = '';

    public bool $is_active = true;

    public string $feedbackMessage = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $promoId): void
    {
        $promo = PromoCode::findOrFail($promoId);

        $this->editingId = $promo->id;
        $this->code = $promo->code;
        $this->description = (string) ($promo->description ?? '');
        $this->type = $promo->type;
        $this->value = $promo->value;
        $this->max_uses = $promo->max_uses !== null ? (string) $promo->max_uses : null;
        $this->max_uses_per_user = $promo->max_uses_per_user;
        $this->expires_at = $promo->expires_at ? $promo->expires_at->format('Y-m-d') : '';
        $this->is_active = $promo->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->code = Str::upper(trim($this->code));

        $valueRules = match ($this->type) {
            'percent_discount' => ['required', 'integer', 'min:1', 'max:100'],
            'fixed_discount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'bonus_credits' => ['required', 'integer', 'min:1', 'max:500'],
            default => ['required', 'integer', 'min:1'],
        };

        $validated = $this->validate([
            'code' => [
                'required',
                'string',
                'min:3',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('promo_codes', 'code')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:percent_discount,fixed_discount,bonus_credits'],
            'value' => $valueRules,
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'max_uses_per_user' => ['required', 'integer', 'min:1', 'max:20'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ], [
            'code.required' => 'Kode promo wajib diisi.',
            'code.regex' => 'Kode promo hanya boleh berisi huruf kapital, angka, strip (-), atau garis bawah (_).',
            'code.unique' => 'Kode promo ini sudah terdaftar.',
            'value.min' => 'Nilai promo tidak valid untuk tipe yang dipilih.',
            'value.max' => 'Nilai promo melebihi batas maksimum untuk tipe yang dipilih.',
        ]);

        $payload = [
            'code' => $validated['code'],
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'type' => $validated['type'],
            'value' => (int) $validated['value'],
            'max_uses' => ($validated['max_uses'] ?? null) !== null && $validated['max_uses'] !== '' ? (int) $validated['max_uses'] : null,
            'max_uses_per_user' => (int) $validated['max_uses_per_user'],
            'expires_at' => filled($validated['expires_at'] ?? null) ? $validated['expires_at'].' 23:59:59' : null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingId) {
            PromoCode::findOrFail($this->editingId)->update($payload);
            $this->feedbackMessage = "Kode promo {$payload['code']} berhasil diperbarui.";
        } else {
            PromoCode::create($payload);
            $this->feedbackMessage = "Kode promo {$payload['code']} berhasil ditambahkan.";
        }

        $this->closeModal();
    }

    public function toggleActive(int $promoId): void
    {
        $promo = PromoCode::findOrFail($promoId);
        $promo->update(['is_active' => ! $promo->is_active]);
        $this->feedbackMessage = "Status kode promo {$promo->code} diperbarui menjadi ".($promo->is_active ? 'Aktif' : 'Nonaktif').'.';
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->description = '';
        $this->type = 'percent_discount';
        $this->value = 10;
        $this->max_uses = null;
        $this->max_uses_per_user = 1;
        $this->expires_at = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $query = PromoCode::query()->withCount([
            'redemptions as redeemed_count' => fn ($q) => $q->where('status', 'redeemed'),
        ])->latest();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('code', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if ($this->typeFilter !== 'all') {
            $query->where('type', $this->typeFilter);
        }

        return view('livewire.admin.manage-promo-codes', [
            'promos' => $query->paginate(15),
        ]);
    }
}
