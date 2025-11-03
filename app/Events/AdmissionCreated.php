<?php

namespace App\Events;

use App\Models\Admission;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AdmissionCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $admission;
    public $message;

    public function __construct(Admission $admission)
    {
        $this->admission = $admission;
        $this->message = "New admission: {$admission->patient->first_name} assigned to {$admission->ward->name} by Dr. {$admission->doctor->first_name}";
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('ward'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'admission.created';
    }

    public function broadcastWith(): array
    {
        return [
            'admission' => $this->admission->load(['patient', 'doctor', 'ward']),
            'message' => $this->message,
        ];
    }
}

















