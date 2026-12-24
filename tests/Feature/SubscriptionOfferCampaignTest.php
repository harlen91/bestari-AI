<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManageOfferCampaigns;
use App\Livewire\Subscriber\BillingPlans;
use App\Models\PromoCode;
use App\Models\SubscriptionOfferCampaign;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionOfferNotification;
use App\Services\SubscriptionOfferCampaignService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionOfferCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipient_segmentation_excludes_ineligible_users(): void
    {
        $this->seed(DatabaseSeeder::class);
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();

        $trialUser = User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'allow_marketing_emails' => true,
            'subscription_plan_id' => null,
            'review_credits' => 2,
        ]);

        $lowCreditExpiringUser = User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'allow_marketing_emails' => true,
            'subscription_plan_id' => $plan->id,
            'subscription_expires_at' => now()->addDays(3),
            'review_credits' => 1,
        ]);

        // Ineligible users
        User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => null,
            'allow_marketing_emails' => true,
        ]);
        User::factory()->create([
            'role' => 'subscriber',
            'is_active' => false,
            'email_verified_at' => now(),
            'allow_marketing_emails' => true,
        ]);
        User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'allow_marketing_emails' => false,
        ]);

        $service = app(SubscriptionOfferCampaignService::class);

        $allIds = $service->resolveRecipientsQuery('all_verified')->pluck('id')->all();
        $this->assertContains($trialUser->id, $allIds);
        $this->assertContains($lowCreditExpiringUser->id, $allIds);
        // Only seeded reviewer + trialUser + lowCreditExpiringUser = 3
        $this->assertCount(3, $allIds);

        $this->assertSame([$trialUser->id], $service->resolveRecipientsQuery('free_trial')->whereIn('id', [$trialUser->id, $lowCreditExpiringUser->id])->pluck('id')->all());
        $this->assertSame([$lowCreditExpiringUser->id], $service->resolveRecipientsQuery('low_credits')->pluck('id')->all());
        $this->assertSame([$lowCreditExpiringUser->id], $service->resolveRecipientsQuery('expiring_soon')->pluck('id')->all());
        $this->assertSame([$trialUser->id], $service->resolveRecipientsQuery('specific_user', $trialUser->id)->pluck('id')->all());
    }

    public function test_chunked_campaign_sends_once_per_recipient_with_promo_and_unsubscribe_link(): void
    {
        Notification::fake();
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'bestari-pro')->firstOrFail();
        $promo = PromoCode::create([
            'code' => 'HEMAT20',
            'type' => 'percent_discount',
            'value' => 20,
            'is_active' => true,
        ]);

        User::factory()->count(6)->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
            'allow_marketing_emails' => true,
        ]);

        $service = app(SubscriptionOfferCampaignService::class);

        // Test email sends only to admin without creating campaign rows
        $service->sendTestToAdmin($admin, [
            'subscription_plan_id' => $plan->id,
            'promo_code_id' => $promo->id,
            'subject' => 'Promo Khusus Bestari.ai',
            'headline' => 'Hemat 20% Paket Pro',
            'intro_message' => 'Manfaatkan diskon khusus untuk meningkatkan kecepatan telaah Anda.',
        ]);

        Notification::assertSentTo($admin, SubscriptionOfferNotification::class);
        $this->assertSame(0, SubscriptionOfferCampaign::count());

        Notification::fake();

        $campaign = $service->createCampaignAndDeliveries($admin, [
            'audience_segment' => 'all_verified',
            'subscription_plan_id' => $plan->id,
            'promo_code_id' => $promo->id,
            'subject' => 'Promo Khusus Bestari.ai',
            'headline' => 'Hemat 20% Paket Pro',
            'intro_message' => 'Manfaatkan diskon khusus untuk meningkatkan kecepatan telaah Anda.',
        ]);

        // Total eligible = 6 new + 1 seeded reviewer = 7
        $this->assertSame(7, $campaign->total_recipients);
        $this->assertSame('sending', $campaign->status);

        // First chunk sends 5
        $afterBatch1 = $service->processNextBatch($campaign, 5);
        $this->assertSame(5, $afterBatch1->sent_count);
        $this->assertSame('sending', $afterBatch1->status);

        // Second chunk sends remaining 2 and marks completed
        $afterBatch2 = $service->processNextBatch($afterBatch1, 5);
        $this->assertSame(7, $afterBatch2->sent_count);
        $this->assertSame(0, $afterBatch2->failed_count);
        $this->assertSame('completed', $afterBatch2->status);
        $this->assertNotNull($afterBatch2->completed_at);

        // Extra call sends nothing more (anti-duplicate)
        $service->processNextBatch($afterBatch2, 5);
        Notification::assertSentTimes(SubscriptionOfferNotification::class, 7);

        $sampleRecipient = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        Notification::assertSentTo($sampleRecipient, SubscriptionOfferNotification::class, function (SubscriptionOfferNotification $notif) use ($sampleRecipient): bool {
            $html = (string) $notif->toMail($sampleRecipient)->render();

            return str_contains($html, 'HEMAT20')
                && str_contains($html, 'promo=HEMAT20')
                && str_contains($html, '/email/unsubscribe/')
                && str_contains($html, 'Rp63.200');
        });
    }

    public function test_unsubscribe_signed_url_and_billing_promo_auto_apply_and_admin_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $this->assertTrue($subscriber->allow_marketing_emails);

        // Invalid signature rejected
        $this->get('/email/unsubscribe/'.$subscriber->id)->assertForbidden();

        // Valid signed URL opts out
        $signedUrl = URL::signedRoute('email.unsubscribe', ['user' => $subscriber->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Berhasil Berhenti dari Email Penawaran');
        $this->assertFalse($subscriber->fresh()->allow_marketing_emails);

        // Subscriber blocked from /admin/offers
        $this->actingAs($subscriber)->get(route('admin.offers'))->assertForbidden();

        // Admin can open /admin/offers
        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.offers'))->assertOk();

        // /billing?promo=KODE auto-applies active promo
        PromoCode::create([
            'code' => 'EMAILPROMO',
            'type' => 'fixed_discount',
            'value' => 15000,
            'is_active' => true,
        ]);

        Livewire::actingAs($subscriber)
            ->withQueryParams(['promo' => 'EMAILPROMO'])
            ->test(BillingPlans::class)
            ->assertSet('appliedPromoCode', 'EMAILPROMO')
            ->assertSee('EMAILPROMO');

        // ManageOfferCampaigns supports ?user= shortcut
        Livewire::actingAs($admin)
            ->withQueryParams(['user' => $subscriber->id])
            ->test(ManageOfferCampaigns::class)
            ->assertSet('audience_segment', 'specific_user')
            ->assertSet('target_user_id', $subscriber->id);
    }
}
