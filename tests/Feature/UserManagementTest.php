<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $adminRole = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        $managerRole = Role::firstOrCreate([
            'name' => 'Manager',
            'guard_name' => 'web',
        ]);

        $permissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole->syncPermissions($permissions);
        $managerRole->syncPermissions([]);

        $this->admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('SecurePassword123'),
        ]);

        $this->admin->assignRole($adminRole);
    }

    public function test_admin_can_view_user_management(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.index'));

        $response->assertOk();
    }

    public function test_admin_can_load_datatables_data(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.users.data'));

        $response->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data',
            ]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin)
            ->deleteJson(route('admin.users.destroy', $this->admin));

        $response->assertStatus(422);

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
        ]);
    }

    public function test_admin_cannot_demote_own_admin_role(): void
    {
        $response = $this->actingAs($this->admin)
            ->putJson(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'Manager',
            ]);

        $response->assertStatus(422);

        $this->assertTrue($this->admin->fresh()->hasRole('Admin'));
    }

    public function test_manager_cannot_access_user_management(): void
    {
        $manager = User::create([
            'name' => 'Test Manager',
            'email' => 'manager@example.com',
            'password' => Hash::make('SecurePassword123'),
        ]);

        $manager->assignRole('Manager');

        $this->actingAs($manager)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_user_management(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect('/login');
    }
}
