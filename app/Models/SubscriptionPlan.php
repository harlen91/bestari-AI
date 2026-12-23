<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'billing_type',
        'price_idr',
        'credits_included',
        'duration_days',
        'features_list',
        'allowed_tiers',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'credits_included' => 'integer',
            'duration_days' => 'integer',
            'features_list' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('price_idr');
    }

    public function formattedPrice(): string
    {
        return 'Rp'.number_format($this->price_idr, 0, ',', '.');
    }

    public function durationLabel(): string
    {
        if ($this->billing_type === 'topup_quota' || $this->duration_days === 0) {
            return 'Tanpa kedaluwarsa';
        }

        return $this->duration_days.' hari';
    }
}
