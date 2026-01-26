<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Draw;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportDrawsCommand extends Command
{
    protected $signature = 'draws:import
                            {--source=mbnet : Source of draws data (mbnet)}
                            {--fresh : Drop all existing draws before import}';

    protected $description = 'Import draws from external source (historical or incremental)';

    private const MBNET_URL = 'http://www.mbnet.com.pl/ml.txt';

    public function handle(): int
    {
        $source = $this->option('source');

        if ($this->option('fresh')) {
            $count = Draw::count();
            Draw::truncate();
            $this->warn("Deleted {$count} existing draws");
        }

        if ($source === 'mbnet') {
            return $this->importFromMbnet();
        }

        $this->error("Unknown source: {$source}");

        return self::FAILURE;
    }

    private function importFromMbnet(): int
    {
        $this->info('Fetching draws from mbnet.com.pl...');

        $response = Http::timeout(60)->get(self::MBNET_URL);

        if (! $response->successful()) {
            $this->error('Failed to fetch data from mbnet');

            return self::FAILURE;
        }

        $lines = explode("\n", trim($response->body()));
        $totalLines = count($lines);

        $this->info("Found {$totalLines} lines to process");

        $bar = $this->output->createProgressBar($totalLines);
        $bar->start();

        $imported = 0;
        $skipped = 0;
        $dateDrawCount = [];

        foreach ($lines as $line) {
            $parsed = $this->parseMbnetLine($line, $dateDrawCount);

            if ($parsed === null) {
                $skipped++;
                $bar->advance();

                continue;
            }

            // Track draws per date for time_slot assignment
            $dateDrawCount[$parsed['date']] = ($dateDrawCount[$parsed['date']] ?? 0) + 1;

            $exists = Draw::where('draw_date', $parsed['date'])
                ->where('time_slot', $parsed['time_slot'])
                ->exists();

            if ($exists) {
                $skipped++;
                $bar->advance();

                continue;
            }

            Draw::create(
                [
                    'draw_date' => $parsed['date'],
                    'time_slot' => $parsed['time_slot'],
                    'numbers' => $parsed['numbers'],
                ]
            );

            $imported++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Import completed: {$imported} new draws imported, {$skipped} skipped");

        return self::SUCCESS;
    }

    /**
     * Parse mbnet line format: "1. 18.03.1996 4,9,10,16,21,22,23,26,27,34,35,41,42,48,62,66,68,73,76,78"
     *
     * @param  array<string, int>  $dateDrawCount  Track how many draws already processed for each date
     * @return array{date: string, time_slot: string, numbers: array<int>}|null
     */
    private function parseMbnetLine(string $line, array $dateDrawCount): ?array
    {
        if (! preg_match('/^\d+\.\s+(\d{2})\.(\d{2})\.(\d{4})\s+(.+)$/', trim($line), $matches)) {
            return null;
        }

        $date = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
        $numbersStr = $matches[4];

        $allNumbers = array_map('intval', explode(',', $numbersStr));

        if (count($allNumbers) !== 20) {
            return null;
        }

        // Multi Multi: 20 numbers 1-80, we store all 20
        sort($allNumbers);

        // First draw of the day = afternoon, second = evening
        $existingCount = $dateDrawCount[$date] ?? 0;
        $timeSlot = $existingCount === 0 ? 'afternoon' : 'evening';

        return [
            'date' => $date,
            'time_slot' => $timeSlot,
            'numbers' => $allNumbers,
        ];
    }
}
