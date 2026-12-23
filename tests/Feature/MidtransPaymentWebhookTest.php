<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_snap_transaction_and_idempotent_webhook_settlement(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['services.midtrans.server_key' => 'SB-Mid-server-testkey']);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc-123',
            ], 201),
        ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();
        $initialCredits = $user->review_credits;

        $tx = app(MidtransService::class)->createSnapTransaction($user, $plan);

        $this->assertStringStartsWith('BST-', $tx->order_id);
        $this->assertSame('pending', $tx->status);
        $this->assertSame('snap-token-abc-123', $tx->snap_token);

        $grossAmount = number_format($plan->price_idr, 2, '.', '');
        $signature = hash('sha512', $tx->order_id.'200'.$grossAmount.'SB-Mid-server-testkey');

        $payload = [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ];

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $user->refresh();
        $tx->refresh();

        $this->assertSame('paid', $tx->status);
        $this->assertSame('qris', $tx->payment_type);
        $this->assertNotNull($tx->paid_at);
        $this->assertSame($initialCredits + $plan->credits_included, $user->review_credits);
        $this->assertSame($plan->id, $user->subscription_plan_id);
        $this->assertNotNull($user->subscription_expires_at);
        $this->assertTrue($user->subscription_expires_at->isFuture());

        // Duplicate webhook must be strictly idempotent
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        $this->assertSame($initialCredits + $plan->credits_included, $user->fresh()->review_credits);
    }

    public function test_webhook_rejects_invalid_signature_with_403(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['services.midtrans.server_key' => 'SB-Mid-server-testkey']);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        $tx = PaymentTransaction::create([
            'order_id' => 'BST-999999-ABCDE',
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'gross_amount' => $plan->price_idr,
            'status' => 'pending',
        ]);

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => '29000.00',
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $this->assertSame('pending', $tx->fresh()->status);
    }

    public function test_webhook_maps_expire_cancel_and_deny_statuses(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['services.midtrans.server_key' => 'SB-Mid-server-testkey']);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'starter-pack')->firstOrFail();

        $cases = [
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny' => 'failed',
        ];

        foreach ($cases as $midtransStatus => $expectedStatus) {
            $orderId = 'BST-1000-'.strtoupper(substr($midtransStatus, 0, 5));
            $tx = PaymentTransaction::create([
                'order_id' => $orderId,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'gross_amount' => $plan->price_idr,
                'status' => 'pending',
            ]);

            $signature = hash('sha512', $orderId.'202'.'29000.00'.'SB-Mid-server-testkey');

            $this->postJson('/webhooks/midtrans', [
                'order_id' => $orderId,
                'status_code' => '202',
                'gross_amount' => '29000.00',
                'signature_key' => $signature,
                'transaction_status' => $midtransStatus,
            ])->assertOk();

            $this->assertSame($expectedStatus, $tx->fresh()->status);
        }
    }
}
