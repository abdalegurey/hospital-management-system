<?php

namespace App\Events;

use App\Models\LabRequest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LabResultRecheck
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $labRequest;
    public $doctorId;
    public $recheckNotes;

    /**
     * Create a new event instance.
     */
    public function __construct(LabRequest $labRequest, $doctorId, $recheckNotes = null)
    {
        $this->labRequest = $labRequest;
        $this->doctorId = $doctorId;
        $this->recheckNotes = $recheckNotes;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
