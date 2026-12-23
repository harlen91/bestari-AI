<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'max_uses',
        'used_count',
        'max_uses_per_user',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'max_uses_per_user' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'percent_discount' => 'Diskon Persen',
            'fixed_discount' => 'Diskon Nominal',
            'bonus_credits' => 'Bonus Kredit',
            default => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }

    public function formattedValue(): string
    {
        return match ($this->type) {
            'percent_discount' => $this->value.'%',
            'fixed_discount' => 'Rp'.number_format($this->value, 0, ',', '.'),
            'bonus_credits' => '+'.$this->value.' kredit',
            default => (string) $this->value,
        };
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->max_uses !== null && $this->used_count >= $this->max_uses;
    }
}
