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
            ->greeting("Halo {$notifiable->name},")
            ->line("Sisa kuota telaah naskah pada akun Anda saat ini adalah {$this->remainingCredits} kredit.")
            ->line('Lakukan pengisian kuota agar proses audit naskah berikutnya tidak tertunda.')
            ->action('Isi Ulang Kuota', route('billing'))
            ->line('Terima kasih telah menggunakan Bestari.ai.');
    }
}
