<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewOutput extends Model
{
    protected $fillable = [
        'review_session_id',
        'rubric_scores',
        'comments_to_author',
        'confidential_to_editor',
    ];

    protected function casts(): array
    {
        return [
            'rubric_scores' => 'array',
        ];
    }

    public function reviewSession(): BelongsTo
    {
        return $this->belongsTo(ReviewSession::class);
    }
}
