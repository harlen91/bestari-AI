<?php

namespace App\Services;

use App\Models\PromoCode;
use App\Models\SubscriptionOfferCampaign;
use App\Models\SubscriptionOfferDelivery;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionOfferNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class SubscriptionOfferCampaignService
{
    public function resolveRecipientsQuery(string $segment, ?int $targetUserId = null): Builder
    {
        $query = User::query()
            ->where('role', 'subscriber')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('allow_marketing_emails', true);

        return match ($segment) {
            'free_trial' => $query->whereNull('subscription_plan_id'),
            'low_credits' => $query->where('review_credits', '<=', 1),
            'expiring_soon' => $query->whereNotNull('subscription_expires_at')
                ->where('subscription_expires_at', '<=', now()->addDays(7)),
            'specific_user' => $targetUserId
                ? $query->whereKey($targetUserId)
                : $query->whereRaw('1 = 0'),
            default => $query,
        };
    }

    public function buildOfferPayload(
        string $subject,
        string $headline,
        string $introMessage,
        ?SubscriptionPlan $selectedPlan,
        ?PromoCode $promo,
        bool $isTest = false
    ): array {
        $plansQuery = $selectedPlan
            ? collect([$selectedPlan])
            : SubscriptionPlan::query()->active()->ordered()->get();

        $formattedPlans = $plansQuery->map(function (SubscriptionPlan $plan) use ($promo): array {
            $original = (int) $plan->price_idr;
            $final = $original;
            $bonus = 0;

            if ($promo) {
                if ($promo->type === 'percent_discount') {
                    $discount = (int) round($original * min(100, $promo->value) / 100);
                    $final = max(0, $original - $discount);
                } elseif ($promo->type === 'fixed_discount') {
                    $final = max(0, $original - min($original, $promo->value));
                } elseif ($promo->type === 'bonus_credits') {
                    $bonus = max(0, (int) $promo->value);
                }

                if ($final > 0 && $final < 1000 && $original >= 1000) {
                    $final = 1000;
                }
            }

            $creditsLabel = $bonus > 0
                ? "{$plan->credits_included} + {$bonus} bonus kredit"
                : "{$plan->credits_included} kredit telaah";

            return [
                'name' => $plan->name,
                'credits_label' => $creditsLabel,
                'duration_label' => $plan->durationLabel(),
                'original_price' => 'Rp'.number_format($original, 0, ',', '.'),
                'final_price' => 'Rp'.number_format($final, 0, ',', '.'),
                'has_discount' => $final < $original,
                'is_featured' => (bool) $plan->is_featured,
                'features' => array_slice(is_array($plan->features_list) ? $plan->features_list : [], 0, 4),
            ];
        })->values()->all();

        $promoData = null;
        if ($promo) {
            $promoData = [
                'code' => $promo->code,
                'type_label' => $promo->typeLabel(),
                'value_label' => $promo->formattedValue(),
                'expires_label' => $promo->expires_at?->format('d M Y'),
            ];
        }

        $ctaUrl = $promo
            ? route('billing', ['promo' => $promo->code])
            : route('billing');

        return [
            'subject' => trim($subject),
            'headline' => trim($headline),
            'intro_message' => trim($introMessage),
            'plans' => $formattedPlans,
            'promo' => $promoData,
            'cta_url' => $ctaUrl,
            'is_test' => $isTest,
        ];
    }

    public function sendTestToAdmin(User $admin, array $draftData): void
    {
        $plan = ! empty($draftData['subscription_plan_id'])
            ? SubscriptionPlan::find((int) $draftData['subscription_plan_id'])
            : null;
        $promo = ! empty($draftData['promo_code_id'])
            ? PromoCode::find((int) $draftData['promo_code_id'])
            : null;

        $payload = $this->buildOfferPayload(
            (string) $draftData['subject'],
            (string) $draftData['headline'],
            (string) $draftData['intro_message'],
            $plan,
            $promo,
            true
        );

        $admin->notify(new SubscriptionOfferNotification($payload));
    }

    public function createCampaignAndDeliveries(User $admin, array $data): SubscriptionOfferCampaign
    {
        return DB::transaction(function () use ($admin, $data): SubscriptionOfferCampaign {
            $segment = (string) $data['audience_segment'];
            $targetUserId = ! empty($data['target_user_id']) ? (int) $data['target_user_id'] : null;

            $recipients = $this->resolveRecipientsQuery($segment, $targetUserId)
                ->select(['id', 'email'])
                ->get();

            if ($recipients->isEmpty()) {
                throw new InvalidArgumentException('Tidak ada penerima aktif yang memenuhi kriteria segmen ini (pastikan akun aktif, sudah verifikasi email, dan belum unsubscribe).');
            }

            $campaign = SubscriptionOfferCampaign::create([
                'created_by_admin_id' => $admin->id,
                'subscription_plan_id' => ! empty($data['subscription_plan_id']) ? (int) $data['subscription_plan_id'] : null,
                'promo_code_id' => ! empty($data['promo_code_id']) ? (int) $data['promo_code_id'] : null,
                'target_user_id' => $segment === 'specific_user' ? $targetUserId : null,
                'subject' => trim((string) $data['subject']),
                'headline' => trim((string) $data['headline']),
                'intro_message' => trim((string) $data['intro_message']),
                'audience_segment' => $segment,
                'status' => 'sending',
                'total_recipients' => $recipients->count(),
                'sent_count' => 0,
                'failed_count' => 0,
                'started_at' => now(),
            ]);

            $now = now();
            $rows = $recipients->map(fn (User $u): array => [
                'campaign_id' => $campaign->id,
                'user_id' => $u->id,
                'email' => $u->email,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            SubscriptionOfferDelivery::insert($rows);

            return $campaign;
        });
    }

    public function processNextBatch(SubscriptionOfferCampaign $campaign, int $batchSize = 5): SubscriptionOfferCampaign
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(90);
        }

        $lock = Cache::lock("bestari:offer-campaign:{$campaign->id}", 90);

        $lock->get(function () use ($campaign, $batchSize): void {
            $fresh = SubscriptionOfferCampaign::with(['subscriptionPlan', 'promoCode'])->find($campaign->id);
            if (! $fresh || $fresh->status !== 'sending') {
                return;
            }

            $deliveries = SubscriptionOfferDelivery::query()
                ->with('user')
                ->where('campaign_id', $fresh->id)
                ->where('status', 'pending')
                ->orderBy('id')
                ->take(max(1, $batchSize))
                ->get();

            if ($deliveries->isEmpty()) {
                $this->finalizeCampaignCounts($fresh);

                return;
            }

            $offerPayload = $this->buildOfferPayload(
                $fresh->subject,
                $fresh->headline,
                $fresh->intro_message,
                $fresh->subscriptionPlan,
                $fresh->promoCode,
                false
            );

            foreach ($deliveries as $delivery) {
                $user = $delivery->user;
                if (! $user) {
                    $delivery->update([
                        'status' => 'failed',
                        'error_message' => 'Akun pengguna sudah dihapus.',
                    ]);

                    continue;
                }

                try {
                    $user->notify(new SubscriptionOfferNotification($offerPayload));
                    $delivery->update([
                        'status' => 'sent',
                        'error_message' => null,
                        'sent_at' => now(),
                    ]);
                } catch (Throwable $e) {
                    $delivery->update([
                        'status' => 'failed',
                        'error_message' => Str::limit($e->getMessage(), 500),
                    ]);
                }
            }

            $this->finalizeCampaignCounts($fresh);
        });

        return $campaign->fresh();
    }

    public function retryFailedDeliveries(SubscriptionOfferCampaign $campaign): SubscriptionOfferCampaign
    {
        SubscriptionOfferDelivery::query()
            ->where('campaign_id', $campaign->id)
            ->where('status', 'failed')
            ->update([
                'status' => 'pending',
                'error_message' => null,
            ]);

        $pendingCount = SubscriptionOfferDelivery::where('campaign_id', $campaign->id)->where('status', 'pending')->count();
        if ($pendingCount > 0) {
            $campaign->update([
                'status' => 'sending',
                'failed_count' => 0,
                'completed_at' => null,
            ]);
        }

        return $campaign->fresh();
    }

    protected function finalizeCampaignCounts(SubscriptionOfferCampaign $campaign): void
    {
        $sent = SubscriptionOfferDelivery::where('campaign_id', $campaign->id)->where('status', 'sent')->count();
        $failed = SubscriptionOfferDelivery::where('campaign_id', $campaign->id)->where('status', 'failed')->count();
        $pending = SubscriptionOfferDelivery::where('campaign_id', $campaign->id)->where('status', 'pending')->count();

        $updates = [
            'sent_count' => $sent,
            'failed_count' => $failed,
        ];

        if ($pending === 0) {
            $updates['status'] = ($sent === 0 && $failed > 0) ? 'failed' : 'completed';
            $updates['completed_at'] = now();
        }

        $campaign->update($updates);
    }
}
