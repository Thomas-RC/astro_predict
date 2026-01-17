<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migracja dodająca kolumnę model_id do tabeli vertex_ai_configs.
 *
 * Pozwala użytkownikom wybrać model Gemini do interpretacji snów.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vertex_ai_configs', function (Blueprint $table): void {
            $table->string('model_id', 50)
                ->default('gemini-2.0-flash')
                ->after('region');
        });
    }

    public function down(): void
    {
        Schema::table('vertex_ai_configs', function (Blueprint $table): void {
            $table->dropColumn('model_id');
        });
    }
};
