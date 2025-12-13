<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabela przechowująca historię losowań Multi Multi.
     * Zawiera kolumny wirtualne (generated columns) dla szybkiego
     * dostępu do pojedynczych liczb w zapytaniach statystycznych.
     */
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table): void {
            $table->id();
            $table->date('draw_date');
            $table->enum('time_slot', ['afternoon', 'evening']);
            $table->json('numbers')->comment('Array of 5 numbers [1-80]');
            $table->timestamps();

            $table->unique(['draw_date', 'time_slot'], 'idx_draws_unique');
            $table->index(['draw_date', 'time_slot'], 'idx_draws_date_slot');
        });

        // Dodaj kolumny wirtualne (generated columns) dla MariaDB/MySQL
        // Te kolumny są automatycznie wyliczane z JSON i indeksowane dla StatsEngine
        DB::statement('ALTER TABLE `draws` ADD COLUMN `n1` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, \'$[0]\')) VIRTUAL');
        DB::statement('ALTER TABLE `draws` ADD COLUMN `n2` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, \'$[1]\')) VIRTUAL');
        DB::statement('ALTER TABLE `draws` ADD COLUMN `n3` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, \'$[2]\')) VIRTUAL');
        DB::statement('ALTER TABLE `draws` ADD COLUMN `n4` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, \'$[3]\')) VIRTUAL');
        DB::statement('ALTER TABLE `draws` ADD COLUMN `n5` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, \'$[4]\')) VIRTUAL');

        // Indeksy na kolumnach wirtualnych dla zapytań hot/cold numbers
        DB::statement('CREATE INDEX `idx_draws_n1` ON `draws` (`n1`)');
        DB::statement('CREATE INDEX `idx_draws_n2` ON `draws` (`n2`)');
        DB::statement('CREATE INDEX `idx_draws_n3` ON `draws` (`n3`)');
        DB::statement('CREATE INDEX `idx_draws_n4` ON `draws` (`n4`)');
        DB::statement('CREATE INDEX `idx_draws_n5` ON `draws` (`n5`)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draws');
    }
};
