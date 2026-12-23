<?php

namespace App\Livewire\Admin;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Kelola Paket Berlangganan | Bestari.ai')]
class ManageSubscriptionPlans extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $billing_type = 'recurring_days';

    public int $price_idr = 79000;

    public int $credits_included = 12;

    public int $duration_days = 30;

    public string $allowed_tiers = 'all';

    public array $features_list = [''];

    public int $sort_order = 0;

    public bool $is_featured = false;

    public bool $is_active = true;

    public string $feedbackMessage = '';

    public function updatedBillingType(string $value): void
    {
        if ($value === 'topup_quota') {
            $this->duration_days = 0;
        } elseif ($this->duration_days === 0) {
            $this->duration_days = 30;
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingId && trim($this->slug) === '') {
            $this->slug = Str::slug($value);
        }
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->sort_order = (int) SubscriptionPlan::max('sort_order') + 1;
        $this->features_list = [''];
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $plan = SubscriptionPlan::findOrFail($id);
        $this->resetValidation();

        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->slug = $plan->slug;
        $this->description = (string) ($plan->description ?? '');
        $this->billing_type = $plan->billing_type;
        $this->price_idr = $plan->price_idr;
        $this->credits_included = $plan->credits_included;
        $this->duration_days = $plan->duration_days;
        $this->allowed_tiers = $plan->allowed_tiers;
        $this->features_list = is_array($plan->features_list) && $plan->features_list !== []
            ? array_values($plan->features_list)
            : [''];
        $this->sort_order = $plan->sort_order;
        $this->is_featured = $plan->is_featured;
        $this->is_active = $plan->is_active;
        $this->showModal = true;
    }

    public function addFeature(): void
    {
        $this->features_list[] = '';
    }

    public function removeFeature(int $index): void
    {
        if (count($this->features_list) <= 1) {
            $this->features_list = [''];

            return;
        }

        unset($this->features_list[$index]);
        $this->features_list = array_values($this->features_list);
    }

    public function toggleActive(int $id): void
    {
        $plan = SubscriptionPlan::findOrFail($id);
        $plan->update(['is_active' => ! $plan->is_active]);
        $this->feedbackMessage = "Status aktif paket {$plan->name} diperbarui.";
    }

    public function toggleFeatured(int $id): void
    {
        $plan = SubscriptionPlan::findOrFail($id);
        $plan->update(['is_featured' => ! $plan->is_featured]);
        $this->feedbackMessage = "Label unggulan paket {$plan->name} diperbarui.";
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:80',
                Rule::unique('subscription_plans', 'slug')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'billing_type' => ['required', 'in:recurring_days,topup_quota'],
            'price_idr' => ['required', 'integer', 'min:1000'],
            'credits_included' => ['required', 'integer', 'min:1'],
            'duration_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'allowed_tiers' => ['required', 'in:all,sinta_only'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $cleanFeatures = array_values(array_filter(
            array_map('trim', $this->features_list),
            fn (string $item): bool => $item !== ''
        ));

        if ($cleanFeatures === []) {
            $this->addError('features_list', 'Minimal 1 poin fitur paket wajib diisi.');

            return;
        }

        if ($validated['billing_type'] === 'topup_quota') {
            $validated['duration_days'] = 0;
        }

        $validated['features_list'] = $cleanFeatures;

        if ($this->editingId) {
            SubscriptionPlan::findOrFail($this->editingId)->update($validated);
            $this->feedbackMessage = "Paket '{$validated['name']}' berhasil diperbarui dan langsung tampil di halaman Billing.";
        } else {
            SubscriptionPlan::create($validated);
            $this->feedbackMessage = "Paket baru '{$validated['name']}' berhasil ditambahkan.";
        }

        $this->closeModal();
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
        $this->slug = '';
        $this->description = '';
        $this->billing_type = 'recurring_days';
        $this->price_idr = 79000;
        $this->credits_included = 12;
        $this->duration_days = 30;
        $this->allowed_tiers = 'all';
        $this->features_list = [''];
        $this->sort_order = 0;
        $this->is_featured = false;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.manage-subscription-plans', [
            'plans' => SubscriptionPlan::query()->ordered()->get(),
        ]);
    }
}
