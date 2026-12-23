<?php

namespace Tests\Feature;

use App\Models\JournalRubric;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SqliteConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_pragmas_are_configured(): void
    {
        $busyTimeout = DB::selectOne('PRAGMA busy_timeout;');
        $foreignKeys = DB::selectOne('PRAGMA foreign_keys;');

        $this->assertGreaterThanOrEqual(5000, (int) ($busyTimeout->timeout ?? $busyTimeout->busy_timeout ?? 0));
        $this->assertSame(1, (int) ($foreignKeys->foreign_keys ?? 0));
    }

    public function test_database_seeder_populates_expected_records_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@bestari.ai')->first();
        $subscriber = User::where('email', 'reviewer@bestari.ai')->first();

        $this->assertNotNull($admin);
        $this->assertSame('super_admin', $admin->role);
        $this->assertSame(999, $admin->review_credits);

        $this->assertNotNull($subscriber);
        $this->assertSame('subscriber', $subscriber->role);
        $this->assertSame(5, $subscriber->review_credits);

        $this->assertSame(3, SubscriptionPlan::count());
        $this->assertTrue(SubscriptionPlan::where('slug', 'starter-pack')->where('price_idr', 29000)->exists());
        $this->assertTrue(SubscriptionPlan::where('slug', 'bestari-pro')->where('price_idr', 79000)->exists());
        $this->assertTrue(SubscriptionPlan::where('slug', 'editorial-board')->where('price_idr', 249000)->exists());

        $this->assertSame(3, JournalRubric::where('is_system_preset', true)->count());
    }
}
