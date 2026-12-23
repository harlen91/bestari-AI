<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\ReviewSession;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\LowCreditsNotification;
use App\Notifications\PaymentSettledNotification;
use App\Notifications\ReviewCompletedNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandedEmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_verify_email_and_reset_password_render_branded_indonesian_flip7_template(): void
    {
        $user = User::factory()->create([
            'name' => 'Dr. Siti Rahma',
            'email' => 'siti@kampus.ac.id',
        ]);

        $verifyMail = (new VerifyEmail)->toMail($user);
        $this->assertSame('Verifikasi Alamat Email Akun Bestari.ai Anda', $verifyMail->subject);
        $verifyHtml = (string) $verifyMail->render();
        $this->assertStringContainsString('BESTARI', $verifyHtml);
        $this->assertStringContainsString('VERIFIKASI EMAIL', $verifyHtml);
        $this->assertStringContainsString('#177873', $verifyHtml);
        $this->assertStringContainsString('#FFD23F', $verifyHtml);
        $this->assertStringContainsString('2 Kredit Telaah Gratis', $verifyHtml);
        $this->assertStringContainsString('Verifikasi Alamat Email', $verifyHtml);
        $this->assertStringContainsString('siti@kampus.ac.id', $verifyHtml);

        $resetMail = (new ResetPassword('sample-token-123'))->toMail($user);
        $this->assertSame('Atur Ulang Kata Sandi Akun Bestari.ai', $resetMail->subject);
        $resetHtml = (string) $resetMail->render();
        $this->assertStringContainsString('PEMULIHAN AKUN', $resetHtml);
        $this->assertStringContainsString('sample-token-123', $resetHtml);
        $this->assertStringContainsString('Atur Ulang Kata Sandi', $resetHtml);
    }

    public function test_app_notifications_render_branded_html_with_details(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        $session = ReviewSession::create([
            'user_id' => $user->id,
            'manuscript_code' => 'MAIL-2026-01',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Information Systems',
            'output_language' => 'id',
            'round_number' => 2,
            'status' => 'completed',
            'progress_percentage' => 100,
            'final_recommendation' => 'minor',
        ]);

        $reviewHtml = (string) (new ReviewCompletedNotification($session))->toMail($user)->render();
        $this->assertStringContainsString('AUDIT SELESAI', $reviewHtml);
        $this->assertStringContainsString('MAIL-2026-01', $reviewHtml);
        $this->assertStringContainsString('Putaran 2', $reviewHtml);
        $this->assertStringContainsString('Minor Revision', $reviewHtml);

        $tx = PaymentTransaction::create([
            'order_id' => 'BST-MAIL-99',
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'gross_amount' => $plan->price_idr,
            'original_amount' => $plan->price_idr,
            'bonus_credits' => 2,
            'status' => 'paid',
            'paid_at' => now(),
            'invoice_number' => 'INV/BST/202612/0009',
        ]);

        $paymentHtml = (string) (new PaymentSettledNotification($tx->load('subscriptionPlan')))->toMail($user)->render();
        $this->assertStringContainsString('PEMBAYARAN LUNAS', $paymentHtml);
        $this->assertStringContainsString('INV/BST/202612/0009', $paymentHtml);
        $this->assertStringContainsString('bonus promo', $paymentHtml);

        $lowCreditHtml = (string) (new LowCreditsNotification(1))->toMail($user)->render();
        $this->assertStringContainsString('NOTIFIKASI KUOTA', $lowCreditHtml);
        $this->assertStringContainsString('1 kredit', $lowCreditHtml);
        $this->assertStringContainsString('#EF6C4A', $lowCreditHtml);
    }
}
