<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowCreditsNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $remainingCredits
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Saldo Kredit Telaah Bestari.ai Menipis')
            ->view(['emails.bestari-notification', 'emails.bestari-notification-text'], [
                'badge' => 'NOTIFIKASI KUOTA',
                'accentTone' => 'coral',
                'preheader' => "Sisa saldo telaah Anda saat ini {$this->remainingCredits} kredit.",
                'heading' => 'Saldo Kredit Telaah Menipis',
                'subtitle' => 'Isi ulang kuota agar proses audit naskah berikutnya tetap lancar.',
                'greeting' => "Halo {$notifiable->name},",
                'introLines' => [
                    "Kami menginformasikan bahwa kuota telaah naskah pada akun Bestari.ai Anda hampir habis.",
                ],
                'details' => [
                    'Sisa Kredit' => "{$this->remainingCredits} kredit",
                    'Status' => $this->remainingCredits === 0 ? 'Kuota habis' : 'Menipis',
                ],
                'actionText' => 'Isi Ulang Kuota',
                'actionUrl' => route('billing'),
                'outroLines' => [
                    'Anda tetap dapat mengakses dan mengunduh seluruh laporan reviu yang sudah selesai kapan saja.',
                ],
            ]);
    }
}
