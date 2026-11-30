<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage_settings',
            'manage_users',
            'manage_products',
            'manage_inventory',
            'manage_qc',
            'manage_orders',
            'manage_warranties',
            'manage_promotions',
            'manage_content',
            'publish_posts',
            'view_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission]);
        }

        $owner = Role::query()->firstOrCreate(['name' => UserRole::Owner->value]);
        $owner->syncPermissions($permissions);

        $admin = Role::query()->firstOrCreate(['name' => UserRole::Admin->value]);
        $admin->syncPermissions([
            'manage_products',
            'manage_inventory',
            'manage_qc',
            'manage_orders',
            'manage_warranties',
            'manage_promotions',
            'manage_content',
            'publish_posts',
            'view_reports',
        ]);

        $warehouse = Role::query()->firstOrCreate(['name' => UserRole::WarehouseStaff->value]);
        $warehouse->syncPermissions([
            'manage_inventory',
            'manage_qc',
            'manage_orders',
            'manage_warranties',
        ]);

        $content = Role::query()->firstOrCreate(['name' => UserRole::ContentStaff->value]);
        $content->syncPermissions([
            'manage_content',
        ]);

        Role::query()->firstOrCreate(['name' => UserRole::Customer->value]);

        $adminUser = User::query()->firstOrCreate(
            ['email' => 'admin@andixilaptop.test'],
            [
                'name' => 'Pemilik Andixi',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $adminUser->syncRoles([UserRole::Owner->value]);

        $warehouseUser = User::query()->firstOrCreate(
            ['email' => 'gudang@andixilaptop.test'],
            [
                'name' => 'Staf Gudang Andixi',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $warehouseUser->syncRoles([UserRole::WarehouseStaff->value]);
    }
}
