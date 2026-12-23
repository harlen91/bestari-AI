<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\PaymentTransaction;
use App\Models\PromoRedemption;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\PaymentSettledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MidtransService
{
    public function __construct(
        protected ?PromoCodeService $promoCodeService = null,
        protected ?InvoiceService $invoiceService = null
    ) {
        $this->promoCodeService ??= app(PromoCodeService::class);
        $this->invoiceService ??= app(InvoiceService::class);
    }

    public function createSnapTransaction(User $user, SubscriptionPlan $plan, ?string $promoCode = null): PaymentTransaction
    {
        if (! $plan->is_active) {
            throw new MidtransException('Paket langganan ini sedang tidak aktif.');
        }

        $cleanPromo = trim((string) ($promoCode ?? ''));
        $settledUser = null;

        $transaction = DB::transaction(function () use ($user, $plan, $cleanPromo, &$settledUser): PaymentTransaction {
            $promoEval = null;
            $originalAmount = (int) $plan->price_idr;
            $discountAmount = 0;
            $finalAmount = $originalAmount;
            $bonusCredits = 0;
            $promo = null;

            if ($cleanPromo !== '') {
                $promoEval = $this->promoCodeService->evaluateLocked($cleanPromo, $user, $plan);
                $promo = $promoEval['promo'];
                $originalAmount = $promoEval['original_amount'];
                $discountAmount = $promoEval['discount_amount'];
                $finalAmount = $promoEval['final_amount'];
                $bonusCredits = $promoEval['bonus_credits'];
            }

            $orderId = 'BST-'.time().'-'.Str::upper(Str::random(5));

            if ($finalAmount === 0 && $promo !== null) {
                $tx = PaymentTransaction::create([
                    'order_id' => $orderId,
                    'user_id' => $user->id,
                    'subscription_plan_id' => $plan->id,
                    'promo_code_id' => $promo->id,
                    'gross_amount' => 0,
                    'original_amount' => $originalAmount,
                    'discount_amount' => $discountAmount,
                    'bonus_credits' => $bonusCredits,
                    'status' => 'paid',
                    'payment_type' => 'promo_voucher',
                    'paid_at' => now(),
                ]);

                $this->invoiceService->assignInvoiceNumber($tx);

                PromoRedemption::create([
                    'promo_code_id' => $promo->id,
                    'user_id' => $user->id,
                    'payment_transaction_id' => $tx->id,
                    'discount_amount' => $discountAmount,
                    'bonus_credits' => $bonusCredits,
                    'status' => 'redeemed',
                ]);

                $promo->increment('used_count');

                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $lockedUser->review_credits += (int) $plan->credits_included + $bonusCredits;

                if ($lockedUser->review_credits > 1) {
                    $lockedUser->low_credit_notified_at = null;
                }

                if ($plan->billing_type === 'recurring_days' && $plan->duration_days > 0) {
                    $baseDate = ($lockedUser->subscription_expires_at && $lockedUser->subscription_expires_at->isFuture())
                        ? $lockedUser->subscription_expires_at->copy()
                        : now();

                    $lockedUser->subscription_plan_id = $plan->id;
                    $lockedUser->subscription_expires_at = $baseDate->addDays($plan->duration_days);
                }

                $lockedUser->save();
                $settledUser = $lockedUser;

                return $tx;
            }

            $serverKey = (string) config('services.midtrans.server_key');
            if ($serverKey === '') {
                throw new MidtransException('Kunci server Midtrans belum dikonfigurasi pada server.');
            }

            $tx = PaymentTransaction::create([
                'order_id' => $orderId,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'promo_code_id' => $promo?->id,
                'gross_amount' => $finalAmount,
                'original_amount' => $originalAmount,
                'discount_amount' => $discountAmount,
                'bonus_credits' => $bonusCredits,
                'status' => 'pending',
            ]);

            if ($promo !== null) {
                PromoRedemption::create([
                    'promo_code_id' => $promo->id,
                    'user_id' => $user->id,
                    'payment_transaction_id' => $tx->id,
                    'discount_amount' => $discountAmount,
                    'bonus_credits' => $bonusCredits,
                    'status' => 'reserved',
                ]);

                $promo->increment('used_count');
            }

            return $tx;
        });

        if ($transaction->status === 'paid') {
            if ($settledUser instanceof User) {
                try {
                    $settledUser->notify(new PaymentSettledNotification($transaction->loadMissing(['subscriptionPlan', 'promoCode'])));
                } catch (Throwable $e) {
                    Log::warning('Gagal mengirim email PaymentSettledNotification: '.$e->getMessage());
                }
            }

            return $transaction->fresh();
        }

        $serverKey = (string) config('services.midtrans.server_key');
        $itemName = $transaction->promo_code_id
            ? Str::limit($plan->name.' (Promo)', 50, '')
            : Str::limit($plan->name, 50, '');

        $payload = [
            'transaction_details' => [
                'order_id' => $transaction->order_id,
                'gross_amount' => (int) $transaction->gross_amount,
            ],
            'item_details' => [
                [
                    'id' => Str::limit($plan->slug, 50, ''),
                    'price' => (int) $transaction->gross_amount,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'customer_details' => [
                'first_name' => Str::limit($user->name, 50, ''),
                'email' => $user->email,
            ],
            'callbacks' => [
                'finish' => route('billing'),
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic '.base64_encode($serverKey.':'),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
                ->timeout(30)
                ->post((string) config('services.midtrans.snap_url'), $payload);
        } catch (Throwable $e) {
            $transaction->update([
                'status' => 'failed',
                'midtrans_payload' => ['error' => $e->getMessage()],
            ]);
            $this->promoCodeService->releaseRedemptionForTransaction($transaction);

            throw new MidtransException('Gagal terhubung ke layanan pembayaran Midtrans.');
        }

        $body = $response->json() ?? [];

        if (! $response->successful() || empty($body['token'])) {
            $transaction->update([
                'status' => 'failed',
                'midtrans_payload' => is_array($body) ? $body : ['status' => $response->status()],
            ]);
            $this->promoCodeService->releaseRedemptionForTransaction($transaction);

            $message = is_array($body['error_messages'] ?? null)
                ? implode(' ', $body['error_messages'])
                : 'Midtrans tidak mengembalikan token transaksi.';

            throw new MidtransException($message);
        }

        $transaction->update([
            'snap_token' => $body['token'],
            'snap_redirect_url' => $body['redirect_url'] ?? null,
        ]);

        return $transaction->fresh();
    }

    public function handleWebhookNotification(array $payload): PaymentTransaction
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $serverKey = (string) config('services.midtrans.server_key');

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        abort_unless(
            $serverKey !== '' && $signatureKey !== '' && hash_equals($expectedSignature, $signatureKey),
            403,
            'Invalid Midtrans Signature'
        );

        $settledUser = null;

        $result = DB::transaction(function () use ($payload, $orderId, &$settledUser): PaymentTransaction {
            $transaction = PaymentTransaction::where('order_id', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status === 'paid') {
                return $transaction;
            }

            $transaction->midtrans_payload = $payload;
            $transaction->payment_type = $payload['payment_type'] ?? $transaction->payment_type;

            $txStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

            if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
                $transaction->status = 'paid';
                $transaction->paid_at = now();
                $transaction->save();

                $this->invoiceService->assignInvoiceNumber($transaction);

                PromoRedemption::query()
                    ->where('payment_transaction_id', $transaction->id)
                    ->where('status', 'reserved')
                    ->update(['status' => 'redeemed']);

                $user = User::whereKey($transaction->user_id)->lockForUpdate()->firstOrFail();
                $plan = $transaction->subscriptionPlan;

                $user->review_credits += (int) $plan->credits_included + (int) $transaction->bonus_credits;

                if ($user->review_credits > 1) {
                    $user->low_credit_notified_at = null;
                }

                if ($plan->billing_type === 'recurring_days' && $plan->duration_days > 0) {
                    $baseDate = ($user->subscription_expires_at && $user->subscription_expires_at->isFuture())
                        ? $user->subscription_expires_at->copy()
                        : now();

                    $user->subscription_plan_id = $plan->id;
                    $user->subscription_expires_at = $baseDate->addDays($plan->duration_days);
                }

                $user->save();
                $settledUser = $user;

                return $transaction;
            }

            if ($txStatus === 'expire') {
                $transaction->status = 'expired';
                $this->promoCodeService->releaseRedemptionForTransaction($transaction);
            } elseif ($txStatus === 'cancel') {
                $transaction->status = 'cancelled';
                $this->promoCodeService->releaseRedemptionForTransaction($transaction);
            } elseif ($txStatus === 'deny' || ($txStatus === 'capture' && $fraudStatus !== 'accept')) {
                $transaction->status = 'failed';
                $this->promoCodeService->releaseRedemptionForTransaction($transaction);
            }

            $transaction->save();

            return $transaction;
        });

        if ($settledUser instanceof User) {
            try {
                $settledUser->notify(new PaymentSettledNotification($result->loadMissing('subscriptionPlan')));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim email PaymentSettledNotification: '.$e->getMessage());
            }
        }

        return $result;
    }
}
