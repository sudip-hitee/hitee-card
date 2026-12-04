<?php

namespace App\Console\Commands;

use App\Services\Transit\GaadiGuideSyncService;
use Illuminate\Console\Command;

class SyncGaadiGuide extends Command
{
    protected $signature = 'transit:sync-gaadiguide';

    protected $description = 'Import or refresh the GaadiGuide community transit dataset (upsert: update existing rows, insert missing ones, never delete)';

    public function handle(GaadiGuideSyncService $sync): int
    {
        $this->info('Syncing GaadiGuide transit data…');

        $stats = $sync->sync(function (string $slug) {
            $this->output->write('.');
        });
        $this->newLine(2);

        $this->table(
            ['entity', 'created', 'updated', 'unchanged', 'failed'],
            [
                ['stops', $stats['stops']['created'], $stats['stops']['updated'], $stats['stops']['unchanged'], '-'],
                ['routes', $stats['routes']['created'], $stats['routes']['updated'], $stats['routes']['unchanged'], $stats['routes']['failed']],
            ]
        );

        return self::SUCCESS;
    }
}
