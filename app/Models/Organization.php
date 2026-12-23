<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'journal_issn',
        'shared_credits',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'shared_credits' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function reviewSessions(): HasMany
    {
        return $this->hasMany(ReviewSession::class);
    }

    public function journalRubrics(): HasMany
    {
        return $this->hasMany(JournalRubric::class);
    }

    public function deskEvaluationBatches(): HasMany
    {
        return $this->hasMany(DeskEvaluationBatch::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->memberships()->where('user_id', $user->id)->exists();
    }

    public function roleFor(User $user): ?string
    {
        return $this->memberships()
            ->where('user_id', $user->id)
            ->value('role');
    }

    public function isEditor(User $user): bool
    {
        $role = $this->roleFor($user);

        return in_array($role, ['chief_editor', 'section_editor'], true);
    }
}
