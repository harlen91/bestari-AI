<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentTransaction extends Model
{
    use HasUuids;

    protected $fillable = [
        'order_id',
        'user_id',
        'subscription_plan_id',
        'promo_code_id',
        'gross_amount',
        'original_amount',
        'discount_amount',
        'bonus_credits',
        'status',
        'payment_type',
        'snap_token',
        'snap_redirect_url',
        'midtrans_payload',
        'paid_at',
        'invoice_number',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'original_amount' => 'integer',
            'discount_amount' => 'integer',
            'bonus_credits' => 'integer',
            'midtrans_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function promoRedemption(): HasOne
    {
        return $this->hasOne(PromoRedemption::class);
    }

    public function formattedAmount(): string
    {
        return 'Rp'.number_format($this->gross_amount, 0, ',', '.');
    }

    public function formattedOriginalAmount(): string
    {
        return 'Rp'.number_format($this->original_amount ?? $this->gross_amount, 0, ',', '.');
    }

    public function formattedDiscountAmount(): string
    {
        return 'Rp'.number_format($this->discount_amount, 0, ',', '.');
    }
}
