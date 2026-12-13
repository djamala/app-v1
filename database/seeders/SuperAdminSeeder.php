<?php
// database/seeders/SuperAdminSeeder.php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if (Permission::count() === 0) {
            $this->call(PermissionSeeder::class);
        }

        // Rôle super-admin avec toutes les permissions
        $superAdminRole = Role::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web']
        );
        $superAdminRole->syncPermissions(Permission::all());

        // Identifiants depuis .env (avec fallback)
        $email    = env('SUPER_ADMIN_EMAIL', 'superadmin@example.com');
        $password = env('SUPER_ADMIN_PASSWORD', 'password');
        $name     = env('SUPER_ADMIN_NAME', 'Super Admin');

        $superAdmin = User::firstOrCreate(
            ['email' => $email],
            [
                'name'     => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->syncRoles([$superAdminRole]);

        $this->command->info("✅ Super Admin prêt : {$email} / {$password}");
    }
}
