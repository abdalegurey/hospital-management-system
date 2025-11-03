<?php

namespace App\Events;

use App\Models\Surgery;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SurgeryScheduled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $surgery;
    public $message;

    public function __construct(Surgery $surgery)
    {
        $this->surgery = $surgery;
        $this->message = "Surgery scheduled: {$surgery->surgery_type} for {$surgery->patient->first_name} on {$surgery->scheduled_date->format('M d, Y H:i')}";
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('surgery'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'surgery.scheduled';
    }

    public function broadcastWith(): array
    {
        return [
            'surgery' => $this->surgery->load(['patient', 'doctor']),
            'message' => $this->message,
        ];
    }
}

















