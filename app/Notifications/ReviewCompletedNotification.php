<?php

namespace App\Notifications;

use App\Models\ReviewSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ReviewSession $session
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Laporan Audit Selesai: {$this->session->manuscript_code}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Audit forensik untuk naskah {$this->session->manuscript_code} ({$this->session->tierLabel()}) telah selesai diproses.")
            ->line("Rekomendasi awal sistem: {$this->session->recommendationLabel()}.")
            ->action('Buka Workbench', route('reviews.show', $this->session))
            ->line('Silakan tinjau setiap temuan beserta kutipan langsungnya sebelum mengunduh laporan DOCX atau mengirim ke OJS.');
    }
}
