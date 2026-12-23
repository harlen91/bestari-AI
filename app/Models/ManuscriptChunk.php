<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManuscriptChunk extends Model
{
    protected $fillable = [
        'review_session_id',
        'section_name',
        'raw_text',
        'extracted_metadata',
    ];

    protected function casts(): array
    {
        return [
            'extracted_metadata' => 'array',
        ];
    }

    public function reviewSession(): BelongsTo
    {
        return $this->belongsTo(ReviewSession::class);
    }

    public function sectionLabel(): string
    {
        return match ($this->section_name) {
            'abstract' => 'Abstrak',
            'introduction' => 'Pendahuluan',
            'methods' => 'Metodologi',
            'results_discussion' => 'Hasil & Pembahasan',
            'conclusion' => 'Kesimpulan',
            'references' => 'Daftar Pustaka',
            default => ucfirst(str_replace('_', ' ', $this->section_name)),
        };
    }
}
