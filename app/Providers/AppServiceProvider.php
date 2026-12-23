<?php

namespace App\Providers;

use App\Models\JournalRubric;
use App\Models\ReviewSession;
use App\Policies\JournalRubricPolicy;
use App\Policies\ReviewSessionPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->configureSqliteConcurrency();

        Gate::policy(ReviewSession::class, ReviewSessionPolicy::class);
        Gate::policy(JournalRubric::class, JournalRubricPolicy::class);

        $this->configureBrandedAuthEmails();
    }

    protected function configureBrandedAuthEmails(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $name = trim((string) ($notifiable->name ?? ''));
            $greeting = $name !== '' ? "Halo {$name}," : 'Halo,';

            return (new MailMessage)
                ->subject('Verifikasi Alamat Email Akun Bestari.ai Anda')
                ->view(['emails.bestari-notification', 'emails.bestari-notification-text'], [
                    'badge' => 'VERIFIKASI EMAIL',
                    'accentTone' => 'gold',
                    'preheader' => 'Aktifkan akun Bestari.ai Anda dan mulai gunakan 2 kredit telaah gratis.',
                    'heading' => 'Verifikasi Alamat Email Anda',
                    'subtitle' => 'Satu langkah lagi untuk mengaktifkan ruang kerja telaah forensik Anda.',
                    'greeting' => $greeting,
                    'introLines' => [
                        'Terima kasih telah mendaftar sebagai mitra bestari di Bestari.ai. Klik tombol di bawah ini untuk memverifikasi alamat email Anda dan membuka akses penuh ke Workbench.',
                    ],
                    'details' => [
                        'Email Terdaftar' => (string) ($notifiable->email ?? '-'),
                        'Bonus Pendaftaran' => '2 Kredit Telaah Gratis',
                        'Masa Berlaku Tautan' => '60 menit sejak dikirim',
                    ],
                    'actionText' => 'Verifikasi Alamat Email',
                    'actionUrl' => $url,
                    'outroLines' => [
                        'Jika Anda tidak merasa membuat akun di Bestari.ai, Anda dapat mengabaikan email ini dengan aman.',
                    ],
                ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $name = trim((string) ($notifiable->name ?? ''));
            $greeting = $name !== '' ? "Halo {$name}," : 'Halo,';
            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
            $url = route('password.reset', [
                'token' => $token,
            ]);

            return (new MailMessage)
                ->subject('Atur Ulang Kata Sandi Akun Bestari.ai')
                ->view(['emails.bestari-notification', 'emails.bestari-notification-text'], [
                    'badge' => 'PEMULIHAN AKUN',
                    'accentTone' => 'teal',
                    'preheader' => 'Tautan resmi untuk mengatur ulang kata sandi akun Bestari.ai Anda.',
                    'heading' => 'Permintaan Atur Ulang Kata Sandi',
                    'subtitle' => 'Gunakan tautan aman di bawah untuk menetapkan kata sandi baru.',
                    'greeting' => $greeting,
                    'introLines' => [
                        'Kami menerima permintaan untuk mengatur ulang kata sandi akun Bestari.ai Anda. Klik tombol di bawah ini untuk melanjutkan.',
                    ],
                    'details' => [
                        'Email Akun' => (string) ($notifiable->email ?? '-'),
                        'Masa Berlaku Tautan' => "{$expireMinutes} menit sejak dikirim",
                    ],
                    'actionText' => 'Atur Ulang Kata Sandi',
                    'actionUrl' => $url,
                    'outroLines' => [
                        'Jika Anda tidak mengajukan permintaan ini, tidak ada perubahan yang dilakukan pada akun Anda.',
                    ],
                ]);
        });
    }

    protected function configureSqliteConcurrency(): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }

        $database = config('database.connections.sqlite.database');

        if ($database === ':memory:' || (is_string($database) && file_exists($database))) {
            DB::statement('PRAGMA journal_mode = WAL;');
            DB::statement('PRAGMA synchronous = NORMAL;');
            DB::statement('PRAGMA busy_timeout = 5000;');
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }
}
