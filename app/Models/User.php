<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'review_credits',
        'subscription_plan_id',
        'subscription_expires_at',
        'preferred_language',
        'institution',
        'default_retention_hours',
        'notify_on_review_completed',
        'allow_marketing_emails',
        'low_credit_notified_at',
        'is_active',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'review_credits' => 'integer',
            'subscription_expires_at' => 'datetime',
            'default_retention_hours' => 'integer',
            'notify_on_review_completed' => 'boolean',
            'allow_marketing_emails' => 'boolean',
            'low_credit_notified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function reviewSessions(): HasMany
    {
        return $this->hasMany(ReviewSession::class);
    }

    public function journalRubrics(): HasMany
    {
        return $this->hasMany(JournalRubric::class);
    }

    public function creditAdjustments(): HasMany
    {
        return $this->hasMany(CreditAdjustment::class);
    }

    public function ownedOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'owner_id');
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function organizationIds(): array
    {
        return $this->organizationMemberships()
            ->pluck('organization_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function hasActiveSubscription(): bool
    {
        if (! $this->subscriptionPlan) {
            return false;
        }

        if ($this->subscriptionPlan->billing_type === 'topup_quota') {
            return true;
        }

        return $this->subscription_expires_at !== null && $this->subscription_expires_at->isFuture();
    }

    public function canAccessTier(string $tier): bool
    {
        if ($this->isSuperAdmin() || ! $this->subscriptionPlan) {
            return true;
        }

        if ($this->subscriptionPlan->allowed_tiers === 'sinta_only') {
            return str_starts_with($tier, 'sinta_');
        }

        return true;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }

    public function avatarColor(): string
    {
        $pool = [
            '#E05C5C',
            '#E07A2F',
            '#C9A227',
            '#5BAD6F',
            '#2A9D8F',
            '#3A7DC9',
            '#6A5ACD',
            '#A855A8',
            '#D45E8A',
            '#5C8A6E',
        ];

        return $pool[abs((int) ($this->id ?? 0)) % count($pool)];
    }
}
