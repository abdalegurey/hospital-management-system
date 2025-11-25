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
        // Load relationships to avoid N+1 queries
        $surgery->load(['patient', 'doctor']);
        $this->surgery = $surgery;
        
        $patientName = $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'Unknown Patient';
        $scheduledDate = $surgery->scheduled_date ? $surgery->scheduled_date->format('M d, Y H:i') : 'TBD';
        $this->message = "Surgery scheduled: {$surgery->surgery_type} for {$patientName} on {$scheduledDate}";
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

















