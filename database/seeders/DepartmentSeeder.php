<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'HR',
                'code' => 'HR',
                'description' => 'Human Resources Department',
            ],
            [
                'name' => 'Accounts',
                'code' => 'ACCOUNTS',
                'description' => 'Accounts and Finance Department',
            ],
            [
                'name' => 'Marketing',
                'code' => 'MARKETING',
                'description' => 'Marketing Department',
            ],
            [
                'name' => 'Inventory',
                'code' => 'INVENTORY',
                'description' => 'Inventory Management Department',
            ],
            [
                'name' => 'Factory',
                'code' => 'FACTORY',
                'description' => 'Factory and Production Department',
            ],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['code' => $department['code']],
                $department
            );
        }
    }
}
