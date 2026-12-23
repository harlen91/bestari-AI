<?php

namespace App\Notifications;

use App\Models\PaymentTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentSettledNotification extends Notification
{
    use Queueable;

    public function __construct(
        public PaymentTransaction $transaction
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = $this->transaction->subscriptionPlan;
        $baseCredits = (int) ($plan?->credits_included ?? 0);
        $bonusCredits = (int) $this->transaction->bonus_credits;
        $totalCredits = $baseCredits + $bonusCredits;

        $details = [
            'Order ID' => $this->transaction->order_id,
            'Paket' => (string) ($plan?->name ?? 'Paket Kuota Bestari.ai'),
            'Total Dibayar' => $this->transaction->formattedAmount(),
            'Tambahan Kredit' => $bonusCredits > 0
                ? "{$totalCredits} kredit ({$baseCredits} paket + {$bonusCredits} bonus promo)"
                : "{$totalCredits} kredit telaah",
        ];

        if (filled($this->transaction->invoice_number)) {
            $details = ['Nomor Kwitansi' => (string) $this->transaction->invoice_number] + $details;
        }

        return (new MailMessage)
            ->subject("Pembayaran Diterima: {$this->transaction->order_id}")
            ->view(['emails.bestari-notification', 'emails.bestari-notification-text'], [
                'badge' => 'PEMBAYARAN LUNAS',
                'accentTone' => 'gold',
                'preheader' => "Pembayaran {$this->transaction->order_id} sebesar {$this->transaction->formattedAmount()} telah terverifikasi.",
                'heading' => 'Pembayaran Anda Telah Diterima',
                'subtitle' => 'Kuota telaah naskah sudah otomatis ditambahkan ke saldo akun Anda.',
                'greeting' => "Halo {$notifiable->name},",
                'introLines' => [
                    "Terima kasih. Pembayaran Anda untuk paket {$plan?->name} telah berhasil diverifikasi oleh sistem.",
                ],
                'details' => $details,
                'actionText' => 'Buka Dashboard',
                'actionUrl' => route('dashboard'),
                'outroLines' => [
                    'Anda dapat mengunduh kwitansi resmi PDF untuk keperluan LPPM atau institusi melalui halaman Billing & Kuota.',
                ],
            ]);
    }
}
