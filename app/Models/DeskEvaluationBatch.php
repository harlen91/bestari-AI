<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeskEvaluationBatch extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'organization_id',
        'title',
        'target_tier',
        'discipline',
        'status',
        'total_manuscripts',
        'desk_reject_count',
        'proceed_count',
    ];

    protected function casts(): array
    {
        return [
            'total_manuscripts' => 'integer',
            'desk_reject_count' => 'integer',
            'proceed_count' => 'integer',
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

    public function items(): HasMany
    {
        return $this->hasMany(DeskEvaluationItem::class);
    }

    public function tierLabel(): string
    {
        return match ($this->target_tier) {
            'sinta_1_2' => 'SINTA 1-2',
            'sinta_3_6' => 'SINTA 3-6',
            'scopus_q1_q2' => 'Scopus Q1-Q2',
            'scopus_q3_q4' => 'Scopus Q3-Q4',
            default => strtoupper(str_replace('_', ' ', $this->target_tier)),
        };
    }
}
