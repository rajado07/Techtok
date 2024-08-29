<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleAdmin = Role::create(['name' => 'admin']);
        $roleUser = Role::create(['name' => 'user']);

        $permissions = [
            'access home',
            'access index',
            'access uploads',
            'access engagements',
            'access orders',
            'access live',
            'access devices',
            'access accounts',
            'access users',
            'access roles',
            'access permissions',
            'access channels',
            'access brands',
            'access comments',
            'access any',
            'access actions	',
            
        ];

        foreach ($permissions as $permission) {
            $newPermission = Permission::create(['name' => $permission]);
            $roleAdmin->givePermissionTo($newPermission);
        }

        $user = \App\Models\User::find(1);
        if ($user) {
            $user->assignRole('admin');
        }
    }
}
