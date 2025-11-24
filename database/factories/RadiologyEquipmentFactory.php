<?php

namespace Database\Factories;

use App\Models\RadiologyEquipment;
use App\Models\RadiologyDepartment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyEquipmentFactory extends Factory
{
    protected $model = RadiologyEquipment::class;

    public function definition(): array
    {
        $equipmentTypes = [
            'X-Ray Machine',
            'CT Scanner',
            'MRI Scanner',
            'Ultrasound Machine',
            'Mammography',
            'DEXA Scan',
        ];

        $manufacturers = ['Siemens', 'GE Healthcare', 'Philips', 'Canon Medical', 'Hitachi', 'Toshiba'];
        $statuses = ['Operational', 'Under Maintenance', 'Out of Service'];

        $equipmentType = $this->faker->randomElement($equipmentTypes);
        $manufacturer = $this->faker->randomElement($manufacturers);

        return [
            'name' => "{$manufacturer} {$equipmentType}",
            'model_number' => $this->faker->bothify('??-##-####'),
            'manufacturer' => $manufacturer,
            'radiology_department_id' => RadiologyDepartment::factory(),
            'equipment_type' => $equipmentType,
            'purchase_date' => $this->faker->dateTimeBetween('-10 years', 'now'),
            'last_maintenance' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'next_maintenance' => $this->faker->dateTimeBetween('now', '+6 months'),
            'status' => $this->faker->randomElement($statuses),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}




