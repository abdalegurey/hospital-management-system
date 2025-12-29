<?php

namespace App\Events;

use App\Models\Prescription;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PrescriptionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $prescription;
    public $message;

    public function __construct(Prescription $prescription)
    {
        $this->prescription = $prescription;
        $this->message = "Prescription #{$prescription->id} has been updated";
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('pharmacy'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'prescription.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'prescription' => $this->prescription->load(['patient', 'doctor']),
            'message' => $this->message,
        ];
    }
}








































