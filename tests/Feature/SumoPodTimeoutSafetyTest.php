<?php

namespace Tests\Feature;

use App\Exceptions\SumoPodException;
use App\Models\ManuscriptChunk;
use App\Models\ReviewSession;
use App\Models\User;
use App\Services\ReviewPipelineRunner;
use App\Services\SumoPodClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SumoPodTimeoutSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_effective_timeout_clamps_safely_below_php_limit(): void
    {
        $client = new SumoPodClient;

        $this->assertSame(25, $client->resolveEffectiveTimeout(30, 90));
        $this->assertSame(90, $client->resolveEffectiveTimeout(120, 90));
        $this->assertSame(90, $client->resolveEffectiveTimeout(0, 90));
        $this->assertSame(10, $client->resolveEffectiveTimeout(12, 90));
    }

    public function test_timeout_throws_clear_sumopod_exception_without_retrying_slow_request(): void
    {
        config([
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-key',
            'services.sumopod.timeout' => 90,
        ]);

        $attempts = 0;
        Http::fake([
            '*/chat/completions' => function () use (&$attempts) {
                $attempts++;
                throw new ConnectionException('cURL error 28: Operation timed out after 90001 milliseconds');
            },
        ]);

        $client = new SumoPodClient;

        try {
            $client->chatJsonWithUsage('deepseek-v4.1-flash:netra', 'system', 'user');
            $this->fail('Expected SumoPodException was not thrown.');
        } catch (SumoPodException $e) {
            $this->assertStringContainsString('batas waktu', $e->getMessage());
            $this->assertStringContainsString('Ulangi dari Tahap Gagal', $e->getMessage());
        }

        $this->assertSame(1, $attempts);
    }

    public function test_pipeline_runner_handles_timeout_gracefully_and_refunds_credit(): void
    {
        config([
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-key',
            'services.sumopod.timeout' => 90,
            'bestari.pipeline_mode' => 'step_by_step',
        ]);

        $user = User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'review_credits' => 3,
        ]);

        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'TIMEOUT-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Computer Science',
            'output_language' => 'id',
            'execution_mode' => 'step_by_step',
            'status' => 'auditing',
            'progress_percentage' => 15,
            'current_stage_index' => 1,
            'credit_refunded' => false,
        ]);

        ManuscriptChunk::create([
            'review_session_id' => $session->id,
            'section_name' => 'abstract',
            'raw_text' => 'Sample manuscript text for timeout handling verification.',
            'extracted_metadata' => [],
        ]);

        Http::fake([
            '*/chat/completions' => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 90001 milliseconds'),
        ]);

        $updated = app(ReviewPipelineRunner::class)->runNextStage($session);

        $this->assertSame('failed', $updated->status);
        $this->assertTrue($updated->credit_refunded);
        $this->assertStringContainsString('batas waktu', (string) $updated->error_message);
        $this->assertSame(4, $user->fresh()->review_credits);
        $this->assertDatabaseHas('review_stage_logs', [
            'review_session_id' => $session->id,
            'stage_name' => 'claim_evidence',
            'status' => 'failed',
        ]);
    }
}
