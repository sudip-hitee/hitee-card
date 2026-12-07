<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BusLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $busId;

    public $latitude;

    public $longitude;

    public $heading;

    public $speed;

    public $lastUpdated;

    public $approximate;

    /**
     * Create a new event instance.
     */
    public function __construct($busId, $latitude, $longitude, $heading = null, $speed = null, $approximate = false)
    {
        $this->busId = $busId;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->heading = $heading;
        $this->speed = $speed;
        $this->lastUpdated = now()->toDateTimeString();
        $this->approximate = (bool) $approximate;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('buses'),
        ];
    }

    public function broadcastAs()
    {
        return 'bus.location_updated';
    }
}
