<?php

namespace App\Events;

use App\Models\LabTest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LabTestCompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public LabTest $labTest;

    public function __construct(LabTest $labTest)
    {
        $this->labTest = $labTest->load(['patient', 'doctor']);
    }

    public function broadcastOn(): Channel
    {
        $userId = $this->labTest->doctor?->user_id;
        return new PrivateChannel('App.Models.User.' . $userId);
    }

    public function broadcastAs(): string
    {
        return 'lab-test.completed';
    }

    public function broadcastWith(): array
    {
        return [
            'lab_test_id' => $this->labTest->id,
            'patient' => $this->labTest->patient?->first_name . ' ' . $this->labTest->patient?->last_name,
            'test_name' => $this->labTest->test_name,
            'status' => $this->labTest->status,
            'completed_at' => optional($this->labTest->completed_at)->toDateTimeString(),
            'technician_name' => $this->labTest->technicianUser?->name,
        ];
    }
}


