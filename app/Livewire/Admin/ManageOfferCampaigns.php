<?php

namespace App\Livewire\Admin;

use App\Models\PromoCode;
use App\Models\SubscriptionOfferCampaign;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionOfferCampaignService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.admin')]
#[Title('Penawaran Email | Bestari.ai')]
class ManageOfferCampaigns extends Component
{
    use WithPagination;

    public string $audience_segment = 'all_verified';

    public ?int $target_user_id = null;

    public ?int $subscription_plan_id = null;

    public ?int $promo_code_id = null;

    public string $subject = 'Tingkatkan Kecepatan Telaah Naskah Anda bersama Bestari.ai';

    public string $headline = 'Waktunya Naik Kelas ke Paket Mitra Bestari';

    public string $intro_message = "Proses telaah naskah SINTA maupun Scopus kini jauh lebih cepat dan terstruktur dengan audit forensik berbasis kutipan langsung.\nPilih paket kuota yang sesuai dengan kebutuhan jurnal Anda dan nikmati ekspor DOCX/PDF siap unggah ke OJS.";

    public ?int $activeCampaignId = null;

    public ?int $inspectingCampaignId = null;

    public string $feedbackMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $userId = (int) request()->query('user', 0);
        if ($userId > 0 && User::whereKey($userId)->where('role', 'subscriber')->exists()) {
            $this->audience_segment = 'specific_user';
            $this->target_user_id = $userId;
        }

        $sending = SubscriptionOfferCampaign::where('status', 'sending')->latest()->first();
        if ($sending) {
            $this->activeCampaignId = $sending->id;
        }
    }

    public function applyPreset(string $preset): void
    {
        if ($preset === 'trial_upgrade') {
            $this->audience_segment = 'free_trial';
            $this->subject = 'Siap Telaah Naskah Berikutnya? Hemat dengan Paket Bestari.ai';
            $this->headline = 'Lanjutkan Telaah Tanpa Batas Kuota Uji Coba';
            $this->intro_message = "Terima kasih telah mencoba Bestari.ai sebagai asisten mitra bestari Anda.\nAktifkan paket kuota sekarang agar Anda dapat melakukan audit forensik klaim-bukti, metodologi, dan sitasi 2022-2026 lengkap dengan rekap BKD/LKD.";
        } elseif ($preset === 'low_credit_topup') {
            $this->audience_segment = 'low_credits';
            $this->subject = 'Saldo Kredit Bestari.ai Menipis - Isi Ulang Sekarang';
            $this->headline = 'Jangan Tunda Tenggat Reviu Jurnal Anda';
            $this->intro_message = "Sisa kredit telaah pada akun Anda hampir habis.\nIsi ulang kuota sekarang dengan pembayaran instan QRIS/Virtual Account dan dapatkan kwitansi PDF resmi untuk keperluan LPPM.";
        } elseif ($preset === 'ojs_promo') {
            $this->audience_segment = 'all_verified';
            $this->subject = 'Penawaran Khusus Mitra Bestari & Pengelola Jurnal OJS';
            $this->headline = 'Promo Spesial Paket Berlangganan Bestari.ai';
            $this->intro_message = "Khusus bagi dosen, mitra bestari, dan tim editor jurnal OJS, kami menghadirkan penawaran spesial paket berlangganan Bestari.ai.\nGunakan tautan di bawah agar kode promo (bila tersedia) langsung terpasang saat checkout.";
        }
    }

    public function sendTestEmail(SubscriptionOfferCampaignService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $validated = $this->validateComposer();

        try {
            $service->sendTestToAdmin(auth()->user(), $validated);
            $this->feedbackMessage = 'Email uji coba berhasil dikirim ke '.auth()->user()->email.'.';
        } catch (Throwable $e) {
            $this->errorMessage = 'Gagal mengirim email uji coba: '.$e->getMessage();
        }
    }

    public function launchCampaign(SubscriptionOfferCampaignService $service): void
    {
        $this->errorMessage = '';
        $this->feedbackMessage = '';

        $validated = $this->validateComposer();

        try {
            $campaign = $service->createCampaignAndDeliveries(auth()->user(), $validated);
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->activeCampaignId = $campaign->id;
        $this->feedbackMessage = "Kampanye dibuat untuk {$campaign->total_recipients} penerima. Pengiriman bertahap sedang berjalan...";
        $this->dispatch('bestari-next-offer-batch');
    }

    public function processBatch(SubscriptionOfferCampaignService $service): void
    {
        if (! $this->activeCampaignId) {
            return;
        }

        $campaign = SubscriptionOfferCampaign::find($this->activeCampaignId);
        if (! $campaign || $campaign->status !== 'sending') {
            $this->activeCampaignId = null;

            return;
        }

        $updated = $service->processNextBatch($campaign, 5);

        if ($updated->status === 'sending') {
            $this->dispatch('bestari-next-offer-batch');

            return;
        }

        $this->activeCampaignId = null;
        $this->feedbackMessage = "Kampanye \"{$updated->subject}\" selesai: {$updated->sent_count} terkirim, {$updated->failed_count} gagal.";
    }

    public function resumeCampaign(int $campaignId): void
    {
        $campaign = SubscriptionOfferCampaign::findOrFail($campaignId);
        if ($campaign->status === 'sending') {
            $this->activeCampaignId = $campaign->id;
            $this->dispatch('bestari-next-offer-batch');
        }
    }

    public function retryFailed(int $campaignId, SubscriptionOfferCampaignService $service): void
    {
        $campaign = SubscriptionOfferCampaign::findOrFail($campaignId);
        $updated = $service->retryFailedDeliveries($campaign);

        if ($updated->status === 'sending') {
            $this->activeCampaignId = $updated->id;
            $this->feedbackMessage = 'Mengirim ulang penerima yang sempat gagal...';
            $this->dispatch('bestari-next-offer-batch');
        }
    }

    public function inspectCampaign(int $campaignId): void
    {
        $this->inspectingCampaignId = $campaignId;
    }

    public function closeDetailModal(): void
    {
        $this->inspectingCampaignId = null;
    }

    protected function validateComposer(): array
    {
        return $this->validate([
            'audience_segment' => ['required', 'in:all_verified,free_trial,low_credits,expiring_soon,specific_user'],
            'target_user_id' => ['nullable', 'integer', 'required_if:audience_segment,specific_user'],
            'subscription_plan_id' => ['nullable', 'integer'],
            'promo_code_id' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'min:5', 'max:180'],
            'headline' => ['required', 'string', 'min:5', 'max:180'],
            'intro_message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'target_user_id.required_if' => 'Pilih satu pengguna tujuan untuk segmen Pengguna Spesifik.',
            'subject.required' => 'Subjek email wajib diisi.',
            'headline.required' => 'Judul banner email wajib diisi.',
            'intro_message.required' => 'Pesan pembuka penawaran wajib diisi.',
        ]);
    }

    public function render(SubscriptionOfferCampaignService $service)
    {
        $plans = SubscriptionPlan::query()->active()->ordered()->get();
        $promos = PromoCode::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('code')
            ->get()
            ->filter(fn (PromoCode $p): bool => ! $p->isExhausted())
            ->values();

        $subscribers = User::query()
            ->where('role', 'subscriber')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'allow_marketing_emails']);

        $recipientCount = $service
            ->resolveRecipientsQuery($this->audience_segment, $this->target_user_id)
            ->count();

        $selectedPlan = $this->subscription_plan_id ? $plans->firstWhere('id', $this->subscription_plan_id) : null;
        $selectedPromo = $this->promo_code_id ? $promos->firstWhere('id', $this->promo_code_id) : null;

        $previewPayload = $service->buildOfferPayload(
            $this->subject,
            $this->headline,
            $this->intro_message,
            $selectedPlan,
            $selectedPromo,
            false
        );

        $activeCampaign = $this->activeCampaignId ? SubscriptionOfferCampaign::find($this->activeCampaignId) : null;
        $inspectingCampaign = $this->inspectingCampaignId
            ? SubscriptionOfferCampaign::with(['deliveries' => fn ($q) => $q->latest()->take(100), 'subscriptionPlan', 'promoCode'])->find($this->inspectingCampaignId)
            : null;

        return view('livewire.admin.manage-offer-campaigns', [
            'plans' => $plans,
            'promos' => $promos,
            'subscribers' => $subscribers,
            'recipientCount' => $recipientCount,
            'previewPayload' => $previewPayload,
            'activeCampaign' => $activeCampaign,
            'inspectingCampaign' => $inspectingCampaign,
            'campaigns' => SubscriptionOfferCampaign::query()
                ->with(['subscriptionPlan', 'promoCode', 'targetUser'])
                ->latest()
                ->paginate(10),
        ]);
    }
}
