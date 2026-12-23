<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReviewSession extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'organization_id',
        'journal_rubric_id',
        'parent_session_id',
        'manuscript_code',
        'file_path',
        'target_tier',
        'discipline',
        'output_language',
        'round_number',
        'author_rebuttal_text',
        'execution_mode',
        'status',
        'progress_percentage',
        'current_stage_index',
        'current_stage_label',
        'error_message',
        'final_recommendation',
        'credit_refunded',
        'purge_at',
        'purged_at',
    ];

    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'progress_percentage' => 'integer',
            'current_stage_index' => 'integer',
            'credit_refunded' => 'boolean',
            'purge_at' => 'datetime',
            'purged_at' => 'datetime',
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

    public function journalRubric(): BelongsTo
    {
        return $this->belongsTo(JournalRubric::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ManuscriptChunk::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ForensicFinding::class);
    }

    public function output(): HasOne
    {
        return $this->hasOne(ReviewOutput::class);
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(ReviewStageLog::class);
    }

    public function parentSession(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_session_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_session_id');
    }

    public function isRevisionRound(): bool
    {
        return $this->parent_session_id !== null && $this->round_number > 1;
    }

    public function usesStepByStep(): bool
    {
        return $this->execution_mode === 'step_by_step';
    }

    public function isPurged(): bool
    {
        return $this->purged_at !== null;
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, ['queued', 'parsing', 'auditing'], true);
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

    public function recommendationLabel(): string
    {
        return match ($this->final_recommendation) {
            'accept' => 'Accept',
            'minor' => 'Minor Revision',
            'major' => 'Major Revision',
            'reject' => 'Reject',
            default => 'Belum ditentukan',
        };
    }
}
