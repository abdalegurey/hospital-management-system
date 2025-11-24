<?php

namespace Database\Factories;

use App\Models\VoiceNote;
use App\Models\User;
use App\Models\Admission;
use App\Models\Prescription;
use App\Models\LabTest;
use App\Models\Surgery;
use Illuminate\Database\Eloquent\Factories\Factory;

class VoiceNoteFactory extends Factory
{
    protected $model = VoiceNote::class;

    public function definition(): array
    {
        $noteableType = $this->faker->randomElement([
            Admission::class,
            Prescription::class,
            LabTest::class,
            Surgery::class,
        ]);

        return [
            'user_id' => User::factory(),
            'noteable_type' => $noteableType,
            'noteable_id' => $noteableType::factory(),
            'file_path' => 'voice-notes/' . $this->faker->uuid() . '.mp3',
            'file_type' => 'audio/mpeg',
            'duration' => $this->faker->numberBetween(10, 300),
            'transcription' => $this->faker->optional()->sentence(),
        ];
    }
}




