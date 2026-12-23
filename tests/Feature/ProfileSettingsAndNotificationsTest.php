<?php

namespace Tests\Feature;

use App\Actions\StartReviewSessionAction;
use App\Livewire\Subscriber\ProfileSettings;
use App\Models\PaymentTransaction;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\LowCreditsNotification;
use App\Notifications\PaymentSettledNotification;
use App\Notifications\ReviewCompletedNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class ProfileSettingsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscriber_can_update_profile_preferences_and_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();

        $this->actingAs($user)
            ->get(route('profile.settings'))
            ->assertOk()
            ->assertSee('Profil & Preferensi Reviewer');

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('name', 'Dr. Sari Wijaya, M.Kom.')
            ->set('institution', 'Institut Teknologi Bandung')
            ->set('preferred_language', 'en')
            ->set('default_retention_hours', 24)
            ->set('notify_on_review_completed', false)
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSee('Profil dan preferensi telaah berhasil disimpan.');

        $user->refresh();
        $this->assertSame('Dr. Sari Wijaya, M.Kom.', $user->name);
        $this->assertSame('Institut Teknologi Bandung', $user->institution);
        $this->assertSame('en', $user->preferred_language);
        $this->assertSame(24, $user->default_retention_hours);
        $this->assertFalse($user->notify_on_review_completed);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('current_password', 'password')
            ->set('password', 'NewSecret123!')
            ->set('password_confirmation', 'NewSecret123!')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSee('Kata sandi akun berhasil diperbarui.');

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));
    }

    public function test_notifications_fire_for_payment_settlement_low_credits_and_review_completion(): void
    {
        Notification::fake();
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        config([
            'bestari.pipeline_mode' => 'queue',
            'services.midtrans.server_key' => 'SB-Mid-server-notify-test',
            'services.sumopod.base_url' => 'https://ai.sumopod.com',
            'services.sumopod.api_key' => 'test-notify-key',
        ]);

        $user = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $user->update(['review_credits' => 2, 'notify_on_review_completed' => true]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'findings' => [],
                    'recommended_decision' => 'minor',
                    'rubric_scores' => [],
                    'comments_to_author' => 'Ringkasan laporan.',
                    'confidential_to_editor' => 'Memo editor.',
                ])]]],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150],
            ], 200),
        ]);

        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Abstract');
        $section->addText('Long enough sample manuscript content for notification test. '.str_repeat('Academic research evaluation methods and findings are presented carefully. ', 8));
        $tmpPath = sys_get_temp_dir().'/bestari_notify_'.uniqid().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);
        $file = new UploadedFile($tmpPath, 'notify.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        app(StartReviewSessionAction::class)->execute($user, $file, [
            'manuscript_code' => 'NTF-001',
            'target_tier' => 'sinta_1_2',
            'discipline' => 'Computer Science',
            'output_language' => 'id',
            'retention_hours' => 168,
        ]);

        Notification::assertSentTo($user, LowCreditsNotification::class);
        Notification::assertSentTo($user, ReviewCompletedNotification::class);

        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();
        $tx = PaymentTransaction::create([
            'order_id' => 'BST-NTF-001',
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'gross_amount' => $plan->price_idr,
            'status' => 'pending',
        ]);

        $grossAmount = number_format($plan->price_idr, 2, '.', '');
        $signature = hash('sha512', $tx->order_id.'200'.$grossAmount.'SB-Mid-server-notify-test');

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ])->assertOk();

        Notification::assertSentTo($user, PaymentSettledNotification::class);
        $this->assertNull($user->fresh()->low_credit_notified_at);
    }
}
