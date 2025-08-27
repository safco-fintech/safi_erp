<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\PermissionGroup;

class PermissionGroupsSeeder extends Seeder
{
    public function run()
    {
        // Create permission groups based on menu structure
        $groups = [
            [
                'name' => 'dashboard',
                'display_name' => 'Dashboard',
                'description' => 'Dashboard and overview permissions',
                'color' => '#007bff',
                'icon' => 'bx bx-home',
                'sort_order' => 1,
                'is_active' => true
            ],
            [
                'name' => 'settings',
                'display_name' => 'Settings',
                'description' => 'System settings and configuration permissions',
                'color' => '#6c757d',
                'icon' => 'bx bx-cog',
                'sort_order' => 2,
                'is_active' => true
            ],
            [
                'name' => 'customers',
                'display_name' => 'Customers',
                'description' => 'Customer management permissions',
                'color' => '#28a745',
                'icon' => 'bx bx-group',
                'sort_order' => 3,
                'is_active' => true
            ],
            [
                'name' => 'inventory',
                'display_name' => 'Inventory',
                'description' => 'Inventory management permissions',
                'color' => '#17a2b8',
                'icon' => 'bx bx-package',
                'sort_order' => 4,
                'is_active' => true
            ]
        ];

        foreach ($groups as $groupData) {
            PermissionGroup::firstOrCreate([
                'name' => $groupData['name']
            ], $groupData);
        }
    }
}
