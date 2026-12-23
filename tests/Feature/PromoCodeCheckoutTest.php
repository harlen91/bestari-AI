<?php

namespace Tests\Feature;

use App\Exceptions\MidtransException;
use App\Livewire\Admin\ManagePromoCodes;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PromoCodeCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_promo_codes_and_duplicate_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ManagePromoCodes::class)
            ->call('openCreate')
            ->set('code', 'ojs2026')
            ->set('description', 'Diskon Workshop OJS')
            ->set('type', 'percent_discount')
            ->set('value', 20)
            ->set('max_uses', 10)
            ->set('max_uses_per_user', 1)
            ->call('save')
            ->assertHasNoErrors();

        $promo = PromoCode::where('code', 'OJS2026')->firstOrFail();
        $this->assertSame('percent_discount', $promo->type);
        $this->assertSame(20, $promo->value);
        $this->assertTrue($promo->is_active);

        Livewire::actingAs($admin)
            ->test(ManagePromoCodes::class)
            ->call('openCreate')
            ->set('code', 'OJS2026')
            ->set('type', 'fixed_discount')
            ->set('value', 10000)
            ->call('save')
            ->assertHasErrors(['code']);

        Livewire::actingAs($admin)
            ->test(ManagePromoCodes::class)
            ->call('toggleActive', $promo->id);

        $this->assertFalse($promo->fresh()->is_active);
    }

    public function test_percent_discount_reduces_midtrans_amount_and_settles_with_invoice(): void
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        $promo = PromoCode::create([
            'code' => 'DISC20',
            'type' => 'percent_discount',
            'value' => 20,
            'max_uses' => 5,
            'max_uses_per_user' => 1,
            'is_active' => true,
        ]);

        $expectedGross = (int) round($plan->price_idr * 0.8);

        Http::fake([
            'https://app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-token-promo',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-promo',
            ], 200),
        ]);

        $tx = app(MidtransService::class)->createSnapTransaction($user, $plan, 'disc20');

        Http::assertSent(fn ($req) => $req['transaction_details']['gross_amount'] === $expectedGross);

        $this->assertSame($expectedGross, $tx->gross_amount);
        $this->assertSame($plan->price_idr, $tx->original_amount);
        $this->assertSame($plan->price_idr - $expectedGross, $tx->discount_amount);
        $this->assertSame(1, $promo->fresh()->used_count);
        $this->assertDatabaseHas('promo_redemptions', [
            'promo_code_id' => $promo->id,
            'payment_transaction_id' => $tx->id,
            'status' => 'reserved',
        ]);

        // Second checkout by same user is blocked while reserved
        try {
            app(MidtransService::class)->createSnapTransaction($user, $plan, 'DISC20');
            $this->fail('Expected MidtransException for duplicate user promo usage.');
        } catch (MidtransException $e) {
            $this->assertStringContainsString('batas penggunaan', $e->getMessage());
        }

        $grossString = number_format($tx->gross_amount, 2, '.', '');
        $sig = hash('sha512', $tx->order_id.'200'.$grossString.'test-server-key');

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $grossString,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertNotNull($tx->invoice_number);
        $this->assertStringStartsWith('INV/BST/', $tx->invoice_number);
        $this->assertDatabaseHas('promo_redemptions', [
            'payment_transaction_id' => $tx->id,
            'status' => 'redeemed',
        ]);
    }

    public function test_bonus_credits_promo_grants_extra_credits_on_settlement(): void
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $initialCredits = $user->review_credits;
        $plan = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        PromoCode::create([
            'code' => 'BONUS3',
            'type' => 'bonus_credits',
            'value' => 3,
            'max_uses_per_user' => 1,
            'is_active' => true,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-bonus'], 200),
        ]);

        $tx = app(MidtransService::class)->createSnapTransaction($user, $plan, 'BONUS3');
        $this->assertSame($plan->price_idr, $tx->gross_amount);
        $this->assertSame(3, $tx->bonus_credits);

        $grossString = number_format($tx->gross_amount, 2, '.', '');
        $sig = hash('sha512', $tx->order_id.'200'.$grossString.'test-server-key');

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $grossString,
            'transaction_status' => 'settlement',
            'payment_type' => 'gopay',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame($initialCredits + $plan->credits_included + 3, $user->fresh()->review_credits);
    }

    public function test_free_100_percent_voucher_settles_without_calling_midtrans(): void
    {
        $this->seed(DatabaseSeeder::class);
        Http::fake();

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $initialCredits = $user->review_credits;
        $plan = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        $promo = PromoCode::create([
            'code' => 'GRATIS100',
            'type' => 'percent_discount',
            'value' => 100,
            'max_uses' => 2,
            'max_uses_per_user' => 1,
            'is_active' => true,
        ]);

        $tx = app(MidtransService::class)->createSnapTransaction($user, $plan, 'GRATIS100');

        Http::assertNothingSent();
        $this->assertSame('paid', $tx->status);
        $this->assertSame('promo_voucher', $tx->payment_type);
        $this->assertSame(0, $tx->gross_amount);
        $this->assertNotNull($tx->invoice_number);
        $this->assertSame($initialCredits + $plan->credits_included, $user->fresh()->review_credits);
        $this->assertSame(1, $promo->fresh()->used_count);
    }

    public function test_expired_or_exhausted_promo_rejected_and_expire_webhook_releases_quota(): void
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        $user1 = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $user2 = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $plan = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        PromoCode::create([
            'code' => 'EXPIRED1',
            'type' => 'fixed_discount',
            'value' => 5000,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $this->expectExceptionMessage('kedaluwarsa');
        try {
            app(MidtransService::class)->createSnapTransaction($user1, $plan, 'EXPIRED1');
        } catch (MidtransException $e) {
            // Also verify quota release on expire webhook
            $singlePromo = PromoCode::create([
                'code' => 'SINGLE1',
                'type' => 'fixed_discount',
                'value' => 5000,
                'max_uses' => 1,
                'max_uses_per_user' => 1,
                'is_active' => true,
            ]);

            Http::fake([
                'https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-single'], 200),
            ]);

            $tx = app(MidtransService::class)->createSnapTransaction($user1, $plan, 'SINGLE1');
            $this->assertSame(1, $singlePromo->fresh()->used_count);

            try {
                app(MidtransService::class)->createSnapTransaction($user2, $plan, 'SINGLE1');
                $this->fail('Expected exhausted quota exception.');
            } catch (MidtransException $exhausted) {
                $this->assertStringContainsString('habis', $exhausted->getMessage());
            }

            $grossString = number_format($tx->gross_amount, 2, '.', '');
            $sig = hash('sha512', $tx->order_id.'202'.$grossString.'test-server-key');

            $this->postJson(route('webhooks.midtrans'), [
                'order_id' => $tx->order_id,
                'status_code' => '202',
                'gross_amount' => $grossString,
                'transaction_status' => 'expire',
                'signature_key' => $sig,
            ])->assertOk();

            $this->assertSame(0, $singlePromo->fresh()->used_count);
            $this->assertDatabaseHas('promo_redemptions', [
                'payment_transaction_id' => $tx->id,
                'status' => 'released',
            ]);

            // Now user2 can redeem SINGLE1
            $tx2 = app(MidtransService::class)->createSnapTransaction($user2, $plan, 'SINGLE1');
            $this->assertSame('pending', $tx2->status);
            $this->assertSame(1, $singlePromo->fresh()->used_count);

            throw $e;
        }
    }
}
