<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $httpsResponse = $this->get('https://bestariai.edukasikodenusantara.biz.id/reset-password/sample-token');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Referrer-Policy', 'no-referrer');
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_reset_password_email_omits_email_query_and_reset_flow_works(): void
    {
        $user = User::factory()->create([
            'email' => 'dosen@kampus.ac.id',
            'password' => Hash::make('OldPass1234!'),
        ]);

        $token = Password::createToken($user);
        $html = (string) (new ResetPassword($token))->toMail($user)->render();

        $this->assertStringContainsString('/reset-password/'.$token, $html);
        $this->assertStringNotContainsString('?email=', $html);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'dosen@kampus.ac.id',
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass123!', $user->fresh()->password));
    }
}
