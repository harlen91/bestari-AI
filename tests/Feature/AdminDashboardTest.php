<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminDashboard;
use App\Models\ManuscriptChunk;
use App\Models\PaymentTransaction;
use App\Models\ReviewSession;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_computes_real_period_kpis_breakdowns_and_plan_performance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $proPlan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        PaymentTransaction::create([
            'order_id' => 'BST-NOW-001',
            'user_id' => $subscriber->id,
            'subscription_plan_id' => $proPlan->id,
            'gross_amount' => 79000,
            'status' => 'paid',
            'payment_type' => 'qris',
            'paid_at' => now()->subDay(),
        ]);

        PaymentTransaction::create([
            'order_id' => 'BST-OLD-002',
            'user_id' => $subscriber->id,
            'subscription_plan_id' => $proPlan->id,
            'gross_amount' => 79000,
            'status' => 'paid',
            'payment_type' => 'bank_transfer',
            'paid_at' => now()->subDays(45),
        ]);

        ReviewSession::create([
            'user_id' => $subscriber->id,
            'manuscript_code' => 'MS-COMP-1',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'NLP',
            'output_language' => 'en',
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'minor',
        ]);

        ReviewSession::create([
            'user_id' => $subscriber->id,
            'manuscript_code' => 'MS-PROC-2',
            'target_tier' => 'sinta_3_6',
            'discipline' => 'Education',
            'output_language' => 'id',
            'status' => 'queued',
            'progress_percentage' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-theme-scope="admin-flip7"', false)
            ->assertSee('Dashboard Super Admin');

        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->assertSee('Rp79.000')
            ->assertSee('MS-COMP-1')
            ->assertSee('MS-PROC-2')
            ->call('setPeriod', 'all')
            ->assertSee('Rp158.000')
            ->call('setSessionStatusFilter', 'completed')
            ->assertSee('MS-COMP-1')
            ->assertDontSee('MS-PROC-2')
            ->call('setSessionStatusFilter', 'processing')
            ->assertSee('MS-PROC-2')
            ->assertDontSee('MS-COMP-1');
    }

    public function test_admin_can_trigger_overdue_zero_retention_purge_from_dashboard(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();

        $filePath = 'manuscripts/'.$subscriber->id.'/overdue.pdf';
        Storage::disk('private')->put($filePath, 'confidential overdue text');

        $session = ReviewSession::create([
            'user_id' => $subscriber->id,
            'manuscript_code' => 'MS-OVERDUE',
            'file_path' => $filePath,
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Law',
            'output_language' => 'id',
            'status' => 'completed',
            'progress_percentage' => 100,
            'purge_at' => now()->subHours(2),
        ]);

        ManuscriptChunk::create([
            'review_session_id' => $session->id,
            'section_name' => 'abstract',
            'raw_text' => 'Confidential text.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-theme-scope="admin-flip7"', false)
            ->assertSee('Dashboard Super Admin');

        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->assertSee('Jalankan Purge Sekarang (1)')
            ->call('runPurgeNow')
            ->assertSee('1 naskah kedaluwarsa telah dibersihkan');

        $this->assertFalse(Storage::disk('private')->exists($filePath));
        $this->assertNotNull($session->fresh()->purged_at);
        $this->assertSame('', $session->chunks()->first()->raw_text);
    }
}
