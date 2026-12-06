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
            'check_orders',
            'claim_warranties',
            'create_service_bookings',
        ];

        $memberPermissions = [
            'check_orders',
            'claim_warranties',
            'create_service_bookings',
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
            ...$memberPermissions,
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

        $editor = Role::query()->firstOrCreate(['name' => UserRole::Editor->value]);
        $editor->syncPermissions(['manage_content', 'publish_posts']);

        $member = Role::query()->firstOrCreate(['name' => UserRole::Member->value]);
        $member->syncPermissions($memberPermissions);

        $customer = Role::query()->firstOrCreate(['name' => UserRole::Customer->value]);
        $customer->syncPermissions($memberPermissions);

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

        $memberUser = User::query()->firstOrCreate(
            ['email' => 'member@andixilaptop.test'],
            [
                'name' => 'Member Andixi',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $memberUser->syncRoles([UserRole::Member->value]);
    }
}
