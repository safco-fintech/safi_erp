<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PermissionGroup;

class PermissionGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = [
            [
                'name' => 'dashboard',
                'display_name' => 'Dashboard',
                'description' => 'Permissions related to dashboard access and main overview',
                'color' => '#198754',
                'icon' => 'bx bx-home',
                'sort_order' => 1,
            ],
            [
                'name' => 'settings',
                'display_name' => 'Settings',
                'description' => 'Permissions related to system settings and configuration',
                'color' => '#6c757d',
                'icon' => 'bx bx-cog',
                'sort_order' => 2,
            ],
            [
                'name' => 'customers',
                'display_name' => 'Customers',
                'description' => 'Permissions related to customer management and profiles',
                'color' => '#28a745',
                'icon' => 'bx bx-group',
                'sort_order' => 3,
            ],
        ];

        foreach ($groups as $group) {
            PermissionGroup::firstOrCreate([
                'name' => $group['name']
            ], $group);
        }
    }
}
