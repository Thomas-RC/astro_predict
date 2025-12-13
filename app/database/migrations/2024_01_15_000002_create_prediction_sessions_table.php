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
     * Tabela sesji predykcji - główna encja łącząca użytkownika
     * z wygenerowanymi kuponami i parametrami strategii.
     */
    public function up(): void
    {
        Schema::create('prediction_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->text('dream_text')->nullable()->comment('User dream description (sensitive data)');
            $table->decimal('budget', 10, 2)->comment('Budget in PLN');
            $table->date('target_draw_date');
            $table->enum('target_time_slot', ['afternoon', 'evening']);
            $table->json('gemini_response')->nullable()->comment('Full Gemini API response for audit');
            $table->string('prompt_hash', 64)->nullable()->comment('SHA256 hash for caching');
            $table->json('ml_scores')->nullable()->comment('Full ML ranking (80 floats)');
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'idx_sessions_user');
            $table->index(['target_draw_date', 'target_time_slot'], 'idx_sessions_target');
            $table->index('prompt_hash', 'idx_sessions_prompt_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prediction_sessions');
    }
};
