<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

class SubscriptionOfferNotification extends Notification
{
    use Queueable;

    public function __construct(
        public array $offerData
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $unsubscribeUrl = URL::signedRoute('email.unsubscribe', ['user' => $notifiable->id]);
        $subject = (string) ($this->offerData['subject'] ?? 'Penawaran Paket Berlangganan Bestari.ai');
        if (! empty($this->offerData['is_test'])) {
            $subject = '[UJI COBA] '.$subject;
        }

        return (new MailMessage)
            ->subject($subject)
            ->view(['emails.subscription-offer', 'emails.subscription-offer-text'], [
                'recipientName' => (string) ($notifiable->name ?? 'Mitra Bestari'),
                'headline' => (string) ($this->offerData['headline'] ?? 'Penawaran Paket Bestari.ai'),
                'preheader' => (string) ($this->offerData['headline'] ?? $subject),
                'introMessage' => (string) ($this->offerData['intro_message'] ?? ''),
                'plans' => $this->offerData['plans'] ?? [],
                'promo' => $this->offerData['promo'] ?? null,
                'ctaUrl' => (string) ($this->offerData['cta_url'] ?? route('billing')),
                'unsubscribeUrl' => $unsubscribeUrl,
                'isTest' => ! empty($this->offerData['is_test']),
            ])
            ->withSymfonyMessage(function (Email $message) use ($unsubscribeUrl): void {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', "<{$unsubscribeUrl}>");
            });
    }
}
