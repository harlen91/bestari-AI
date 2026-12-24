<?php

namespace App\Livewire\Subscriber;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pengaturan Profil | Bestari.ai')]
class ProfileSettings extends Component
{
    public string $name = '';

    public string $institution = '';

    public string $preferred_language = 'id';

    public int $default_retention_hours = 168;

    public bool $notify_on_review_completed = true;

    public bool $allow_marketing_emails = true;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $profileMessage = '';

    public string $passwordMessage = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = (string) $user->name;
        $this->institution = (string) ($user->institution ?? '');
        $this->preferred_language = in_array($user->preferred_language, ['id', 'en'], true) ? $user->preferred_language : 'id';
        $this->default_retention_hours = in_array($user->default_retention_hours, [24, 168, 720], true) ? $user->default_retention_hours : 168;
        $this->notify_on_review_completed = (bool) $user->notify_on_review_completed;
        $this->allow_marketing_emails = (bool) ($user->allow_marketing_emails ?? true);
    }

    public function saveProfile(): void
    {
        $this->profileMessage = '';

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'institution' => ['nullable', 'string', 'max:150'],
            'preferred_language' => ['required', 'in:id,en'],
            'default_retention_hours' => ['required', 'in:24,168,720'],
            'notify_on_review_completed' => ['boolean'],
            'allow_marketing_emails' => ['boolean'],
        ], [
            'name.required' => 'Nama lengkap dan gelar wajib diisi.',
        ]);

        auth()->user()->update([
            'name' => trim($validated['name']),
            'institution' => trim((string) ($validated['institution'] ?? '')) !== '' ? trim((string) $validated['institution']) : null,
            'preferred_language' => $validated['preferred_language'],
            'default_retention_hours' => (int) $validated['default_retention_hours'],
            'notify_on_review_completed' => (bool) $validated['notify_on_review_completed'],
            'allow_marketing_emails' => (bool) $validated['allow_marketing_emails'],
        ]);

        $this->profileMessage = 'Profil dan preferensi telaah berhasil disimpan.';
    }

    public function updatePassword(): void
    {
        $this->passwordMessage = '';

        $validated = $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        auth()->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->passwordMessage = 'Kata sandi akun berhasil diperbarui.';
    }

    public function render()
    {
        return view('livewire.subscriber.profile-settings', [
            'user' => auth()->user(),
        ]);
    }
}
