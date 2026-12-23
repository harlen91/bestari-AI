<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalRubric extends Model
{
    protected $fillable = [
        'user_id',
        'organization_id',
        'name',
        'tier_category',
        'discipline',
        'criteria_schema',
        'is_system_preset',
    ];

    protected function casts(): array
    {
        return [
            'criteria_schema' => 'array',
            'is_system_preset' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function reviewSessions(): HasMany
    {
        return $this->hasMany(ReviewSession::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $orgIds = $user->organizationIds();

        return $query->where(function (Builder $q) use ($user, $orgIds): void {
            $q->where('is_system_preset', true)
                ->orWhere('user_id', $user->id);

            if ($orgIds !== []) {
                $q->orWhereIn('organization_id', $orgIds);
            }
        });
    }
}
