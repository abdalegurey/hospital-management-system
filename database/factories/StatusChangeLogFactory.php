<?php

namespace Database\Factories;

use App\Models\StatusChangeLog;
use App\Models\User;
use App\Models\Appointment;
use App\Models\LabRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

class StatusChangeLogFactory extends Factory
{
    protected $model = StatusChangeLog::class;

    public function definition(): array
    {
        return [
            'receptionist_id' => User::factory()->state(['role' => 'Receptionist']),
            'appointment_id' => $this->faker->optional()->randomElement([Appointment::factory(), null]),
            'lab_request_id' => $this->faker->optional()->randomElement([LabRequest::factory(), null]),
            'new_status' => $this->faker->randomElement(['Scheduled', 'In Progress', 'Completed', 'Cancelled']),
        ];
    }
}




