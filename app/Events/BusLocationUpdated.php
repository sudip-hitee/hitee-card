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

    public $status;

    public $ignition;

    public $direction;

    /**
     * Create a new event instance.
     */
    public function __construct($busId, $latitude, $longitude, $heading = null, $speed = null, $approximate = false, $status = null, $ignition = null, $direction = null)
    {
        $this->busId = $busId;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->heading = $heading;
        $this->speed = $speed;
        $this->lastUpdated = now()->toDateTimeString();
        $this->approximate = (bool) $approximate;
        $this->status = $status;
        $this->ignition = is_null($ignition) ? null : (bool) $ignition;
        $this->direction = $direction;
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
