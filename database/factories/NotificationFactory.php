<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use App\Models\LabTest;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'type' => $this->faker->randomElement([
                'lab_request_created', 'lab_request_paid', 'lab_test_completed',
                'lab_result_ready', 'appointment', 'appointment_scheduled',
                'prescription', 'admission', 'surgery', 'payment'
            ]),
            'user_id' => User::factory(),
            'lab_test_id' => $this->faker->optional()->randomElement([LabTest::factory(), null]),
            'sender_id' => $this->faker->optional()->randomElement([User::factory(), null]),
            'title' => $this->faker->sentence(4),
            'message' => $this->faker->sentence(),
            'data' => [],
            'is_read' => $this->faker->boolean(30),
            'read_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'action_url' => $this->faker->optional()->url(),
            'priority' => $this->faker->randomElement(['low', 'normal', 'high', 'urgent']),
        ];
    }
}




