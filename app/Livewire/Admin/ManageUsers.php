<?php

namespace App\Livewire\Admin;

use App\Models\CreditAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Kelola Pengguna & Kredit | Bestari.ai')]
class ManageUsers extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = 'all';

    public ?int $adjustingUserId = null;

    public int $adjustDelta = 1;

    public string $adjustReason = '';

    public string $feedbackMessage = '';

    public string $errorMessage = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function toggleRole(int $userId): void
    {
        $this->errorMessage = '';

        if ($userId === auth()->id()) {
            $this->errorMessage = 'Anda tidak dapat mengubah role akun yang sedang digunakan.';

            return;
        }

        $user = User::findOrFail($userId);
        $newRole = $user->role === 'super_admin' ? 'subscriber' : 'super_admin';
        $user->update(['role' => $newRole]);

        $this->feedbackMessage = "Role {$user->email} diubah menjadi {$newRole}.";
    }

    public function toggleActive(int $userId): void
    {
        $this->errorMessage = '';

        if ($userId === auth()->id()) {
            $this->errorMessage = 'Anda tidak dapat menonaktifkan akun administrator Anda sendiri.';

            return;
        }

        $user = User::findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';
        $this->feedbackMessage = "Akun {$user->email} telah {$status}.";
    }

    public function openAdjustModal(int $userId): void
    {
        $this->resetValidation();
        $this->adjustingUserId = $userId;
        $this->adjustDelta = 5;
        $this->adjustReason = '';
    }

    public function closeAdjustModal(): void
    {
        $this->adjustingUserId = null;
        $this->adjustDelta = 1;
        $this->adjustReason = '';
        $this->resetValidation();
    }

    public function applyCreditAdjustment(): void
    {
        if (! $this->adjustingUserId) {
            return;
        }

        $this->validate([
            'adjustDelta' => ['required', 'integer', 'not_in:0', 'min:-1000', 'max:1000'],
            'adjustReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'adjustDelta.not_in' => 'Nilai penyesuaian kredit tidak boleh 0.',
            'adjustReason.required' => 'Alasan penyesuaian kredit wajib dicatat.',
        ]);

        $result = DB::transaction(function (): array {
            $user = User::whereKey($this->adjustingUserId)->lockForUpdate()->firstOrFail();
            $newBalance = max(0, $user->review_credits + $this->adjustDelta);
            $actualDelta = $newBalance - $user->review_credits;

            $user->update(['review_credits' => $newBalance]);

            CreditAdjustment::create([
                'user_id' => $user->id,
                'admin_id' => auth()->id(),
                'delta' => $actualDelta,
                'balance_after' => $newBalance,
                'reason' => trim($this->adjustReason),
            ]);

            return ['email' => $user->email, 'balance' => $newBalance];
        });

        $this->feedbackMessage = "Saldo kredit {$result['email']} diperbarui menjadi {$result['balance']} kredit.";
        $this->closeAdjustModal();
    }

    public function render()
    {
        $query = User::query()->with('subscriptionPlan')->latest();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($this->roleFilter !== 'all') {
            $query->where('role', $this->roleFilter);
        }

        $adjustingUser = $this->adjustingUserId ? User::find($this->adjustingUserId) : null;
        $recentAdjustments = $adjustingUser
            ? CreditAdjustment::where('user_id', $adjustingUser->id)->with('admin')->latest()->take(5)->get()
            : collect();

        return view('livewire.admin.manage-users', [
            'users' => $query->paginate(12),
            'adjustingUser' => $adjustingUser,
            'recentAdjustments' => $recentAdjustments,
        ]);
    }
}
