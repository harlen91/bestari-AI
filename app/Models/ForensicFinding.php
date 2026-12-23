<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForensicFinding extends Model
{
    protected $fillable = [
        'review_session_id',
        'parent_finding_id',
        'pillar',
        'severity',
        'section_reference',
        'verbatim_quote',
        'forensic_analysis',
        'suggested_comment',
        'is_included_in_report',
        'is_deterministic',
        'resolution_status',
    ];

    protected function casts(): array
    {
        return [
            'is_included_in_report' => 'boolean',
            'is_deterministic' => 'boolean',
        ];
    }

    public function reviewSession(): BelongsTo
    {
        return $this->belongsTo(ReviewSession::class);
    }

    public function parentFinding(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_finding_id');
    }

    public function resolutionLabel(): ?string
    {
        return match ($this->resolution_status) {
            'resolved' => 'Terselesaikan',
            'partial' => 'Parsial',
            'unresolved' => 'Belum Selesai',
            default => null,
        };
    }

    public function pillarLabel(): string
    {
        return match ($this->pillar) {
            'claim_evidence' => 'Klaim & Bukti',
            'novelty' => 'Kebaruan',
            'methodology' => 'Metodologi',
            'citation' => 'Sitasi & SOTA',
            'editorial' => 'Editorial',
            default => ucfirst(str_replace('_', ' ', $this->pillar)),
        };
    }

    public function severityLabel(): string
    {
        return match ($this->severity) {
            'critical' => 'Kritis',
            'major' => 'Mayor',
            'minor' => 'Minor',
            'praise' => 'Apresiasi',
            default => ucfirst($this->severity),
        };
    }
}
