<?php

namespace Database\Seeders;

use App\Models\Ward;
use App\Models\Admission;
use App\Models\Patient;
use App\Models\Doctor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WardAdmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🗑️  Deleting all existing wards and admissions...');

        // Delete all admissions first (to avoid foreign key constraints)
        DB::table('admissions')->delete();
        $this->command->info('   ✓ All admissions deleted');

        // Reset all ward capacities to 0
        DB::table('wards')->update(['occupied_beds' => 0]);
        $this->command->info('   ✓ All ward capacities reset to 0');

        // Delete all wards
        DB::table('wards')->delete();
        $this->command->info('   ✓ All wards deleted');

        $this->command->info('');
        $this->command->info('📦 Creating 2 sample wards...');

        // Create 2 sample wards
        $wardA = Ward::create([
            'name' => 'Ward A',
            'type' => 'General',
            'capacity' => 20,
            'price_per_day' => 5.00,
            'occupied_beds' => 0,
            'location' => 'First Floor',
            'description' => 'General ward with 20 beds',
            'is_active' => true,
        ]);
        $this->command->info("   ✓ Created Ward A (Capacity: 20, Price: $5.00/day)");

        $wardB = Ward::create([
            'name' => 'Ward B',
            'type' => 'General',
            'capacity' => 15,
            'price_per_day' => 5.00,
            'occupied_beds' => 0,
            'location' => 'Second Floor',
            'description' => 'General ward with 15 beds',
            'is_active' => true,
        ]);
        $this->command->info("   ✓ Created Ward B (Capacity: 15, Price: $5.00/day)");

        $this->command->info('');
        $this->command->info('✅ Seeding completed successfully!');
        $this->command->info('');
        $this->command->info('📊 Summary:');
        $this->command->info("   - Ward A: Capacity {$wardA->capacity}, Occupied: {$wardA->occupied_beds}, Remaining: {$wardA->available_beds}");
        $this->command->info("   - Ward B: Capacity {$wardB->capacity}, Occupied: {$wardB->occupied_beds}, Remaining: {$wardB->available_beds}");
        $this->command->info('');
        $this->command->info('💡 Note: No admissions were created. You can create admissions manually through the system.');
    }
}
