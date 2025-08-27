<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\SystemSetting;
use App\Models\ChartAccount;

class InventorySettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the default company ID
        $companyId = 1;

        // Get account IDs for default settings
        $inventoryAccount = ChartAccount::where('account_name', 'Merchandise Inventory')->first();
        $salesAccount = ChartAccount::where('account_name', 'Sales Revenue')->first();
        $costAccount = ChartAccount::where('account_name', 'Cost of Goods Sold')->first();
        $openingBalanceAccount = ChartAccount::where('account_name', 'Retained Earnings')->first();
        $vatAccount = ChartAccount::where('account_name', 'VAT Payable')->first();
        $withholdingTaxAccount = ChartAccount::where('account_name', 'Withholding Tax Payable')->first();
        $withholdingTaxExpenseAccount = ChartAccount::where('account_name', 'Withholding Tax Expense')->first();
        $purchasePayableAccount = ChartAccount::where('account_name', 'Accounts Payable')->first();
        $discountAccount = ChartAccount::where('account_name', 'Discount Expense')->first();
        $discountIncomeAccount = ChartAccount::where('account_name', 'Discount Income')->first();

        // Define inventory settings with proper default account mappings
        $inventorySettings = [
            'inventory_low_stock_threshold' => [
                'value' => 10,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Low Stock Threshold',
                'description' => 'Threshold for low stock alerts'
            ],
            'inventory_auto_reorder_point' => [
                'value' => 5,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Auto Reorder Point',
                'description' => 'Automatic reorder point for inventory'
            ],
            'inventory_default_unit' => [
                'value' => 'pieces',
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Default Unit',
                'description' => 'Default unit of measure for inventory items'
            ],
            'inventory_cost_method' => [
                'value' => 'fifo',
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Cost Method',
                'description' => 'Inventory valuation method (FIFO or Weighted Average)'
            ],
            'inventory_barcode_prefix' => [
                'value' => 'INV',
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Barcode Prefix',
                'description' => 'Prefix for auto-generated barcodes'
            ],
            'inventory_enable_batch_tracking' => [
                'value' => true,
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Batch Tracking',
                'description' => 'Enable batch/lot tracking for inventory'
            ],
            'inventory_enable_expiry_tracking' => [
                'value' => true,
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Expiry Tracking',
                'description' => 'Enable expiry date tracking for inventory'
            ],
            'inventory_enable_serial_tracking' => [
                'value' => false,
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Serial Tracking',
                'description' => 'Enable serial number tracking for inventory'
            ],
            'inventory_default_location' => [
                'value' => 'Main Warehouse',
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Default Location',
                'description' => 'Default storage location for inventory items'
            ],
            // Default Inventory Account - Asset account for inventory valuation
            'inventory_default_inventory_account' => [
                'value' => $inventoryAccount ? $inventoryAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Inventory Account',
                'description' => 'Default chart account for inventory asset valuation'
            ],
            // Default Sales Account - Revenue account for sales transactions
            'inventory_default_sales_account' => [
                'value' => $salesAccount ? $salesAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Sales Account',
                'description' => 'Default chart account for sales revenue'
            ],
            // Default Cost Account - Expense account for cost of goods sold
            'inventory_default_cost_account' => [
                'value' => $costAccount ? $costAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Cost Account',
                'description' => 'Default chart account for cost of goods sold'
            ],
            // Default Opening Balance Account - Equity account for opening stock
            'inventory_default_opening_balance_account' => [
                'value' => $openingBalanceAccount ? $openingBalanceAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Opening Balance Account',
                'description' => 'Default chart account for opening stock (Retained Earnings)'
            ],
            // Default VAT Account - Liability account for VAT tracking
            'inventory_default_vat_account' => [
                'value' => $vatAccount ? $vatAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default VAT Account',
                'description' => 'Default chart account for VAT liability tracking'
            ],
            // Default Withholding Tax Account - Liability account for withholding tax
            'inventory_default_withholding_tax_account' => [
                'value' => $withholdingTaxAccount ? $withholdingTaxAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Account',
                'description' => 'Default chart account for withholding tax liability tracking'
            ],
            // Default Withholding Tax Expense Account - Expense account for withholding tax
            'inventory_default_withholding_tax_expense_account' => [
                'value' => $withholdingTaxExpenseAccount ? $withholdingTaxExpenseAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Expense Account',
                'description' => 'Default chart account for withholding tax expense tracking'
            ],
            // Default Purchase Payable Account - Liability account for purchase payables
            'inventory_default_purchase_payable_account' => [
                'value' => $purchasePayableAccount ? $purchasePayableAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Purchase Payable Account',
                'description' => 'Default chart account for purchase payable tracking'
            ],
            // Default Discount Account - Expense account for discounts given
            'inventory_default_discount_account' => [
                'value' => $discountAccount ? $discountAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Discount Account',
                'description' => 'Default chart account for discount expense tracking'
            ],
            // Default Discount Income Account - Revenue account for discounts received
            'inventory_default_discount_income_account' => [
                'value' => $discountIncomeAccount ? $discountIncomeAccount->id : null,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Discount Income Account',
                'description' => 'Default chart account for discount income tracking'
            ],
            'inventory_default_is_withholding_receivable' => [
                'value' => false,
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Type',
                'description' => 'Default withholding tax type (receivable/payable)'
            ],
        ];

        // Save or update each setting
        foreach ($inventorySettings as $key => $settingData) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                $settingData
            );
        }

        $this->command->info('Inventory settings seeded successfully!');
    }
} 