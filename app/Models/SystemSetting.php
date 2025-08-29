<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    use HasFactory,LogsActivity;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'is_public'
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    /**
     * Get a setting value by key
     */
    public static function getValue($key, $default = null)
    {
        $cacheKey = "system_setting_{$key}";
        
        return Cache::remember($cacheKey, 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            
            if (!$setting) {
                return $default;
            }

            return self::castValue($setting->value, $setting->type);
        });
    }

    /**
     * Set a setting value
     */
    public static function setValue($key, $value, $type = 'string', $group = 'general', $label = null, $description = null)
    {
        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
                'label' => $label ?? ucwords(str_replace('_', ' ', $key)),
                'description' => $description
            ]
        );

        // Clear cache
        Cache::forget("system_setting_{$key}");
        
        return $setting;
    }

    /**
     * Get all settings by group
     */
    public static function getByGroup($group)
    {
        return self::where('group', $group)->get();
    }

    /**
     * Get all settings as key-value pairs
     */
    public static function getAllAsArray()
    {
        return Cache::remember('all_system_settings', 3600, function () {
            $settings = self::all();
            $result = [];
            
            foreach ($settings as $setting) {
                $result[$setting->key] = self::castValue($setting->value, $setting->type);
            }
            
            return $result;
        });
    }

    /**
     * Cast value based on type
     */
    private static function castValue($value, $type)
    {
        if ($value === null) {
            return null;
        }

        switch ($type) {
            case 'boolean':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'integer':
                return (int) $value;
            case 'json':
                return json_decode($value, true);
            case 'array':
                return explode(',', $value);
            default:
                return $value;
        }
    }

    /**
     * Clear all settings cache
     */
    public static function clearCache()
    {
        Cache::forget('all_system_settings');
        
        $settings = self::all();
        foreach ($settings as $setting) {
            Cache::forget("system_setting_{$setting->key}");
        }
    }

    /**
     * Initialize default settings
     */
    public static function initializeDefaults()
    {
        $defaults = [
            // General Settings
            'app_name' => ['value' => 'SmartFinance', 'type' => 'string', 'group' => 'general', 'label' => 'Application Name'],
            'app_url' => ['value' => config('app.url'), 'type' => 'string', 'group' => 'general', 'label' => 'Application URL'],
            'timezone' => ['value' => 'Africa/Dar_es_Salaam', 'type' => 'string', 'group' => 'general', 'label' => 'Timezone'],
            'locale' => ['value' => config('app.locale'), 'type' => 'string', 'group' => 'general', 'label' => 'Default Language'],
            'date_format' => ['value' => 'Y-m-d', 'type' => 'string', 'group' => 'general', 'label' => 'Date Format'],
            'time_format' => ['value' => 'H:i:s', 'type' => 'string', 'group' => 'general', 'label' => 'Time Format'],
            'currency' => ['value' => 'TZS', 'type' => 'string', 'group' => 'general', 'label' => 'Default Currency'],
            'currency_symbol' => ['value' => 'TSh', 'type' => 'string', 'group' => 'general', 'label' => 'Currency Symbol'],
            'locale' => ['value' => 'sw', 'type' => 'string', 'group' => 'general', 'label' => 'Default Language'],
            
            // Email Settings
            'mail_driver' => ['value' => config('mail.default'), 'type' => 'string', 'group' => 'email', 'label' => 'Mail Driver'],
            'mail_host' => ['value' => config('mail.mailers.smtp.host'), 'type' => 'string', 'group' => 'email', 'label' => 'SMTP Host'],
            'mail_port' => ['value' => config('mail.mailers.smtp.port'), 'type' => 'integer', 'group' => 'email', 'label' => 'SMTP Port'],
            'mail_username' => ['value' => config('mail.mailers.smtp.username'), 'type' => 'string', 'group' => 'email', 'label' => 'SMTP Username'],
            'mail_password' => ['value' => config('mail.mailers.smtp.password'), 'type' => 'string', 'group' => 'email', 'label' => 'SMTP Password'],
            'mail_encryption' => ['value' => config('mail.mailers.smtp.encryption'), 'type' => 'string', 'group' => 'email', 'label' => 'SMTP Encryption'],
            'mail_from_address' => ['value' => config('mail.from.address'), 'type' => 'string', 'group' => 'email', 'label' => 'From Email Address'],
            'mail_from_name' => ['value' => config('mail.from.name'), 'type' => 'string', 'group' => 'email', 'label' => 'From Name'],
            
            // Security Settings
            'session_lifetime' => ['value' => config('session.lifetime'), 'type' => 'integer', 'group' => 'security', 'label' => 'Session Lifetime (minutes)'],
            'password_min_length' => ['value' => 8, 'type' => 'integer', 'group' => 'security', 'label' => 'Minimum Password Length'],
            'password_require_special' => ['value' => true, 'type' => 'boolean', 'group' => 'security', 'label' => 'Require Special Characters'],
            'password_require_numbers' => ['value' => true, 'type' => 'boolean', 'group' => 'security', 'label' => 'Require Numbers'],
            'password_require_uppercase' => ['value' => true, 'type' => 'boolean', 'group' => 'security', 'label' => 'Require Uppercase Letters'],
            'login_attempts_limit' => ['value' => 5, 'type' => 'integer', 'group' => 'security', 'label' => 'Login Attempts Limit'],
            'lockout_duration' => ['value' => 15, 'type' => 'integer', 'group' => 'security', 'label' => 'Lockout Duration (minutes)'],
            'two_factor_enabled' => ['value' => false, 'type' => 'boolean', 'group' => 'security', 'label' => 'Enable Two-Factor Authentication'],
            
            // Backup Settings
            'backup_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'backup', 'label' => 'Enable Automatic Backups'],
            'backup_frequency' => ['value' => 'daily', 'type' => 'string', 'group' => 'backup', 'label' => 'Backup Frequency'],
            'backup_retention_days' => ['value' => 30, 'type' => 'integer', 'group' => 'backup', 'label' => 'Backup Retention (days)'],
            'backup_include_files' => ['value' => true, 'type' => 'boolean', 'group' => 'backup', 'label' => 'Include Files in Backup'],
            'backup_compression' => ['value' => true, 'type' => 'boolean', 'group' => 'backup', 'label' => 'Compress Backups'],
            
            // Maintenance Settings
            'maintenance_mode' => ['value' => false, 'type' => 'boolean', 'group' => 'maintenance', 'label' => 'Maintenance Mode'],
            'maintenance_message' => ['value' => 'System is under maintenance. Please try again later.', 'type' => 'string', 'group' => 'maintenance', 'label' => 'Maintenance Message'],
            'debug_mode' => ['value' => config('app.debug'), 'type' => 'boolean', 'group' => 'maintenance', 'label' => 'Debug Mode'],
            'log_level' => ['value' => config('logging.default'), 'type' => 'string', 'group' => 'maintenance', 'label' => 'Log Level'],
            
            // Microfinance Specific Settings
            'microfinance_default_interest_rate' => ['value' => 12.5, 'type' => 'string', 'group' => 'microfinance', 'label' => 'Default Interest Rate (%)'],
            'microfinance_processing_fee' => ['value' => 2.0, 'type' => 'string', 'group' => 'microfinance', 'label' => 'Processing Fee (%)'],

            // Inventory Specific Settings
            'inventory_low_stock_threshold' => ['value' => 10, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Low Stock Threshold'],
            'inventory_auto_reorder_point' => ['value' => 5, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Auto Reorder Point'],
            'inventory_default_unit' => ['value' => 'pieces', 'type' => 'string', 'group' => 'inventory', 'label' => 'Default Unit'],
            'inventory_cost_method' => ['value' => 'fifo', 'type' => 'string', 'group' => 'inventory', 'label' => 'Cost Method'],
            'inventory_barcode_prefix' => ['value' => 'INV', 'type' => 'string', 'group' => 'inventory', 'label' => 'Barcode Prefix'],
            'inventory_enable_batch_tracking' => ['value' => true, 'type' => 'boolean', 'group' => 'inventory', 'label' => 'Enable Batch Tracking'],
            'inventory_enable_expiry_tracking' => ['value' => true, 'type' => 'boolean', 'group' => 'inventory', 'label' => 'Enable Expiry Tracking'],
            'inventory_enable_serial_tracking' => ['value' => false, 'type' => 'boolean', 'group' => 'inventory', 'label' => 'Enable Serial Tracking'],
            'inventory_default_location' => ['value' => 'Main Warehouse', 'type' => 'string', 'group' => 'inventory', 'label' => 'Default Location'],
            'inventory_default_inventory_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Inventory Account (Asset)'],
            'inventory_default_sales_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Sales Account (Revenue)'],
            'inventory_default_cost_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Cost Account (COGS)'],
            'inventory_default_opening_balance_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Opening Balance Account (Retained Earnings)'],
            'inventory_default_vat_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default VAT Account (Liability)'],
            'inventory_default_withholding_tax_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Withholding Tax Account (Liability)'],
            'inventory_default_withholding_tax_expense_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Withholding Tax Expense Account (Expense)'],
            'inventory_default_purchase_payable_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Purchase Payable Account (Liability)'],
            'inventory_default_discount_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Discount Account (Expense)'],
            'inventory_default_discount_income_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Discount Income Account (Revenue)'],
            'inventory_default_is_withholding_receivable' => ['value' => false, 'type' => 'boolean', 'group' => 'inventory', 'label' => 'Default Withholding Tax Type'],
            'inventory_default_early_payment_discount_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Early Payment Discount Account (Expense)'],
            'inventory_default_late_payment_fees_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Late Payment Fees Account (Revenue)'],
            'inventory_default_receivable_account' => ['value' => null, 'type' => 'integer', 'group' => 'inventory', 'label' => 'Default Accounts Receivable Account (Asset)'],

            // Purchases Settings - Core Configuration
            'purchases_approval_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Purchases Approval'],
            'purchases_require_budget_validation' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Budget Validation'],
            'purchases_auto_generate_numbers' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Generate PR/PO Numbers'],
            'purchases_pr_prefix' => ['value' => 'PR', 'type' => 'string', 'group' => 'purchases', 'label' => 'PR Number Prefix'],
            'purchases_po_prefix' => ['value' => 'PO', 'type' => 'string', 'group' => 'purchases', 'label' => 'PO Number Prefix'],
            'purchases_grn_prefix' => ['value' => 'GRN', 'type' => 'string', 'group' => 'purchases', 'label' => 'GRN Number Prefix'],
            'purchases_approval_levels' => ['value' => json_encode([]), 'type' => 'json', 'group' => 'purchases', 'label' => 'Approval Levels'],
            'purchases_sequential_approval' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Sequential Multi-Level Approval'],
            
            // Purchases Settings - Budget & Validation
            'purchases_budget_check_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Budget Checking'],
            'purchases_budget_threshold' => ['value' => 1000000, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Budget Threshold (TZS)'],
            'purchases_direct_purchase_threshold' => ['value' => 100000, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Direct Purchase Threshold (TZS)'],
            'purchases_allow_budget_override' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Allow Budget Override'],
            'purchases_require_cost_center' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Cost Center'],
            'purchases_require_department' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Department'],
            
            // Purchases Settings - RFQ & Quotation
            'purchases_rfq_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable RFQ Process'],
            'purchases_rfq_prefix' => ['value' => 'RFQ', 'type' => 'string', 'group' => 'purchases', 'label' => 'RFQ Number Prefix'],
            'purchases_min_suppliers_rfq' => ['value' => 3, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Minimum Suppliers for RFQ'],
            'purchases_max_suppliers_rfq' => ['value' => 10, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Maximum Suppliers for RFQ'],
            'purchases_rfq_validity_days' => ['value' => 30, 'type' => 'integer', 'group' => 'purchases', 'label' => 'RFQ Validity (Days)'],
            'purchases_auto_send_rfq_email' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Send RFQ Emails'],
            'purchases_quotation_evaluation_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Quotation Evaluation'],
            'purchases_quotation_scoring_method' => ['value' => 'weighted', 'type' => 'string', 'group' => 'purchases', 'label' => 'Quotation Scoring Method'],
            'purchases_auto_award_lowest_price' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Award to Lowest Price'],
            
            // Purchases Settings - Tender Management
            'purchases_tender_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Tender Management'],
            'purchases_tender_prefix' => ['value' => 'TDR', 'type' => 'string', 'group' => 'purchases', 'label' => 'Tender Number Prefix'],
            'purchases_tender_threshold' => ['value' => 5000000, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Tender Threshold (TZS)'],
            'purchases_tender_evaluation_methods' => ['value' => json_encode(['meat', 'qcbs', 'lowest_price', 'lowest_evaluated_cost']), 'type' => 'json', 'group' => 'purchases', 'label' => 'Available Evaluation Methods'],
            'purchases_tender_default_method' => ['value' => 'meat', 'type' => 'string', 'group' => 'purchases', 'label' => 'Default Evaluation Method'],
            'purchases_tender_two_envelope' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Two-Envelope System'],
            'purchases_tender_blind_evaluation' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Blind Evaluation'],
            'purchases_tender_committee_required' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Evaluation Committee'],
            'purchases_tender_min_committee_size' => ['value' => 3, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Minimum Committee Size'],
            'purchases_tender_quorum_percentage' => ['value' => 75, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Committee Quorum (%)'],
            'purchases_tender_consensus_required' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Consensus for Award'],
            'purchases_tender_consensus_threshold' => ['value' => 80, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Consensus Threshold (%)'],
            
            // Purchases Settings - Goods Receipt & Quality Control
            'purchases_grn_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Goods Receipt Notes'],
            'purchases_quality_control_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Quality Control'],
            'purchases_quality_check_required' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Quality Check'],
            'purchases_auto_update_inventory' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Update Inventory on Receipt'],
            'purchases_require_warehouse' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Warehouse Assignment'],
            'purchases_allow_partial_receipt' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Allow Partial Receipts'],
            'purchases_auto_close_po_on_complete' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Close PO on Complete Receipt'],
            
            // Purchases Settings - Invoice & Payment
            'purchases_invoice_matching_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Invoice Matching'],
            'purchases_three_way_matching' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Three-Way Matching'],
            'purchases_allow_price_variance' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Allow Price Variance'],
            'purchases_price_variance_limit' => ['value' => 10, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Price Variance Limit (%)'],
            'purchases_allow_quantity_variance' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Allow Quantity Variance'],
            'purchases_quantity_variance_limit' => ['value' => 5, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Quantity Variance Limit (%)'],
            'purchases_auto_post_to_accounting' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Auto Post to Accounting'],
            'purchases_payment_approval_required' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Payment Approval'],
            
            // Purchases Settings - Notifications & Workflow
            'purchases_email_notifications' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Email Notifications'],
            'purchases_sms_notifications' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable SMS Notifications'],
            'purchases_in_app_notifications' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable In-App Notifications'],
            'purchases_auto_escalation_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Auto Escalation'],
            'purchases_escalation_days' => ['value' => 3, 'type' => 'integer', 'group' => 'purchases', 'label' => 'Escalation After (Days)'],
            'purchases_reminder_frequency' => ['value' => 'daily', 'type' => 'string', 'group' => 'purchases', 'label' => 'Reminder Frequency'],
            
            // Purchases Settings - Security & Audit
            'purchases_audit_trail_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Audit Trail'],
            'purchases_encrypt_bid_data' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Encrypt Bid Data'],
            'purchases_require_digital_signature' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Digital Signatures'],
            'purchases_conflict_of_interest_check' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Conflict of Interest Check'],
            'purchases_tamper_evidence_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Tamper Evidence'],
            
            // Purchases Settings - Supplier Management
            'purchases_supplier_portal_enabled' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Supplier Portal'],
            'purchases_supplier_registration_enabled' => ['value' => false, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Allow Supplier Self-Registration'],
            'purchases_supplier_verification_required' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Require Supplier Verification'],
            'purchases_supplier_performance_tracking' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Supplier Performance Tracking'],
            'purchases_supplier_blacklist_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Supplier Blacklist'],
            
            // Purchases Settings - Reporting & Analytics
            'purchases_reporting_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Purchase Reporting'],
            'purchases_dashboard_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Purchase Dashboard'],
            'purchases_analytics_enabled' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Purchase Analytics'],
            'purchases_kpi_tracking' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable KPI Tracking'],
            'purchases_cost_savings_tracking' => ['value' => true, 'type' => 'boolean', 'group' => 'purchases', 'label' => 'Enable Cost Savings Tracking'],
        ];

        foreach ($defaults as $key => $config) {
            self::setValue(
                $key,
                $config['value'],
                $config['type'],
                $config['group'],
                $config['label']
            );
        }
    }
}
