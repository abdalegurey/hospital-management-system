<?php

namespace App\Events;

use App\Models\Appointment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AppointmentScheduled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Appointment $appointment;

    public function __construct(Appointment $appointment)
    {
        // Ensure relations are available to subscribers
        $this->appointment = $appointment->load(['patient', 'doctor', 'department']);
    }

    public function broadcastOn(): Channel
    {
        // Broadcast to the doctor's associated user private channel
        $userId = $this->appointment->doctor?->user_id;
        return new PrivateChannel('App.Models.User.' . $userId);
    }

    public function broadcastAs(): string
    {
        return 'appointment.scheduled';
    }

    public function broadcastWith(): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'patient' => $this->appointment->patient?->first_name . ' ' . $this->appointment->patient?->last_name,
            'doctor_id' => $this->appointment->doctor_id,
            'department' => $this->appointment->department?->name,
            'appointment_date' => optional($this->appointment->appointment_date)->toDateTimeString(),
            'reason' => $this->appointment->reason,
            'status' => $this->appointment->status,
        ];
    }
}


