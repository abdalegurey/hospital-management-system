<?php

namespace Database\Factories;

use App\Models\RadiologyDepartment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyDepartmentFactory extends Factory
{
    protected $model = RadiologyDepartment::class;

    public function definition(): array
    {
        $departments = [
            ['name' => 'X-Ray', 'code' => 'XR'],
            ['name' => 'CT Scan', 'code' => 'CT'],
            ['name' => 'MRI', 'code' => 'MRI'],
            ['name' => 'Ultrasound', 'code' => 'US'],
            ['name' => 'Mammography', 'code' => 'MG'],
            ['name' => 'DEXA Scan', 'code' => 'DXA'],
            ['name' => 'Fluoroscopy', 'code' => 'FL'],
            ['name' => 'Nuclear Medicine', 'code' => 'NM'],
        ];

        $dept = $this->faker->randomElement($departments);

        return [
            'name' => $dept['name'],
            'code' => $dept['code'],
            'description' => "Department for {$dept['name']} imaging services",
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(1, 10),
        ];
    }
}




