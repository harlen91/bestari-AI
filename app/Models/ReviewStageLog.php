<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewStageLog extends Model
{
    protected $fillable = [
        'review_session_id',
        'stage_name',
        'model_name',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'duration_ms',
        'estimated_cost_usd',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'duration_ms' => 'integer',
            'estimated_cost_usd' => 'float',
        ];
    }

    public function reviewSession(): BelongsTo
    {
        return $this->belongsTo(ReviewSession::class);
    }
}
