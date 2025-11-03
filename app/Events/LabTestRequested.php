<?php

namespace App\Events;

use App\Models\LabTest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LabTestRequested implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $labTest;
    public $message;

    public function __construct(LabTest $labTest)
    {
        $this->labTest = $labTest;
        $this->message = "Lab test requested: {$labTest->test_name} for {$labTest->patient->first_name} by Dr. {$labTest->doctor->first_name}";
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('role.lab'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'lab-test.requested';
    }

    public function broadcastWith(): array
    {
        return [
            'lab_test' => $this->labTest->load(['patient', 'doctor']),
            'message' => $this->message,
        ];
    }
}

