<?php

namespace Tests\Feature;

use App\Actions\PurgeManuscriptAction;
use App\Models\ForensicFinding;
use App\Models\ManuscriptChunk;
use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZeroRetentionPurgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_and_scheduled_purge_remove_file_and_raw_text_while_keeping_report(): void
    {
        Storage::fake('private');

        $user = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $fileManual = 'manuscripts/'.$user->id.'/manual.pdf';
        $fileExpired = 'manuscripts/'.$user->id.'/expired.pdf';
        Storage::disk('private')->put($fileManual, 'secret manuscript content A');
        Storage::disk('private')->put($fileExpired, 'secret manuscript content B');

        $manualSession = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'ZR-MANUAL',
            'file_path' => $fileManual,
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Law',
            'output_language' => 'id',
            'status' => 'completed',
            'progress_percentage' => 100,
            'purge_at' => now()->addDays(7),
        ]);

        $expiredSession = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'ZR-EXPIRED',
            'file_path' => $fileExpired,
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Medicine',
            'output_language' => 'en',
            'status' => 'completed',
            'progress_percentage' => 100,
            'purge_at' => now()->subHour(),
        ]);

        foreach ([$manualSession, $expiredSession] as $s) {
            ManuscriptChunk::create([
                'review_session_id' => $s->id,
                'section_name' => 'abstract',
                'raw_text' => 'Confidential manuscript abstract text.',
            ]);
            ForensicFinding::create([
                'review_session_id' => $s->id,
                'pillar' => 'methodology',
                'severity' => 'major',
                'section_reference' => 'methods',
                'verbatim_quote' => 'Confidential sample quote from manuscript.',
                'forensic_analysis' => 'Missing control group.',
                'suggested_comment' => 'Add control group description.',
                'is_included_in_report' => true,
            ]);
            ReviewOutput::create([
                'review_session_id' => $s->id,
                'rubric_scores' => [['key' => 'methodology', 'label' => 'Metodologi', 'score' => 3, 'max_score' => 5, 'justification' => 'Needs control group']],
                'comments_to_author' => 'Final retained report.',
                'confidential_to_editor' => 'Confidential memo retained.',
            ]);
        }

        app(PurgeManuscriptAction::class)->execute($manualSession);
        $this->artisan('bestari:purge-manuscripts')->assertSuccessful();

        $this->assertFalse(Storage::disk('private')->exists($fileManual));
        $this->assertFalse(Storage::disk('private')->exists($fileExpired));

        foreach ([$manualSession->fresh(), $expiredSession->fresh()] as $s) {
            $this->assertNull($s->file_path);
            $this->assertNotNull($s->purged_at);
            $this->assertSame('', $s->chunks()->first()->raw_text);
            $this->assertSame(1, $s->findings()->count());
            $this->assertSame('Final retained report.', $s->output->comments_to_author);
        }
    }
}
