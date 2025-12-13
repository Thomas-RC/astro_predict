<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabela kuponów - każda sesja generuje wiele kuponów
     * z różnymi strategiami (core, shadow, astro).
     * Denormalizacja target_draw_* dla wydajności cron jobów.
     */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prediction_session_id')
                ->constrained('prediction_sessions')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->enum('strategy', ['core', 'shadow', 'astro']);
            $table->json('numbers')->comment('Array of 5 numbers [1-80]');
            $table->decimal('ml_confidence', 5, 4)->nullable()->comment('Aggregated ML confidence (0.0000-1.0000)');
            $table->enum('status', ['pending', 'lost', 'hit_3', 'hit_4', 'hit_5'])->default('pending');
            $table->date('target_draw_date')->comment('Denormalized for query performance');
            $table->enum('target_time_slot', ['afternoon', 'evening'])->comment('Denormalized for query performance');
            $table->timestamp('verified_at')->nullable()->comment('When the result was checked');
            $table->timestamps();

            $table->index('prediction_session_id', 'idx_coupons_session');
            $table->index(['status', 'target_draw_date', 'target_time_slot'], 'idx_coupons_status');
            $table->index('strategy', 'idx_coupons_strategy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
