<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migracja tworząca tabelę vertex_ai_configs.
 *
 * Przechowuje konfigurację Vertex AI dla użytkowników,
 * umożliwiając im korzystanie z własnych kluczy Google Cloud
 * do interpretacji snów przez Gemini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vertex_ai_configs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();
            $table->string('project_id');
            $table->text('service_account_key_encrypted');
            $table->string('region', 50)->default('europe-west1');
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_test_at')->nullable();
            $table->boolean('last_test_success')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vertex_ai_configs');
    }
};
