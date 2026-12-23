<?php

namespace Tests\Feature;

use App\Models\ForensicFinding;
use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpWord\IOFactory;
use Tests\TestCase;

class DocxExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_export_valid_docx_report(): void
    {
        $owner = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $session = ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'EXP-2026-099',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Electrical Engineering',
            'output_language' => 'en',
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'minor',
        ]);

        ForensicFinding::create([
            'review_session_id' => $session->id,
            'pillar' => 'claim_evidence',
            'severity' => 'minor',
            'section_reference' => 'results_discussion',
            'verbatim_quote' => 'Efficiency rose by 3 percent across all tested prototypes.',
            'forensic_analysis' => 'Table values match text; clarify ambient temperature.',
            'suggested_comment' => 'State ambient test temperature alongside efficiency gain.',
            'is_included_in_report' => true,
        ]);

        ReviewOutput::create([
            'review_session_id' => $session->id,
            'rubric_scores' => [
                ['key' => 'novelty', 'label' => 'Novelty', 'score' => 4, 'max_score' => 5, 'justification' => 'Clear hardware contribution.'],
            ],
            'comments_to_author' => "## Summary\n\nSolid experimental study.\n- Clarify ambient temperature.",
            'confidential_to_editor' => 'Recommend minor revision.',
        ]);

        $response = $this->actingAs($owner)->get(route('reviews.export-docx', $session));
        $response->assertOk();
        $this->assertStringContainsString('Bestari-Review-exp-2026-099.docx', (string) $response->headers->get('content-disposition'));

        $tempFile = $response->getFile()->getPathname();
        $loadedDoc = IOFactory::load($tempFile);
        $this->assertGreaterThanOrEqual(2, count($loadedDoc->getSections()));
    }
}
