<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\PaymentTransaction;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromoCodeService
{
    public function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    public function evaluate(string $rawCode, User $user, SubscriptionPlan $plan): array
    {
        $normalized = $this->normalizeCode($rawCode);
        if ($normalized === '') {
            throw new MidtransException('Masukkan kode promo terlebih dahulu.');
        }

        $promo = PromoCode::where('code', $normalized)->first();

        return $this->validateAndCompute($promo, $user, $plan);
    }

    public function evaluateLocked(string $rawCode, User $user, SubscriptionPlan $plan): array
    {
        $normalized = $this->normalizeCode($rawCode);
        if ($normalized === '') {
            throw new MidtransException('Masukkan kode promo terlebih dahulu.');
        }

        $promo = PromoCode::where('code', $normalized)->lockForUpdate()->first();

        return $this->validateAndCompute($promo, $user, $plan);
    }

    public function releaseRedemptionForTransaction(PaymentTransaction $transaction): void
    {
        $callback = function () use ($transaction): void {
            $redemption = PromoRedemption::query()
                ->where('payment_transaction_id', $transaction->id)
                ->where('status', 'reserved')
                ->lockForUpdate()
                ->first();

            if (! $redemption) {
                return;
            }

            $redemption->update(['status' => 'released']);

            $promo = PromoCode::whereKey($redemption->promo_code_id)->lockForUpdate()->first();
            if ($promo && $promo->used_count > 0) {
                $promo->decrement('used_count');
            }
        };

        if (DB::transactionLevel() > 0) {
            $callback();

            return;
        }

        DB::transaction($callback);
    }

    protected function validateAndCompute(?PromoCode $promo, User $user, SubscriptionPlan $plan): array
    {
        if (! $promo || ! $promo->is_active) {
            throw new MidtransException('Kode promo tidak ditemukan atau sudah tidak aktif.');
        }

        if ($promo->isExpired()) {
            throw new MidtransException("Kode promo {$promo->code} sudah kedaluwarsa.");
        }

        if ($promo->isExhausted()) {
            throw new MidtransException("Kuota penggunaan kode promo {$promo->code} sudah habis.");
        }

        $userUses = PromoRedemption::query()
            ->where('promo_code_id', $promo->id)
            ->where('user_id', $user->id)
            ->whereIn('status', ['reserved', 'redeemed'])
            ->count();

        if ($userUses >= $promo->max_uses_per_user) {
            throw new MidtransException("Akun Anda sudah mencapai batas penggunaan kode promo {$promo->code}.");
        }

        $original = (int) $plan->price_idr;
        $discount = 0;
        $bonusCredits = 0;

        if ($promo->type === 'percent_discount') {
            $percent = min(100, max(0, (int) $promo->value));
            $discount = (int) round($original * $percent / 100);
        } elseif ($promo->type === 'fixed_discount') {
            $discount = min($original, max(0, (int) $promo->value));
        } elseif ($promo->type === 'bonus_credits') {
            $bonusCredits = max(0, (int) $promo->value);
        }

        $finalAmount = max(0, $original - $discount);

        if ($finalAmount > 0 && $finalAmount < 1000 && $original >= 1000) {
            $finalAmount = 1000;
            $discount = $original - 1000;
        }

        return [
            'promo' => $promo,
            'original_amount' => $original,
            'discount_amount' => $discount,
            'final_amount' => $finalAmount,
            'bonus_credits' => $bonusCredits,
        ];
    }
}
