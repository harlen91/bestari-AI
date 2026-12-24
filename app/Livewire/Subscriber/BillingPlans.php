<?php

namespace App\Livewire\Subscriber;

use App\Exceptions\MidtransException;
use App\Models\PaymentTransaction;
use App\Models\SubscriptionPlan;
use App\Services\MidtransService;
use App\Services\PromoCodeService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Billing & Kuota | Bestari.ai')]
class BillingPlans extends Component
{
    public string $errorMessage = '';

    public string $statusMessage = '';

    public ?int $loadingPlanId = null;

    public string $promoCodeInput = '';

    public string $appliedPromoCode = '';

    public string $promoSummary = '';

    public string $promoError = '';

    public function mount(PromoCodeService $promoService): void
    {
        $promoQuery = trim((string) request()->query('promo', ''));
        if ($promoQuery !== '') {
            $this->promoCodeInput = $promoQuery;
            $this->applyPromoCode($promoService);
        }
    }

    public function applyPromoCode(PromoCodeService $promoService): void
    {
        $this->promoError = '';
        $this->promoSummary = '';

        $firstPlan = SubscriptionPlan::query()->active()->ordered()->first();
        if (! $firstPlan) {
            $this->promoError = 'Belum ada paket aktif untuk menerapkan kode promo.';

            return;
        }

        try {
            $eval = $promoService->evaluate($this->promoCodeInput, auth()->user(), $firstPlan);
        } catch (MidtransException $e) {
            $this->appliedPromoCode = '';
            $this->promoError = $e->getMessage();

            return;
        }

        $promo = $eval['promo'];
        $this->appliedPromoCode = $promo->code;
        $this->promoCodeInput = $promo->code;
        $this->promoSummary = "Kode {$promo->code} aktif ({$promo->typeLabel()}: {$promo->formattedValue()}).";
    }

    public function clearPromoCode(): void
    {
        $this->promoCodeInput = '';
        $this->appliedPromoCode = '';
        $this->promoSummary = '';
        $this->promoError = '';
    }

    public function selectPlan(int $planId, MidtransService $midtrans): void
    {
        $this->errorMessage = '';
        $this->statusMessage = '';
        $this->promoError = '';

        $plan = SubscriptionPlan::query()->active()->find($planId);

        if (! $plan) {
            $this->errorMessage = 'Paket yang dipilih tidak tersedia atau sudah dinonaktifkan.';

            return;
        }

        try {
            $transaction = $midtrans->createSnapTransaction(
                auth()->user(),
                $plan,
                $this->appliedPromoCode !== '' ? $this->appliedPromoCode : null
            );
        } catch (MidtransException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        if ($transaction->status === 'paid') {
            $invoiceInfo = $transaction->invoice_number ? " Nomor kwitansi: {$transaction->invoice_number}." : '';
            $this->statusMessage = "Voucher promo 100% berhasil diterapkan! Transaksi {$transaction->order_id} langsung lunas dan kredit telah ditambahkan.{$invoiceInfo}";
            $this->clearPromoCode();

            return;
        }

        $this->statusMessage = "Transaksi {$transaction->order_id} siap dibayar.";

        $this->dispatch('open-midtrans-snap', snapToken: $transaction->snap_token, orderId: $transaction->order_id);
    }

    public function resumeTransaction(string $transactionId): void
    {
        $this->errorMessage = '';

        $transaction = PaymentTransaction::query()
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->find($transactionId);

        if (! $transaction) {
            $this->errorMessage = 'Transaksi tidak ditemukan atau tidak lagi menunggu pembayaran.';

            return;
        }

        $this->dispatch('open-midtrans-snap', snapToken: $transaction->snap_token, orderId: $transaction->order_id);
    }

    public function recordSnapOutcome(string $state, string $orderId = ''): void
    {
        $user = auth()->user()->fresh();

        $this->statusMessage = match ($state) {
            'success' => "Pembayaran {$orderId} diterima. Saldo kredit akan diperbarui otomatis setelah notifikasi webhook terverifikasi (saldo saat ini: {$user->review_credits} kredit).",
            'pending' => "Menunggu penyelesaian pembayaran untuk {$orderId}. Anda dapat melanjutkannya dari tabel riwayat di bawah.",
            'error' => "Pembayaran {$orderId} gagal diproses. Silakan coba kembali.",
            default => 'Jendela pembayaran ditutup.',
        };
    }

    public function render(PromoCodeService $promoService)
    {
        $user = auth()->user()->loadMissing('subscriptionPlan');
        $plans = SubscriptionPlan::query()->active()->ordered()->get();

        $promoPreviews = [];
        if ($this->appliedPromoCode !== '') {
            foreach ($plans as $plan) {
                try {
                    $promoPreviews[$plan->id] = $promoService->evaluate($this->appliedPromoCode, $user, $plan);
                } catch (MidtransException) {
                    $this->appliedPromoCode = '';
                    $this->promoSummary = '';
                    $promoPreviews = [];
                    break;
                }
            }
        }

        $transactions = PaymentTransaction::query()
            ->where('user_id', auth()->id())
            ->with(['subscriptionPlan', 'promoCode'])
            ->latest()
            ->take(20)
            ->get();

        return view('livewire.subscriber.billing-plans', [
            'user' => $user,
            'plans' => $plans,
            'promoPreviews' => $promoPreviews,
            'transactions' => $transactions,
        ]);
    }
}
