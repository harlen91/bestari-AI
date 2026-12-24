<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionOfferCampaign extends Model
{
    protected $fillable = [
        'created_by_admin_id',
        'subscription_plan_id',
        'promo_code_id',
        'target_user_id',
        'subject',
        'headline',
        'intro_message',
        'audience_segment',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin_id');
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SubscriptionOfferDelivery::class, 'campaign_id');
    }

    public function isSending(): bool
    {
        return $this->status === 'sending';
    }

    public function progressPercentage(): int
    {
        if ($this->total_recipients <= 0) {
            return 0;
        }

        $processed = $this->sent_count + $this->failed_count;

        return min(100, (int) round(($processed / $this->total_recipients) * 100));
    }

    public function segmentLabel(): string
    {
        return match ($this->audience_segment) {
            'all_verified' => 'Semua Pengguna Terverifikasi',
            'free_trial' => 'Pengguna Uji Coba',
            'low_credits' => 'Saldo Kredit Menipis',
            'expiring_soon' => 'Langganan Akan/Sudah Berakhir',
            'specific_user' => 'Pengguna Spesifik',
            default => ucfirst(str_replace('_', ' ', $this->audience_segment)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draf',
            'sending' => 'Mengirim',
            'completed' => 'Selesai',
            'failed' => 'Gagal',
            default => ucfirst($this->status),
        };
    }
}
