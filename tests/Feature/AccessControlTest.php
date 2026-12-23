<?php

namespace Tests\Feature;

use App\Models\ReviewSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscriber_cannot_access_admin_routes(): void
    {
        $subscriber = User::factory()->create([
            'role' => 'subscriber',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        foreach (['/admin/dashboard', '/admin/plans', '/admin/users', '/admin/transactions', '/admin/rubrics'] as $url) {
            $this->actingAs($subscriber)->get($url)->assertForbidden();
        }
    }

    public function test_super_admin_can_access_admin_routes(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        foreach (['/admin/dashboard', '/admin/plans', '/admin/users', '/admin/transactions', '/admin/rubrics'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_deactivated_user_is_blocked_from_login_and_dashboard(): void
    {
        $inactive = User::factory()->create([
            'role' => 'subscriber',
            'password' => bcrypt('password'),
            'is_active' => false,
            'email_verified_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($inactive)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_cannot_view_or_export_another_users_review_session(): void
    {
        $owner = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);
        $intruder = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'email_verified_at' => now()]);

        $session = ReviewSession::create([
            'user_id' => $owner->id,
            'manuscript_code' => 'CONF-2026-001',
            'target_tier' => 'scopus_q1_q2',
            'discipline' => 'Computer Science',
            'output_language' => 'en',
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);

        $this->actingAs($intruder)->get(route('reviews.show', $session))->assertForbidden();
        $this->actingAs($intruder)->get(route('reviews.export-docx', $session))->assertForbidden();
    }
}
