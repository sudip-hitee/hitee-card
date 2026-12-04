<?php

namespace App\Console\Commands;

use App\Services\Transit\TransitRouteCache;
use Illuminate\Console\Command;

class RefreshTransitRouteCache extends Command
{
    protected $signature = 'transit:refresh-route-cache';

    protected $description = 'Rebuild the route-finder transit data file after routes, stops, fares, or buses change';

    public function handle(TransitRouteCache $cache): int
    {
        $data = $cache->refresh();
        $this->info(sprintf(
            'Transit route cache refreshed: %d stops, %d routes. File: %s',
            count($data['stops']), count($data['routes']), $cache->path(),
        ));

        return self::SUCCESS;
    }
}
