<?php

namespace Database\Seeders;

use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Contracts\Permission;

class DatabaseSeeder extends Seeder
{
  /**
   * Seed the application's database.
   */
  public function run(): void
  {
    // User::factory(10)->create();

    $this->call([
      CompanySeeder::class,
      BranchSeeder::class,
      UserSeeder::class,
      RolePermissionSeeder::class,
      PermissionGroupsSeeder::class,
      MenuSeeder::class,
      AccountClassSeeder::class,
      AccountGroupSeeder::class,
      ChartAccountSeeder::class,
      CashFlowCategorySeeder::class,
      EquityCategorySeeder::class,
      SupplierSeeder::class,
      InventorySettingsSeeder::class,
      BankAccountSeeder::class,
      TestInventoryDataSeeder::class,
    ]);
  }
}
