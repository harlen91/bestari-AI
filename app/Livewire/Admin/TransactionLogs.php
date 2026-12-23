<?php

namespace App\Livewire\Admin;

use App\Models\PaymentTransaction;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Log Transaksi Midtrans | Bestari.ai')]
class TransactionLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?string $selectedTransactionId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function inspectPayload(string $transactionId): void
    {
        $this->selectedTransactionId = $transactionId;
    }

    public function closeModal(): void
    {
        $this->selectedTransactionId = null;
    }

    public function render()
    {
        $query = PaymentTransaction::query()
            ->with(['user', 'subscriptionPlan', 'promoCode'])
            ->latest();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('order_id', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $term));
            });
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return view('livewire.admin.transaction-logs', [
            'transactions' => $query->paginate(15),
            'selectedTransaction' => $this->selectedTransactionId
                ? PaymentTransaction::with(['user', 'subscriptionPlan', 'promoCode'])->find($this->selectedTransactionId)
                : null,
        ]);
    }
}
