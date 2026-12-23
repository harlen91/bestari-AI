<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeskEvaluationItem extends Model
{
    protected $fillable = [
        'desk_evaluation_batch_id',
        'manuscript_code',
        'original_filename',
        'word_count',
        'imrad_score',
        'missing_sections',
        'total_references',
        'recent_ratio_percent',
        'orphan_citations_count',
        'uncited_references_count',
        'critical_flags',
        'recommendation',
        'summary_notes',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'word_count' => 'integer',
            'imrad_score' => 'integer',
            'missing_sections' => 'array',
            'total_references' => 'integer',
            'recent_ratio_percent' => 'float',
            'orphan_citations_count' => 'integer',
            'uncited_references_count' => 'integer',
            'critical_flags' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DeskEvaluationBatch::class, 'desk_evaluation_batch_id');
    }

    public function recommendationLabel(): string
    {
        return match ($this->recommendation) {
            'proceed_peer_review' => 'Lanjut Peer-Review',
            'major_fix_before_review' => 'Perbaiki Sebelum Reviu',
            'desk_reject' => 'Desk Reject',
            default => ucfirst(str_replace('_', ' ', $this->recommendation)),
        };
    }
}
