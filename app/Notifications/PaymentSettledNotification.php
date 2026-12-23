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

        $mail = (new MailMessage)
            ->subject("Pembayaran Diterima: {$this->transaction->order_id}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Pembayaran Anda untuk paket {$plan?->name} sebesar {$this->transaction->formattedAmount()} telah diverifikasi.");

        if (filled($this->transaction->invoice_number)) {
            $mail->line("Nomor kwitansi resmi: {$this->transaction->invoice_number}.");
        }

        if ($bonusCredits > 0) {
            $mail->line("Saldo akun Anda bertambah {$totalCredits} kredit telaah naskah ({$baseCredits} paket + {$bonusCredits} bonus promo).");
        } else {
            $mail->line("Saldo akun Anda bertambah {$totalCredits} kredit telaah naskah.");
        }

        return $mail
            ->action('Buka Dashboard', route('dashboard'))
            ->line('Terima kasih telah menggunakan Bestari.ai.');
    }
}
