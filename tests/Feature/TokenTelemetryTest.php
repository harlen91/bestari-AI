<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminDashboard;
use App\Models\PaymentTransaction;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SumoPodClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TokenTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sumopod_client_records_token_usage_duration_and_cost(): void
    {
        config([
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-usage-key',
        ]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => '{"ok":true}']]],
                'usage' => [
                    'prompt_tokens' => 1000000,
                    'completion_tokens' => 500000,
                    'total_tokens' => 1500000,
                ],
            ], 200),
        ]);

        $result = app(SumoPodClient::class)->chatJsonWithUsage(
            'deepseek-v4-flash',
            'Return JSON',
            'Ping'
        );

        $this->assertTrue($result['data']['ok']);
        $this->assertSame(1000000, $result['usage']['prompt_tokens']);
        $this->assertSame(500000, $result['usage']['completion_tokens']);
        $this->assertSame(1500000, $result['usage']['total_tokens']);
        $this->assertEqualsWithDelta(0.28, $result['estimated_cost_usd'], 0.0001);
        $this->assertIsInt($result['duration_ms']);
    }

    public function test_admin_dashboard_displays_unit_economics_and_margin_from_stage_logs(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['bestari.usd_to_idr' => 16000]);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        PaymentTransaction::create([
            'order_id' => 'BST-UE-001',
            'user_id' => $subscriber->id,
            'subscription_plan_id' => $plan->id,
            'gross_amount' => 79000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $session = ReviewSession::create([
            'user_id' => $subscriber->id,
            'manuscript_code' => 'UE-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Informatics',
            'output_language' => 'id',
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);

        ReviewStageLog::create([
            'review_session_id' => $session->id,
            'stage_name' => 'claim_evidence',
            'model_name' => 'deepseek-v4.1-flash:netra',
            'prompt_tokens' => 4000,
            'completion_tokens' => 1000,
            'total_tokens' => 5000,
            'duration_ms' => 2500,
            'estimated_cost_usd' => 0.25,
            'status' => 'completed',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->assertSee('Unit Economics')
            ->assertSee('5.000')
            ->assertSee('Rp4.000')
            ->assertSee('Rp75.000')
            ->assertSee('2,50 dtk');
    }
}
