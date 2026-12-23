<?php

namespace Tests\Feature;

use App\Models\ForensicFinding;
use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Models\User;
use App\Services\DocxReportExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpWord\IOFactory;
use Tests\TestCase;

class MultiFormatExportAndBkdTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_export_valid_pdf_and_other_user_is_forbidden(): void
    {
        $owner = User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'institution' => 'Institut Teknologi Contoh',
        ]);
        $other = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $session = ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'PDF-2026-011',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Biomedical Informatics',
            'output_language' => 'id',
            'round_number' => 2,
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'minor',
        ]);

        ForensicFinding::create([
            'review_session_id' => $session->id,
            'pillar' => 'citation',
            'severity' => 'major',
            'section_reference' => 'references',
            'verbatim_quote' => '[9]',
            'forensic_analysis' => 'Orphan citation detected.',
            'suggested_comment' => 'Add missing reference entry.',
            'is_included_in_report' => true,
            'is_deterministic' => true,
            'resolution_status' => 'unresolved',
        ]);

        ReviewOutput::create([
            'review_session_id' => $session->id,
            'rubric_scores' => [
                ['key' => 'novelty', 'label' => 'Kebaruan', 'score' => 4, 'max_score' => 5, 'weight' => 40, 'justification' => 'Kontribusi jelas.'],
            ],
            'comments_to_author' => "## Ringkasan\n\nRevisi minor diperlukan.",
            'confidential_to_editor' => 'Layak dilanjutkan setelah perbaikan sitasi.',
        ]);

        $response = $this->actingAs($owner)->get(route('reviews.export-pdf', $session));
        $response->assertOk();
        $this->assertStringContainsString('Bestari-Review-pdf-2026-011.pdf', (string) $response->headers->get('content-disposition'));

        $bytes = file_get_contents($response->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF-', (string) $bytes);

        $this->actingAs($other)->get(route('reviews.export-pdf', $session))->assertForbidden();

        // DOCX export should also handle Round-2 deterministic & resolution tags cleanly
        $docxPath = app(DocxReportExporter::class)->export($session);
        $doc = IOFactory::load($docxPath);
        $this->assertGreaterThanOrEqual(2, count($doc->getSections()));
        @unlink($docxPath);
    }

    public function test_bkd_export_csv_and_pdf_respect_ownership_and_status(): void
    {
        $owner = User::factory()->create([
            'name' => 'Dr. Reviewer Satu',
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'institution' => 'Universitas Nusantara',
        ]);
        $other = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'BKD-DONE-01',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Education',
            'output_language' => 'id',
            'round_number' => 2,
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'accept',
        ]);

        ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'BKD-QUEUE-02',
            'target_tier' => 'sinta_3_6',
            'discipline' => 'History',
            'output_language' => 'id',
            'status' => 'queued',
            'progress_percentage' => 5,
        ]);

        ReviewSession::create([
            'user_id' => $other->id,
            'manuscript_code' => 'BKD-OTHER-03',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Physics',
            'output_language' => 'en',
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'major',
        ]);

        $csvResponse = $this->actingAs($owner)->get(route('dashboard.export-bkd', ['format' => 'csv']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        $csv = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('BKD-DONE-01', $csv);
        $this->assertStringContainsString('R2', $csv);
        $this->assertStringNotContainsString('BKD-QUEUE-02', $csv);
        $this->assertStringNotContainsString('BKD-OTHER-03', $csv);

        $pdfResponse = $this->actingAs($owner)->get(route('dashboard.export-bkd', ['format' => 'pdf']));
        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }
}
