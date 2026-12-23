<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('subscriber')->after('password');
            $table->integer('review_credits')->default(2)->after('role');
            $table->foreignId('subscription_plan_id')
                ->nullable()
                ->after('review_credits')
                ->constrained('subscription_plans')
                ->nullOnDelete();
            $table->timestamp('subscription_expires_at')->nullable()->after('subscription_plan_id');
            $table->string('preferred_language', 5)->default('id')->after('subscription_expires_at');
            $table->boolean('is_active')->default(true)->after('preferred_language');
        });

        Schema::create('credit_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('delta');
            $table->integer('balance_after');
            $table->text('reason');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_adjustments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropColumn([
                'role',
                'review_credits',
                'subscription_expires_at',
                'preferred_language',
                'is_active',
            ]);
        });
    }
};
