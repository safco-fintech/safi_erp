<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $chartAccounts = [
            // ASSETS - Current Assets (Group ID: 1)
            ['id' => 1, 'account_class_group_id' => 1, 'account_code' => '1001', 'account_name' => 'Cash on Hand', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 2, 'account_class_group_id' => 1, 'account_code' => '1002', 'account_name' => 'Petty Cash', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 3, 'account_class_group_id' => 1, 'account_code' => '1003', 'account_name' => 'Bank Account - Main', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 4, 'account_class_group_id' => 1, 'account_code' => '1004', 'account_name' => 'Bank Account - Savings', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 5, 'account_class_group_id' => 1, 'account_code' => '1005', 'account_name' => 'Bank Account - Fixed Deposit', 'has_cash_flow' => 1, 'has_equity' => 0],
            
            // ASSETS - Non Current Assets (Group ID: 2)
            ['id' => 6, 'account_class_group_id' => 2, 'account_code' => '1101', 'account_name' => 'Trade Receivables', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 7, 'account_class_group_id' => 2, 'account_code' => '1102', 'account_name' => 'Other Receivables', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 8, 'account_class_group_id' => 2, 'account_code' => '1103', 'account_name' => 'Employee Advances', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 9, 'account_class_group_id' => 1, 'account_code' => '1104', 'account_name' => 'Corporate Tax Receivables', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 12, 'account_class_group_id' => 1, 'account_code' => '1301', 'account_name' => 'Prepaid Expenses', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 13, 'account_class_group_id' => 5, 'account_code' => '1302', 'account_name' => 'Prepaid Insurance', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 14, 'account_class_group_id' => 5, 'account_code' => '2303', 'account_name' => 'Prepaid Rent Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // LIABILITIES - Current Liabilities (Group ID: 5)
            ['id' => 28, 'account_class_group_id' => 5, 'account_code' => '2001', 'account_name' => 'Cash Deposits', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 30, 'account_class_group_id' => 5, 'account_code' => '2101', 'account_name' => 'Trade Payables', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 31, 'account_class_group_id' => 5, 'account_code' => '2102', 'account_name' => 'Other Accrued Liabilities', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 32, 'account_class_group_id' => 5, 'account_code' => '2103', 'account_name' => 'Accrued Salaries', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 34, 'account_class_group_id' => 5, 'account_code' => '2105', 'account_name' => 'Accrued Utilities', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 35, 'account_class_group_id' => 5, 'account_code' => '2106', 'account_name' => 'Corporate Tax Payable', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 36, 'account_class_group_id' => 5, 'account_code' => '2107', 'account_name' => 'VAT Account', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 37, 'account_class_group_id' => 5, 'account_code' => '2108', 'account_name' => 'Withholding Tax Payable', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 38, 'account_class_group_id' => 5, 'account_code' => '2109', 'account_name' => 'Social Security Payable', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // EQUITY - Other Equity (Group ID: 9)
            ['id' => 41, 'account_class_group_id' => 9, 'account_code' => '3001', 'account_name' => 'Retained Earnings', 'has_cash_flow' => 0, 'has_equity' => 1],
            ['id' => 42, 'account_class_group_id' => 9, 'account_code' => '3002', 'account_name' => 'Current Year Earnings', 'has_cash_flow' => 0, 'has_equity' => 1],
            
            // EQUITY - Share Capital (Group ID: 7)
            ['id' => 43, 'account_class_group_id' => 7, 'account_code' => '3101', 'account_name' => 'Owner\'s Capital', 'has_cash_flow' => 0, 'has_equity' => 1],
            ['id' => 45, 'account_class_group_id' => 9, 'account_code' => '3103', 'account_name' => 'Additional Paid-in Capital', 'has_cash_flow' => 0, 'has_equity' => 1],
            
            // REVENUE - Interest Income (Group ID: 12)
            ['id' => 46, 'account_class_group_id' => 12, 'account_code' => '4001', 'account_name' => 'Interest Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 47, 'account_class_group_id' => 12, 'account_code' => '4002', 'account_name' => 'Bank Interest', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 48, 'account_class_group_id' => 12, 'account_code' => '4003', 'account_name' => 'Investment Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // REVENUE - Other Income (Group ID: 11)
            ['id' => 49, 'account_class_group_id' => 11, 'account_code' => '4101', 'account_name' => 'Other Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 50, 'account_class_group_id' => 11, 'account_code' => '4102', 'account_name' => 'Gain on Sale of Assets', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 51, 'account_class_group_id' => 11, 'account_code' => '4103', 'account_name' => 'Foreign Exchange Gain', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 52, 'account_class_group_id' => 11, 'account_code' => '4104', 'account_name' => 'Discount Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 100, 'account_class_group_id' => 11, 'account_code' => '4105', 'account_name' => 'Penalty Income', 'has_cash_flow' => 0, 'has_equity' => 0],

            // REVENUE - Sales Revenue (Group ID: 10)
            ['id' => 53, 'account_class_group_id' => 10, 'account_code' => '4201', 'account_name' => 'Sales Revenue', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 54, 'account_class_group_id' => 13, 'account_code' => '4202', 'account_name' => 'Service Revenue', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 55, 'account_class_group_id' => 11, 'account_code' => '4203', 'account_name' => 'Commission Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 56, 'account_class_group_id' => 11, 'account_code' => '4204', 'account_name' => 'Rental Income', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // EXPENSES - Administrative Expenses (Group ID: 15)
            ['id' => 57, 'account_class_group_id' => 15, 'account_code' => '5001', 'account_name' => 'Allowance for Doubtful Accounts', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 58, 'account_class_group_id' => 15, 'account_code' => '5101', 'account_name' => 'Salaries and Wages', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 59, 'account_class_group_id' => 15, 'account_code' => '5102', 'account_name' => 'Rent Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 60, 'account_class_group_id' => 15, 'account_code' => '5103', 'account_name' => 'Utilities Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 61, 'account_class_group_id' => 15, 'account_code' => '5104', 'account_name' => 'Insurance Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 62, 'account_class_group_id' => 15, 'account_code' => '5105', 'account_name' => 'Maintenance Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 63, 'account_class_group_id' => 15, 'account_code' => '5106', 'account_name' => 'Office Supplies', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 64, 'account_class_group_id' => 15, 'account_code' => '5107', 'account_name' => 'Telephone Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 65, 'account_class_group_id' => 15, 'account_code' => '5108', 'account_name' => 'Internet Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 66, 'account_class_group_id' => 15, 'account_code' => '5109', 'account_name' => 'Transportation Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 67, 'account_class_group_id' => 15, 'account_code' => '5110', 'account_name' => 'Meals and Entertainment', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 68, 'account_class_group_id' => 15, 'account_code' => '5201', 'account_name' => 'Professional Fees', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 69, 'account_class_group_id' => 15, 'account_code' => '5202', 'account_name' => 'Legal Fees', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 70, 'account_class_group_id' => 15, 'account_code' => '5203', 'account_name' => 'Accounting Fees', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 71, 'account_class_group_id' => 15, 'account_code' => '5204', 'account_name' => 'Audit Fees', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 72, 'account_class_group_id' => 16, 'account_code' => '5205', 'account_name' => 'Bank Charges', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 73, 'account_class_group_id' => 15, 'account_code' => '5206', 'account_name' => 'Depreciation Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 74, 'account_class_group_id' => 15, 'account_code' => '5207', 'account_name' => 'Amortization Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // EXPENSES - Financial Expenses (Group ID: 16)
            ['id' => 166, 'account_class_group_id' => 16, 'account_code' => '5301', 'account_name' => 'Interest Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 168, 'account_class_group_id' => 16, 'account_code' => '5303', 'account_name' => 'Foreign Exchange Loss', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 169, 'account_class_group_id' => 16, 'account_code' => '5304', 'account_name' => 'Loss on Sale of Assets', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 170, 'account_class_group_id' => 15, 'account_code' => '5305', 'account_name' => 'Bad Debt Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 171, 'account_class_group_id' => 14, 'account_code' => '5306', 'account_name' => 'Withholding Tax Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 172, 'account_class_group_id' => 13, 'account_code' => '5307', 'account_name' => 'Discount Expense', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // EXPENSES - Cost of Goods Sold (Group ID: 13)
            ['id' => 173, 'account_class_group_id' => 13, 'account_code' => '5501', 'account_name' => 'Cost of Goods Sold', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 174, 'account_class_group_id' => 13, 'account_code' => '5502', 'account_name' => 'Direct Labor', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 175, 'account_class_group_id' => 13, 'account_code' => '5503', 'account_name' => 'Direct Materials', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 176, 'account_class_group_id' => 13, 'account_code' => '5504', 'account_name' => 'Manufacturing Overhead', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 178, 'account_class_group_id' => 13, 'account_code' => '5506', 'account_name' => 'Freight and Carriage In', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 179, 'account_class_group_id' => 13, 'account_code' => '5507', 'account_name' => 'Import Duties and Taxes', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 181, 'account_class_group_id' => 13, 'account_code' => '5509', 'account_name' => 'Inventory Write-off', 'has_cash_flow' => 0, 'has_equity' => 0],
            ['id' => 182, 'account_class_group_id' => 13, 'account_code' => '5510', 'account_name' => 'Inventory Obsolescence', 'has_cash_flow' => 0, 'has_equity' => 0],
            
            // ASSETS - Current Assets (Inventory) (Group ID: 1)
            ['id' => 183, 'account_class_group_id' => 1, 'account_code' => '1160', 'account_name' => 'Finished Goods Inventory', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 184, 'account_class_group_id' => 1, 'account_code' => '1165', 'account_name' => 'Raw Materials Inventory', 'has_cash_flow' => 1, 'has_equity' => 0],
            ['id' => 185, 'account_class_group_id' => 1, 'account_code' => '1170', 'account_name' => 'Merchandise Inventory', 'has_cash_flow' => 1, 'has_equity' => 0],
        ];

        foreach ($chartAccounts as $account) {
            DB::table('chart_accounts')->insertOrIgnore([
                'id' => $account['id'],
                'account_class_group_id' => $account['account_class_group_id'],
                'account_code' => $account['account_code'],
                'account_name' => $account['account_name'],
                'has_cash_flow' => $account['has_cash_flow'],
                'has_equity' => $account['has_equity'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
