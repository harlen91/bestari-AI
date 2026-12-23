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
            ->view(['emails.bestari-notification', 'emails.bestari-notification-text'], [
                'badge' => 'AUDIT SELESAI',
                'accentTone' => 'teal',
                'preheader' => "Audit forensik naskah {$this->session->manuscript_code} telah selesai diproses.",
                'heading' => 'Laporan Audit Forensik Siap Ditelaah',
                'subtitle' => "Naskah {$this->session->manuscript_code} telah selesai melewati seluruh tahap audit.",
                'greeting' => "Halo {$notifiable->name},",
                'introLines' => [
                    "Audit forensik untuk naskah {$this->session->manuscript_code} telah selesai. Setiap temuan dilengkapi kutipan langsung dari naskah agar Anda dapat memvalidasinya secara cepat.",
                ],
                'details' => [
                    'Kode Naskah' => $this->session->manuscript_code,
                    'Target Jurnal' => $this->session->tierLabel(),
                    'Putaran Reviu' => 'Putaran '.$this->session->round_number,
                    'Rekomendasi Awal' => $this->session->recommendationLabel(),
                ],
                'actionText' => 'Buka Workbench Forensik',
                'actionUrl' => route('reviews.show', $this->session),
                'outroLines' => [
                    'Silakan tinjau setiap temuan dan skor rubrik sebelum mengekspor ke DOCX/PDF atau mengirim ke OJS.',
                ],
            ]);
    }
}
