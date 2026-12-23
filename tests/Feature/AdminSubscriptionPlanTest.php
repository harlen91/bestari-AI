<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManageSubscriptionPlans;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSubscriptionPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_plan_price_update_reflects_immediately_in_subscriber_billing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ManageSubscriptionPlans::class)
            ->call('openEditModal', $plan->id)
            ->set('price_idr', 99000)
            ->set('credits_included', 18)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(99000, $plan->fresh()->price_idr);

        $this->actingAs($subscriber)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('Rp99.000')
            ->assertSee('18 kuota telaah naskah');
    }

    public function test_admin_can_create_new_dynamic_plan_and_deactivate_existing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ManageSubscriptionPlans::class)
            ->call('openCreateModal')
            ->set('name', 'Paket Kampus Tahunan')
            ->set('slug', 'kampus-tahunan')
            ->set('billing_type', 'recurring_days')
            ->set('price_idr', 1500000)
            ->set('credits_included', 300)
            ->set('duration_days', 365)
            ->set('features_list', ['300 kuota telaah per tahun', 'Dukungan rubrik LPPM'])
            ->call('save')
            ->assertHasNoErrors();

        $starter = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ManageSubscriptionPlans::class)
            ->call('toggleActive', $starter->id);

        $this->actingAs($subscriber)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('Paket Kampus Tahunan')
            ->assertSee('Rp1.500.000')
            ->assertDontSee('Paket Uji Coba / Eceran');
    }
}
