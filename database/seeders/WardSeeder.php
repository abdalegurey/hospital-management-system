<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ward;
use Illuminate\Support\Facades\DB;

class WardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🏥 Creating 10 synthetic wards...');

        $wards = [
            [
                'name' => 'General Ward - Male',
                'type' => 'General',
                'capacity' => 20,
                'occupied_beds' => rand(5, 15),
                'location' => 'Building A, Floor 1',
                'description' => 'General medical ward for male patients',
                'is_active' => true,
            ],
            [
                'name' => 'General Ward - Female',
                'type' => 'General',
                'capacity' => 20,
                'occupied_beds' => rand(5, 15),
                'location' => 'Building A, Floor 2',
                'description' => 'General medical ward for female patients',
                'is_active' => true,
            ],
            [
                'name' => 'ICU - Intensive Care Unit',
                'type' => 'ICU',
                'capacity' => 10,
                'occupied_beds' => rand(3, 8),
                'location' => 'Building B, Floor 3',
                'description' => 'Critical care unit with advanced monitoring',
                'is_active' => true,
            ],
            [
                'name' => 'Pediatric Ward',
                'type' => 'Pediatric',
                'capacity' => 15,
                'occupied_beds' => rand(4, 12),
                'location' => 'Building A, Floor 3',
                'description' => 'Ward dedicated to children and infants',
                'is_active' => true,
            ],
            [
                'name' => 'Maternity Ward',
                'type' => 'Maternity',
                'capacity' => 12,
                'occupied_beds' => rand(3, 10),
                'location' => 'Building C, Floor 2',
                'description' => 'Maternity and obstetrics ward',
                'is_active' => true,
            ],
            [
                'name' => 'Surgical Recovery',
                'type' => 'Surgery',
                'capacity' => 8,
                'occupied_beds' => rand(2, 6),
                'location' => 'Building B, Floor 2',
                'description' => 'Post-operative recovery ward',
                'is_active' => true,
            ],
            [
                'name' => 'Cardiac Care Unit',
                'type' => 'Cardiac',
                'capacity' => 6,
                'occupied_beds' => rand(2, 5),
                'location' => 'Building B, Floor 4',
                'description' => 'Specialized cardiac monitoring unit',
                'is_active' => true,
            ],
            [
                'name' => 'Private Rooms - VIP',
                'type' => 'Private',
                'capacity' => 10,
                'occupied_beds' => rand(2, 7),
                'location' => 'Building C, Floor 5',
                'description' => 'Private rooms with premium amenities',
                'is_active' => true,
            ],
            [
                'name' => 'Emergency Ward',
                'type' => 'Emergency',
                'capacity' => 15,
                'occupied_beds' => rand(5, 12),
                'location' => 'Building A, Ground Floor',
                'description' => 'Emergency and trauma ward',
                'is_active' => true,
            ],
            [
                'name' => 'Isolation Ward',
                'type' => 'Isolation',
                'capacity' => 8,
                'occupied_beds' => rand(0, 4),
                'location' => 'Building D, Floor 1',
                'description' => 'Isolation ward for infectious diseases',
                'is_active' => true,
            ],
        ];

        foreach ($wards as $wardData) {
            Ward::create($wardData);
            $this->command->info("✅ Created ward: {$wardData['name']}");
        }

        $this->command->info('🎉 Successfully created 10 wards!');
    }
}
