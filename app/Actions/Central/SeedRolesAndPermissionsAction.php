<?php

namespace App\Actions\Central;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SeedRolesAndPermissionsAction
{
    public function execute(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create the Super Admin role for the central application
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        // Create or update the admin user
        $user = User::firstOrCreate(
            ['email' => 'admin@caterpro.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
            ]
        );

        // Assign the role to the user
        if (! $user->hasRole('Super Admin')) {
            $user->assignRole($role);
        }
    }
}
