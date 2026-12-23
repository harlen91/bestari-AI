<?php

namespace Tests\Feature;

use App\Livewire\Subscriber\ReviewWorkbench;
use App\Models\ForensicFinding;
use App\Models\ManuscriptChunk;
use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewWorkbenchTest extends TestCase
{
    use RefreshDatabase;

    public function test_workbench_supports_comment_editing_manual_finding_rubric_update_and_recompile(): void
    {
        config([
            'services.sumopod.base_url' => 'https://api.sumopod.com/v1',
            'services.sumopod.api_key' => 'test-key',
        ]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'recommended_decision' => 'minor',
                            'rubric_scores' => [
                                ['key' => 'novelty', 'score' => 4, 'justification' => 'Good novelty after revision.'],
                            ],
                            'comments_to_author' => '## Recompiled Report\n\nUpdated from selected findings.',
                            'confidential_to_editor' => 'Updated memo for editor.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $user = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'WB-2026-007',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Informatics',
            'output_language' => 'id',
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'major',
        ]);

        ManuscriptChunk::create([
            'review_session_id' => $session->id,
            'section_name' => 'abstract',
            'raw_text' => 'Penelitian ini mengembangkan algoritma klasifikasi citra medis tanpa validasi eksternal.',
        ]);

        $finding = ForensicFinding::create([
            'review_session_id' => $session->id,
            'pillar' => 'methodology',
            'severity' => 'major',
            'section_reference' => 'abstract',
            'verbatim_quote' => 'tanpa validasi eksternal',
            'forensic_analysis' => 'Generalizability risk.',
            'suggested_comment' => 'Original comment.',
            'is_included_in_report' => true,
        ]);

        ReviewOutput::create([
            'review_session_id' => $session->id,
            'rubric_scores' => [
                ['key' => 'novelty', 'label' => 'Kebaruan', 'score' => 3, 'max_score' => 5, 'weight' => 100, 'justification' => 'Initial note.'],
            ],
            'comments_to_author' => 'Initial report.',
            'confidential_to_editor' => 'Initial memo.',
        ]);

        Livewire::actingAs($user)
            ->test(ReviewWorkbench::class, ['session' => $session])
            ->assertDontSee('escapeRegExp')
            ->assertDontSee('applyQuote(section, quote)')
            ->assertDontSee('data-active-mark')
            ->set("findingComments.{$finding->id}", 'Updated reviewer comment for author.')
            ->call('saveFindingComment', $finding->id)
            ->call('toggleFindingIncluded', $finding->id)
            ->set('manualPillar', 'editorial')
            ->set('manualSeverity', 'minor')
            ->set('manualSection', 'abstract')
            ->set('manualAnalysis', 'Istilah teknis belum didefinisikan secara konsisten.')
            ->set('manualComment', 'Mohon tambahkan definisi istilah pada pendahuluan.')
            ->call('addManualFinding')
            ->set('rubricScores.0.score', 4)
            ->set('rubricScores.0.justification', 'Kebaruan sudah cukup baik setelah klarifikasi.')
            ->call('saveRubricScores')
            ->call('recompileReport')
            ->assertHasNoErrors()
            ->assertSet('finalRecommendation', 'minor')
            ->set('previewMarkdown', true)
            ->assertSee('Updated from selected findings.');

        $this->assertSame('Updated reviewer comment for author.', $finding->fresh()->suggested_comment);
        $this->assertFalse($finding->fresh()->is_included_in_report);
        $this->assertSame(2, $session->findings()->count());
        $this->assertSame('minor', $session->fresh()->final_recommendation);
    }
}
