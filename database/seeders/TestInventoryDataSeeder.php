<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Inventory\Category;
use App\Models\Inventory\Item;
use App\Models\Branch;
use App\Models\User;

class TestInventoryDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create a branch
        $branch = Branch::first();
        if (!$branch) {
            $branch = Branch::create([
                'name' => 'Main Branch',
                'address' => 'Test Address',
                'phone' => '123456789',
                'email' => 'test@example.com',
                'is_active' => true,
                'company_id' => 1,
                'created_by' => 1,
            ]);
        }

        // Get or create a user
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'company_id' => 1,
            ]);
        }

        // Create inventory categories
        $categories = [
            ['name' => 'Electronics', 'description' => 'Electronic items and gadgets'],
            ['name' => 'Office Supplies', 'description' => 'Office and stationery items'],
            ['name' => 'Beverages', 'description' => 'Drinks and beverages'],
        ];

        foreach ($categories as $categoryData) {
            $category = Category::firstOrCreate(
                ['name' => $categoryData['name'], 'branch_id' => $branch->id],
                array_merge($categoryData, [
                    'branch_id' => $branch->id,
                    'code' => strtoupper(substr($categoryData['name'], 0, 3)),
                    'is_active' => true,
                ])
            );

            // Create items for each category
            if ($category->name === 'Electronics') {
                $this->createElectronicsItems($category, $branch, $user);
            } elseif ($category->name === 'Office Supplies') {
                $this->createOfficeSuppliesItems($category, $branch, $user);
            } elseif ($category->name === 'Beverages') {
                $this->createBeverageItems($category, $branch, $user);
            }
        }

        $this->command->info('Test inventory data seeded successfully!');
    }

    private function createElectronicsItems($category, $branch, $user)
    {
        $items = [
            [
                'name' => 'Laptop',
                'code' => 'LAP001',
                'description' => 'High performance laptop',
                'unit_price' => 2500000.00, 
                'cost_price' => 2000000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 5,
                'current_stock' => 10,
            ],
            [
                'name' => 'Mouse',
                'code' => 'MOU001',
                'description' => 'Wireless mouse',
                'unit_price' => 15000.00,
                'cost_price' => 10000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 20,
                'current_stock' => 50,
            ],
            [
                'name' => 'Keyboard',
                'code' => 'KEY001',
                'description' => 'Mechanical keyboard',
                'unit_price' => 45000.00,
                'cost_price' => 30000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 10,
                'current_stock' => 25,
            ],
            [
                'name' => 'USB Flash Drive',
                'code' => 'USB001',
                'description' => '32GB USB flash drive',
                'unit_price' => 25000.00,
                'cost_price' => 15000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 30,
                'current_stock' => 75,
            ],
            [
                'name' => 'Monitor',
                'code' => 'MON001',
                'description' => '24-inch LED monitor',
                'unit_price' => 180000.00,
                'cost_price' => 140000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 8,
                'current_stock' => 15,
            ],
            [
                'name' => 'Headphones',
                'code' => 'HEAD001',
                'description' => 'Wireless Bluetooth headphones',
                'unit_price' => 35000.00,
                'cost_price' => 25000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 15,
                'current_stock' => 35,
            ],
            [
                'name' => 'Webcam',
                'code' => 'WEB001',
                'description' => 'HD webcam for video calls',
                'unit_price' => 28000.00,
                'cost_price' => 20000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 12,
                'current_stock' => 28,
            ],
        ];

        foreach ($items as $itemData) {
            Item::firstOrCreate(
                ['code' => $itemData['code']],
                array_merge($itemData, [
                    'branch_id' => $branch->id,
                    'category_id' => $category->id,
                    'is_active' => true,
                    'is_service' => false,
                ])
            );
        }
    }

    private function createOfficeSuppliesItems($category, $branch, $user)
    {
        $items = [
            [
                'name' => 'Notebook',
                'code' => 'NOTE001',
                'description' => 'A4 size notebook',
                'unit_price' => 2500.00,
                'cost_price' => 1800.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 50,
                'current_stock' => 100,
            ],
            [
                'name' => 'Pen',
                'code' => 'PEN001',
                'description' => 'Blue ballpoint pen',
                'unit_price' => 500.00,
                'cost_price' => 300.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 100,
                'current_stock' => 200,
            ],
            [
                'name' => 'Stapler',
                'code' => 'STAP001',
                'description' => 'Office stapler',
                'unit_price' => 8000.00,
                'cost_price' => 5500.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 10,
                'current_stock' => 30,
            ],
            [
                'name' => 'Paper A4',
                'code' => 'PAP001',
                'description' => 'A4 printing paper (500 sheets)',
                'unit_price' => 12000.00,
                'cost_price' => 8500.00,
                'unit_of_measure' => 'ream',
                'minimum_stock' => 20,
                'current_stock' => 50,
            ],
            [
                'name' => 'Calculator',
                'code' => 'CALC001',
                'description' => 'Scientific calculator',
                'unit_price' => 15000.00,
                'cost_price' => 11000.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 15,
                'current_stock' => 40,
            ],
            [
                'name' => 'File Folder',
                'code' => 'FILE001',
                'description' => 'Manila file folder',
                'unit_price' => 800.00,
                'cost_price' => 500.00,
                'unit_of_measure' => 'piece',
                'minimum_stock' => 80,
                'current_stock' => 150,
            ],
            [
                'name' => 'Sticky Notes',
                'code' => 'STICK001',
                'description' => 'Post-it notes (100 sheets)',
                'unit_price' => 1200.00,
                'cost_price' => 800.00,
                'unit_of_measure' => 'pack',
                'minimum_stock' => 40,
                'current_stock' => 90,
            ],
        ];

        foreach ($items as $itemData) {
            Item::firstOrCreate(
                ['code' => $itemData['code']],
                array_merge($itemData, [
                    'branch_id' => $branch->id,
                    'category_id' => $category->id,
                    'is_active' => true,
                    'is_service' => false,
                ])
            );
        }
    }

    private function createBeverageItems($category, $branch, $user)
    {
        $items = [
            [
                'name' => 'Coffee',
                'code' => 'COF001',
                'description' => 'Premium coffee beans (1kg)',
                'unit_price' => 8000.00,
                'cost_price' => 5500.00,
                'unit_of_measure' => 'kg',
                'minimum_stock' => 20,
                'current_stock' => 50,
            ],
            [
                'name' => 'Tea',
                'code' => 'TEA001',
                'description' => 'Black tea leaves (500g)',
                'unit_price' => 3500.00,
                'cost_price' => 2500.00,
                'unit_of_measure' => 'packet',
                'minimum_stock' => 15,
                'current_stock' => 40,
            ],
            [
                'name' => 'Juice',
                'code' => 'JUI001',
                'description' => 'Orange juice 1L',
                'unit_price' => 2500.00,
                'cost_price' => 1800.00,
                'unit_of_measure' => 'bottle',
                'minimum_stock' => 30,
                'current_stock' => 80,
            ],
            [
                'name' => 'Soda',
                'code' => 'SODA001',
                'description' => 'Coca Cola 500ml',
                'unit_price' => 1000.00,
                'cost_price' => 700.00,
                'unit_of_measure' => 'bottle',
                'minimum_stock' => 50,
                'current_stock' => 120,
            ],
            [
                'name' => 'Water',
                'code' => 'WAT001',
                'description' => 'Mineral water 500ml',
                'unit_price' => 500.00,
                'cost_price' => 300.00,
                'unit_of_measure' => 'bottle',
                'minimum_stock' => 100,
                'current_stock' => 200,
            ],
            [
                'name' => 'Milk',
                'code' => 'MILK001',
                'description' => 'Fresh milk 1L',
                'unit_price' => 1800.00,
                'cost_price' => 1200.00,
                'unit_of_measure' => 'bottle',
                'minimum_stock' => 25,
                'current_stock' => 60,
            ],
        ];

        foreach ($items as $itemData) {
            Item::firstOrCreate(
                ['code' => $itemData['code']],
                array_merge($itemData, [
                    'branch_id' => $branch->id,
                    'category_id' => $category->id,
                    'is_active' => true,
                    'is_service' => false,
                ])
            );
        }
    }
}
