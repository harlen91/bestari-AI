<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description', 180)->nullable();
            $table->string('type', 24);
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedTinyInteger('max_uses_per_user')->default(1);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('promo_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promo_code_id')->constrained('promo_codes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('payment_transaction_id')->constrained('payment_transactions')->cascadeOnDelete();
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('bonus_credits')->default(0);
            $table->string('status', 20)->default('reserved');
            $table->timestamps();

            $table->unique(['promo_code_id', 'payment_transaction_id']);
        });

        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->foreignId('promo_code_id')
                ->nullable()
                ->after('subscription_plan_id')
                ->constrained('promo_codes')
                ->nullOnDelete();
            $table->unsignedInteger('original_amount')
                ->nullable()
                ->after('gross_amount');
            $table->unsignedInteger('discount_amount')
                ->default(0)
                ->after('original_amount');
            $table->unsignedInteger('bonus_credits')
                ->default(0)
                ->after('discount_amount');
            $table->string('invoice_number', 40)
                ->nullable()
                ->unique()
                ->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropUnique(['invoice_number']);
            $table->dropColumn([
                'original_amount',
                'discount_amount',
                'bonus_credits',
                'invoice_number',
            ]);
        });

        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('promo_codes');
    }
};
