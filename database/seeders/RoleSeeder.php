<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]
            ->forgetCachedPermissions();

        $permissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            'employees.view',
            'employees.create',
            'employees.edit',
            'employees.delete',

            'departments.view',
            'departments.manage',
            
            'attendance.view',
            'attendance.create',
            'sales.view',
            'sales.create',
            'collections.view',
            'collections.create',
            'stock.view',
            'stock.manage',
            'reports.view',
            'reports.export',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        $manager = Role::firstOrCreate([
            'name' => 'Manager',
            'guard_name' => 'web',
        ]);

        $admin->syncPermissions(Permission::all());

        $manager->syncPermissions([
            'attendance.view',
            'attendance.create',
            'sales.view',
            'sales.create',
            'collections.view',
            'collections.create',
            'stock.view',
            'reports.view',
            'reports.export',
        ]);
    }
}
