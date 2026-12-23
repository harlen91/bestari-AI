<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_admin_can_download_paid_invoice_pdf_others_cannot(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $owner = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $owner->update(['institution' => 'Universitas Contoh Indonesia']);
        $other = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        $promo = PromoCode::create([
            'code' => 'LPPM10',
            'type' => 'fixed_discount',
            'value' => 10000,
            'is_active' => true,
        ]);

        $paidTx = PaymentTransaction::create([
            'order_id' => 'BST-INV-001',
            'user_id' => $owner->id,
            'subscription_plan_id' => $plan->id,
            'promo_code_id' => $promo->id,
            'gross_amount' => $plan->price_idr - 10000,
            'original_amount' => $plan->price_idr,
            'discount_amount' => 10000,
            'bonus_credits' => 2,
            'status' => 'paid',
            'payment_type' => 'qris',
            'paid_at' => now(),
        ]);

        $pendingTx = PaymentTransaction::create([
            'order_id' => 'BST-INV-002',
            'user_id' => $owner->id,
            'subscription_plan_id' => $plan->id,
            'gross_amount' => $plan->price_idr,
            'status' => 'pending',
        ]);

        $ownerResponse = $this->actingAs($owner)->get(route('billing.invoice', $paidTx));
        $ownerResponse->assertOk();
        $this->assertSame('application/pdf', $ownerResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $ownerResponse->getContent());

        $paidTx->refresh();
        $this->assertNotNull($paidTx->invoice_number);
        $this->assertMatchesRegularExpression('/^INV\/BST\/\d{6}\/\d{4}$/', $paidTx->invoice_number);

        $adminResponse = $this->actingAs($admin)->get(route('billing.invoice', $paidTx));
        $adminResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $adminResponse->getContent());

        $this->actingAs($other)->get(route('billing.invoice', $paidTx))->assertForbidden();
        $this->actingAs($owner)->get(route('billing.invoice', $pendingTx))->assertNotFound();
    }
}
