<?php

namespace App\Providers;

use App\Models\JournalRubric;
use App\Models\ReviewSession;
use App\Policies\JournalRubricPolicy;
use App\Policies\ReviewSessionPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureSqliteConcurrency();

        Gate::policy(ReviewSession::class, ReviewSessionPolicy::class);
        Gate::policy(JournalRubric::class, JournalRubricPolicy::class);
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
