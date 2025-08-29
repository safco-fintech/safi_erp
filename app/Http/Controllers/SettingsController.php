<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Backup;
use App\Models\ChartAccount;
use App\Services\BackupService;
use App\Services\AiAssistantService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Vinkla\Hashids\Facades\Hashids;
use Spatie\Permission\Models\Role;
use App\Models\User;

class SettingsController extends Controller
{
    public function __construct()
    {
        // Middleware is applied in routes/web.php
    }

    public function index()
    {
        $company = Company::find(current_company_id());
        $branches = Branch::forCompany()->active()->get();

        return view('settings.index', compact('company', 'branches'));
    }

    public function companySettings()
    {
        $company = Company::find(current_company_id());

        return view('settings.company', compact('company'));
    }

    public function updateCompanySettings(Request $request)
    {
        $company = Company::find(current_company_id());

        // Custom validation for email to handle existing email
        $emailRules = 'required|email';
        if ($request->email !== $company->email) {
            $emailRules .= '|unique:companies,email,' . $company->id . ',id';
        }

        // Custom validation for license_number to handle existing license
        $licenseRules = 'required|string';
        if ($request->license_number !== $company->license_number) {
            $licenseRules .= '|unique:companies,license_number,' . $company->id . ',id';
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => $emailRules,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'license_number' => $licenseRules,
            'registration_date' => 'required|date',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'bg_color' => 'nullable|string|max:7',
            'txt_color' => 'nullable|string|max:7',
        ]);

        $data = $request->except('logo');

        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($company->logo && Storage::disk('public')->exists($company->logo)) {
                Storage::disk('public')->delete($company->logo);
            }

            $logo = $request->file('logo');
            $logoName = 'company_' . $company->id . '_' . time() . '.' . $logo->getClientOriginalExtension();
            $logoPath = $logo->storeAs('uploads/companies', $logoName, 'public');
            $data['logo'] = $logoPath;
        }

        $company->update($data);

        return redirect()->route('settings.company')->with('success', 'Company settings updated successfully!');
    }

    public function branchSettings()
    {
        $branches = Branch::forCompany()->paginate(10);

        return view('settings.branches', compact('branches'));
    }

    public function createBranch()
    {
        return view('settings.branches.create');
    }

    public function storeBranch(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'branch_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:branches,email,NULL,id,company_id,' . current_company_id(),
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'location' => 'nullable|string',
            'manager_name' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $branch = Branch::create([
            'company_id' => current_company_id(),
            'name' => $request->name,
            'branch_name' => $request->branch_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'location' => $request->location,
            'manager_name' => $request->manager_name,
            'branch_id' => \Illuminate\Support\Str::uuid(),
            'status' => $request->status,
        ]);

        return redirect()->route('settings.branches')->with('success', 'Branch created successfully!');
    }

    public function editBranch(Branch $branch)
    {
        // Ensure branch belongs to current company
        if ($branch->company_id !== current_company_id()) {
            abort(403, 'Unauthorized access.');
        }

        return view('settings.branches.edit', compact('branch'));
    }

    public function updateBranch(Request $request, Branch $branch)
    {
        // Ensure branch belongs to current company
        if ($branch->company_id !== current_company_id()) {
            abort(403, 'Unauthorized access.');
        }

        // Custom validation for email to handle existing email
        $emailRules = 'nullable|email';
        if ($request->email !== $branch->email) {
            $emailRules .= '|unique:branches,email,' . $branch->id . ',id,company_id,' . current_company_id();
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'branch_name' => 'required|string|max:255',
            'email' => $emailRules,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'location' => 'nullable|string',
            'manager_name' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $branch->update($request->all());

        return redirect()->route('settings.branches')->with('success', 'Branch updated successfully!');
    }

    public function destroyBranch(Branch $branch)
    {
        // Ensure branch belongs to current company
        if ($branch->company_id !== current_company_id()) {
            abort(403, 'Unauthorized access.');
        }

        // Check if branch has users
        if ($branch->users()->count() > 0) {
            return redirect()->route('settings.branches')->with('error', 'Cannot delete branch with active users.');
        }

        $branch->delete();

        return redirect()->route('settings.branches')->with('success', 'Branch deleted successfully!');
    }

    public function userSettings()
    {
        $user = auth()->user();
        $user->load(['branch', 'company', 'roles']);

        return view('settings.user', compact('user'));
    }

    public function updateUserSettings(Request $request)
    {
        $user = auth()->user();

        // Custom validation for email to handle existing email
        $emailRules = 'nullable|email';
        if ($request->email !== $user->email) {
            $emailRules .= '|unique:users,email,' . $user->id . ',id,company_id,' . current_company_id();
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone,' . $user->id . ',id,company_id,' . current_company_id(),
            'email' => $emailRules,
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        // Verify current password if changing password
        if ($request->filled('new_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
        }

        $userData = [
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
        ];

        if ($request->filled('new_password')) {
            $userData['password'] = Hash::make($request->new_password);
        }

        $user->update($userData);

        return redirect()->route('settings.user')->with('success', 'User settings updated successfully!');
    }

    public function systemSettings()
    {
        // Check permissions for system configurations
        if (!auth()->user()->can('view system configurations') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to view system configurations.');
        }

        $groups = [
            'general' => 'General Settings',
            'email' => 'Email Configuration',
            'security' => 'Security Settings',
            'backup' => 'Backup Configuration',
            'maintenance' => 'Maintenance Settings',
            'microfinance' => 'Microfinance Settings'
        ];

        $groupIcons = [
            'general' => 'bx-cog',
            'email' => 'bx-envelope',
            'security' => 'bx-shield',
            'backup' => 'bx-data',
            'maintenance' => 'bx-wrench',
            'microfinance' => 'bx-money'
        ];

        $timezones = [
            'Africa/Dar_es_Salaam',
            'Africa/Nairobi',
            'Africa/Kampala',
            'Africa/Kigali',
            'Africa/Bujumbura',
            'UTC',
            'America/New_York',
            'America/Chicago',
            'America/Denver',
            'America/Los_Angeles',
            'Europe/London',
            'Europe/Paris',
            'Europe/Berlin',
            'Asia/Tokyo',
            'Asia/Shanghai',
            'Asia/Kolkata',
            'Australia/Sydney',
            'Africa/Cairo',
            'Africa/Lagos',
            'America/Sao_Paulo',
            'Pacific/Auckland'
        ];

        $settings = [];
        foreach ($groups as $groupKey => $groupName) {
            $settings[$groupKey] = \App\Models\SystemSetting::getByGroup($groupKey);
        }

        return view('settings.system', compact('groups', 'groupIcons', 'timezones', 'settings'));
    }

    public function updateSystemSettings(Request $request)
    {
        // Check permissions for editing system configurations
        if (!auth()->user()->can('edit system configurations') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to edit system configurations.');
        }

        $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
        ]);

        try {
            foreach ($request->settings as $key => $value) {
                $setting = \App\Models\SystemSetting::where('key', $key)->first();

                if ($setting) {
                    // Handle different input types
                    if ($setting->type === 'boolean') {
                        $value = $value === '1' || $value === 'true' || $value === 'on';
                    } elseif ($setting->type === 'integer') {
                        $value = (int) $value;
                    }

                    $setting->update(['value' => $value]);
                }
            }

            // Clear cache
            \App\Models\SystemSetting::clearCache();

            // Apply security settings to configuration
            $this->applySecuritySettings();

            return redirect()->route('settings.system')->with('success', 'System settings updated successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.system')->with('error', 'Failed to update settings: ' . $e->getMessage());
        }
    }

    /**
     * Apply security settings to Laravel configuration
     */
    private function applySecuritySettings()
    {
        $securityConfig = \App\Services\SystemSettingService::getSecurityConfig();
        
        // Apply session lifetime
        if (isset($securityConfig['session_lifetime'])) {
            config(['session.lifetime' => $securityConfig['session_lifetime']]);
        }
    }

    public function resetSystemSettings()
    {
        // Check permissions for managing system configurations
        if (!auth()->user()->can('manage system configurations') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to reset system configurations.');
        }

        try {
            \App\Models\SystemSetting::truncate();
            \App\Models\SystemSetting::initializeDefaults();

            return redirect()->route('settings.system')->with('success', 'System settings reset to defaults successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.system')->with('error', 'Failed to reset settings: ' . $e->getMessage());
        }
    }



    /**
     * Test email configuration
     */
    public function testEmailConfig()
    {
        try {
            $result = \App\Services\SystemSettingService::testEmailConfig();

            if ($result['success']) {
                return response()->json(['success' => true, 'message' => $result['message']]);
            } else {
                return response()->json(['success' => false, 'message' => $result['message']], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Email test failed: ' . $e->getMessage()], 500);
        }
    }

    public function backupSettings()
    {
        // Check permissions for backup settings
        if (!auth()->user()->can('view backup settings') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to view backup settings.');
        }

        $backupService = new BackupService();
        $backups = Backup::forCompany()->orderBy('created_at', 'desc')->paginate(10);
        $stats = $backupService->getBackupStats();

        return view('settings.backup', compact('backups', 'stats'));
    }

    public function createBackup(Request $request)
    {
        // Check permissions for creating backups
        if (!auth()->user()->can('create backup') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to create backups.');
        }

        $request->validate([
            'type' => 'required|in:database,files,full',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            $backupService = new BackupService();

            switch ($request->type) {
                case 'database':
                    $backup = $backupService->createDatabaseBackup($request->description);
                    break;
                case 'files':
                    $backup = $backupService->createFilesBackup($request->description);
                    break;
                case 'full':
                    $backup = $backupService->createFullBackup($request->description);
                    break;
                default:
                    throw new \Exception('Invalid backup type');
            }

            return redirect()->route('settings.backup')->with('success', ucfirst($request->type) . ' backup created successfully!');

        } catch (\Exception $e) {
            return redirect()->route('settings.backup')->with('error', 'Backup failed: ' . $e->getMessage());
        }
    }

    public function restoreBackup(Request $request)
    {
        // Check permissions for restoring backups
        if (!auth()->user()->can('restore backup') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to restore backups.');
        }

        $request->validate([
            'backup_id' => 'required|exists:backups,id',
        ]);

        try {
            $backup = Backup::forCompany()->findOrFail($request->backup_id);
            $backupService = new BackupService();

            $backupService->restoreBackup($backup);

            return redirect()->route('settings.backup')->with('success', 'Backup restored successfully!');

        } catch (\Exception $e) {
            return redirect()->route('settings.backup')->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    public function downloadBackup($hash_id)
    {
        // Check permissions for downloading backups
        if (!auth()->user()->can('view backup settings') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to download backups.');
        }

        // Decode hash ID to get backup ID
        $id = Hashids::decode($hash_id);
        if (empty($id)) {
            abort(404, 'Backup not found.');
        }

        $backup = Backup::forCompany()->find($id[0]);
        if (!$backup) {
            abort(404, 'Backup not found.');
        }

        $fullPath = storage_path('app/' . $backup->file_path);
        if (!file_exists($fullPath)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($fullPath, $backup->filename);
    }

    public function deleteBackup($hash_id)
    {
        // Check permissions for deleting backups
        if (!auth()->user()->can('delete backup') && 
            !auth()->user()->can('manage system settings') && 
            !auth()->user()->hasRole('admin')) {
            abort(403, 'You do not have permission to delete backups.');
        }

        // Decode hash ID to get backup ID
        $id = Hashids::decode($hash_id);
        if (empty($id)) {
            abort(404, 'Backup not found.');
        }

        $backup = Backup::forCompany()->find($id[0]);
        if (!$backup) {
            abort(404, 'Backup not found.');
        }

        try {
            $backup->deleteFile();
            $backup->delete();

            return redirect()->route('settings.backup')->with('success', 'Backup deleted successfully!');

        } catch (\Exception $e) {
            return redirect()->route('settings.backup')->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }

    public function cleanOldBackups(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);

        try {
            $backupService = new BackupService();
            $deletedCount = $backupService->cleanOldBackups($request->days);

            return redirect()->route('settings.backup')->with('success', "{$deletedCount} old backups cleaned successfully!");

        } catch (\Exception $e) {
            return redirect()->route('settings.backup')->with('error', 'Clean failed: ' . $e->getMessage());
        }
    }

    /**
     * AI Assistant Settings
     */
    public function aiAssistantSettings()
    {
        return view('settings.ai-assistant');
    }

    /**
     * Handle AI chat requests
     */
    public function aiChat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        try {
            $aiService = new AiAssistantService();
            $response = $aiService->processMessage($request->message);

            return response()->json([
                'success' => true,
                'response' => $response
            ]);

        } catch (\Exception $e) {
            \Log::error('AI Chat Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'AI processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Penalty Settings
     */
    public function penaltySettings()
    {
        return view('settings.penalty');
    }

    /**
     * Update Penalty Settings
     */
    public function updatePenaltySettings(Request $request)
    {
        $request->validate([
            'late_payment_penalty' => 'required|numeric|min:0|max:100',
            'penalty_grace_period' => 'required|integer|min:0|max:365',
            'penalty_calculation_method' => 'required|in:percentage,fixed',
            'penalty_currency' => 'required|string|max:10',
        ]);

        try {
            // Update penalty settings logic here
            // This would typically save to a settings table or config file

            return redirect()->route('settings.penalty')->with('success', 'Penalty settings updated successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.penalty')->with('error', 'Failed to update penalty settings: ' . $e->getMessage());
        }
    }

    /**
     * Fees Settings
     */
    public function feesSettings()
    {
        return view('settings.fees');
    }

    /**
     * Update Fees Settings
     */
    public function updateFeesSettings(Request $request)
    {
        $request->validate([
            'service_fee_percentage' => 'required|numeric|min:0|max:100',
            'transaction_fee' => 'required|numeric|min:0',
            'minimum_fee' => 'required|numeric|min:0',
            'maximum_fee' => 'required|numeric|min:0',
            'fee_currency' => 'required|string|max:10',
        ]);

        try {
            // Update fees settings logic here
            // This would typically save to a settings table or config file

            return redirect()->route('settings.fees')->with('success', 'Fees settings updated successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.fees')->with('error', 'Failed to update fees settings: ' . $e->getMessage());
        }
    }

    /**
     * Inventory Settings
     */
    public function inventorySettings()
    {
        // Get chart accounts grouped by account class
        $inventoryAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->where('name', 'Assets');
            })
            ->orderBy('account_name')
            ->get();

        $salesAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Revenue', 'Income']);
            })
            ->orderBy('account_name')
            ->get();

        $costAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Expenses', 'Expense']);
            })
            ->orderBy('account_name')
            ->get();

        $openingBalanceAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->where('name', 'Equity');
            })
            ->orderBy('account_name')
            ->get();

        $vatAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Liabilities']);
            })
            ->orderBy('account_name')
            ->get();

        $withholdingTaxAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Liabilities']);
            })
            ->orderBy('account_name')
            ->get();

        $withholdingTaxExpenseAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Expenses']);
            })
            ->orderBy('account_name')
            ->get();

        $purchasePayableAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Liabilities']);
            })
            ->orderBy('account_name')
            ->get();

        $discountAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Expenses']);
            })
            ->orderBy('account_name')
            ->get();

        $discountIncomeAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Revenue', 'Income']);
            })
            ->orderBy('account_name')
            ->get();

        $earlyPaymentDiscountAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Expenses', 'Expense']);
            })
            ->orderBy('account_name')
            ->get();

        $latePaymentFeesAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Revenue', 'Income']);
            })
            ->orderBy('account_name')
            ->get();

        $receivableAccounts = ChartAccount::with('accountClassGroup.accountClass')
            ->whereHas('accountClassGroup.accountClass', function($q) {
                $q->whereIn('name', ['Assets']);
            })
            ->orderBy('account_name')
            ->get();

        // Get current settings from system_settings table
        $currentSettings = [
            'low_stock_threshold' => \App\Models\SystemSetting::where('key', 'inventory_low_stock_threshold')->value('value') ?? 10,
            'auto_reorder_point' => \App\Models\SystemSetting::where('key', 'inventory_auto_reorder_point')->value('value') ?? 5,
            'default_unit' => \App\Models\SystemSetting::where('key', 'inventory_default_unit')->value('value') ?? 'pieces',
            'cost_method' => \App\Models\SystemSetting::where('key', 'inventory_cost_method')->value('value') ?? 'fifo',
            'barcode_prefix' => \App\Models\SystemSetting::where('key', 'inventory_barcode_prefix')->value('value') ?? 'INV',
            'enable_batch_tracking' => \App\Models\SystemSetting::where('key', 'inventory_enable_batch_tracking')->value('value') ?? true,
            'enable_expiry_tracking' => \App\Models\SystemSetting::where('key', 'inventory_enable_expiry_tracking')->value('value') ?? true,
            'enable_serial_tracking' => \App\Models\SystemSetting::where('key', 'inventory_enable_serial_tracking')->value('value') ?? false,
            'default_location' => \App\Models\SystemSetting::where('key', 'inventory_default_location')->value('value') ?? 'Main Warehouse',
            'default_inventory_account' => \App\Models\SystemSetting::where('key', 'inventory_default_inventory_account')->value('value'),
            'default_sales_account' => \App\Models\SystemSetting::where('key', 'inventory_default_sales_account')->value('value'),
            'default_cost_account' => \App\Models\SystemSetting::where('key', 'inventory_default_cost_account')->value('value'),
            'default_opening_balance_account' => \App\Models\SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value'),
            'default_vat_account' => \App\Models\SystemSetting::where('key', 'inventory_default_vat_account')->value('value'),
            'default_withholding_tax_account' => \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_account')->value('value'),
            'default_withholding_tax_expense_account' => \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_expense_account')->value('value'),
            'default_purchase_payable_account' => \App\Models\SystemSetting::where('key', 'inventory_default_purchase_payable_account')->value('value'),
            'default_discount_account' => \App\Models\SystemSetting::where('key', 'inventory_default_discount_account')->value('value'),
            'default_discount_income_account' => \App\Models\SystemSetting::where('key', 'inventory_default_discount_income_account')->value('value'),
            'default_is_withholding_receivable' => \App\Models\SystemSetting::where('key', 'inventory_default_is_withholding_receivable')->value('value') ?? false,
            'default_early_payment_discount_account' => \App\Models\SystemSetting::where('key', 'inventory_default_early_payment_discount_account')->value('value'),
            'default_late_payment_fees_account' => \App\Models\SystemSetting::where('key', 'inventory_default_late_payment_fees_account')->value('value'),
            'default_receivable_account' => \App\Models\SystemSetting::where('key', 'inventory_default_receivable_account')->value('value'),
        ];

        return view('settings.inventory.index', compact(
            'inventoryAccounts', 
            'salesAccounts', 
            'costAccounts', 
            'openingBalanceAccounts',
            'vatAccounts',
            'withholdingTaxAccounts',
            'withholdingTaxExpenseAccounts',
            'purchasePayableAccounts',
            'discountAccounts',
            'discountIncomeAccounts',
            'earlyPaymentDiscountAccounts',
            'latePaymentFeesAccounts',
            'receivableAccounts',
            'currentSettings'
        ));
    }

    /**
     * Update Inventory Settings
     */
    public function updateInventorySettings(Request $request)
    {
        // Check if cost method has already been set
        $existingCostMethod = \App\Models\SystemSetting::where('key', 'inventory_cost_method')->value('value');
        
        // Build validation rules dynamically
        $validationRules = [
            'low_stock_threshold' => 'required|numeric|min:0',
            'auto_reorder_point' => 'required|numeric|min:0',
            'default_unit' => 'required|string|max:50',
            'barcode_prefix' => 'nullable|string|max:10',
            'enable_batch_tracking' => 'boolean',
            'enable_expiry_tracking' => 'boolean',
            'enable_serial_tracking' => 'boolean',
            'default_location' => 'nullable|string|max:100',
            'default_inventory_account' => 'required|exists:chart_accounts,id',
            'default_sales_account' => 'required|exists:chart_accounts,id',
            'default_cost_account' => 'required|exists:chart_accounts,id',
            'default_opening_balance_account' => 'required|exists:chart_accounts,id',
            'default_vat_account' => 'nullable|exists:chart_accounts,id',
            'default_withholding_tax_account' => 'nullable|exists:chart_accounts,id',
            'default_withholding_tax_expense_account' => 'nullable|exists:chart_accounts,id',
            'default_purchase_payable_account' => 'nullable|exists:chart_accounts,id',
            'default_discount_account' => 'nullable|exists:chart_accounts,id',
            'default_discount_income_account' => 'nullable|exists:chart_accounts,id',
            'default_is_withholding_receivable' => 'nullable|boolean',
            'default_early_payment_discount_account' => 'nullable|exists:chart_accounts,id',
            'default_late_payment_fees_account' => 'nullable|exists:chart_accounts,id',
            'default_receivable_account' => 'nullable|exists:chart_accounts,id',
        ];

        // If cost method has not been set before, make it required
        if (!$existingCostMethod) {
            $validationRules['cost_method'] = 'required|in:fifo,weighted_average';
        } else {
            // If cost method has been set before, make it optional but validate if provided
            $validationRules['cost_method'] = 'nullable|in:fifo,weighted_average';
        }

        $request->validate($validationRules);

        try {
            // Define inventory settings
            $settings = [
                'inventory_low_stock_threshold' => [
                    'value' => $request->low_stock_threshold,
                    'type' => 'integer',
                    'group' => 'inventory',
                    'label' => 'Low Stock Threshold',
                    'description' => 'Threshold for low stock alerts'
                ],
                'inventory_auto_reorder_point' => [
                    'value' => $request->auto_reorder_point,
                    'type' => 'integer',
                    'group' => 'inventory',
                    'label' => 'Auto Reorder Point',
                    'description' => 'Automatic reorder point for inventory'
                ],
                'inventory_default_unit' => [
                    'value' => $request->default_unit,
                    'type' => 'string',
                    'group' => 'inventory',
                    'label' => 'Default Unit',
                    'description' => 'Default unit of measure for inventory items'
                ],
            ];

            // Only add cost method setting if it's provided or hasn't been set before
            if ($request->has('cost_method') && $request->cost_method) {
                $settings['inventory_cost_method'] = [
                    'value' => $request->cost_method,
                    'type' => 'string',
                    'group' => 'inventory',
                    'label' => 'Cost Method',
                    'description' => 'Inventory valuation method (FIFO or Weighted Average)'
                ];
            }

            // Add remaining settings
            $settings['inventory_barcode_prefix'] = [
                'value' => $request->barcode_prefix,
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Barcode Prefix',
                'description' => 'Prefix for auto-generated barcodes'
            ];
            $settings['inventory_enable_batch_tracking'] = [
                'value' => $request->has('enable_batch_tracking'),
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Batch Tracking',
                'description' => 'Enable batch/lot tracking for inventory'
            ];
            $settings['inventory_enable_expiry_tracking'] = [
                'value' => $request->has('enable_expiry_tracking'),
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Expiry Tracking',
                'description' => 'Enable expiry date tracking for inventory'
            ];
            $settings['inventory_enable_serial_tracking'] = [
                'value' => $request->has('enable_serial_tracking'),
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Enable Serial Tracking',
                'description' => 'Enable serial number tracking for inventory'
            ];
            $settings['inventory_default_location'] = [
                'value' => $request->default_location,
                'type' => 'string',
                'group' => 'inventory',
                'label' => 'Default Location',
                'description' => 'Default storage location for inventory items'
            ];
            $settings['inventory_default_inventory_account'] = [
                'value' => $request->default_inventory_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Inventory Account',
                'description' => 'Default chart account for inventory'
            ];
            $settings['inventory_default_sales_account'] = [
                'value' => $request->default_sales_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Sales Account',
                'description' => 'Default chart account for sales'
            ];
            $settings['inventory_default_cost_account'] = [
                'value' => $request->default_cost_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Cost Account',
                'description' => 'Default chart account for cost of goods sold'
            ];
            $settings['inventory_default_opening_balance_account'] = [
                'value' => $request->default_opening_balance_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Opening Balance Account',
                'description' => 'Default chart account for opening balances'
            ];
            $settings['inventory_default_vat_account'] = [
                'value' => $request->default_vat_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default VAT Account',
                'description' => 'Default chart account for VAT liability tracking'
            ];
            $settings['inventory_default_withholding_tax_account'] = [
                'value' => $request->default_withholding_tax_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Account',
                'description' => 'Default chart account for withholding tax liability tracking'
            ];
            $settings['inventory_default_withholding_tax_expense_account'] = [
                'value' => $request->default_withholding_tax_expense_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Expense Account',
                'description' => 'Default chart account for withholding tax expense tracking'
            ];
            $settings['inventory_default_purchase_payable_account'] = [
                'value' => $request->default_purchase_payable_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Purchase Payable Account',
                'description' => 'Default chart account for purchase payable tracking'
            ];
            $settings['inventory_default_discount_account'] = [
                'value' => $request->default_discount_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Discount Account',
                'description' => 'Default chart account for discount expense tracking'
            ];
            $settings['inventory_default_discount_income_account'] = [
                'value' => $request->default_discount_income_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Discount Income Account',
                'description' => 'Default chart account for discount income tracking'
            ];
            $settings['inventory_default_is_withholding_receivable'] = [
                'value' => $request->boolean('default_is_withholding_receivable', false),
                'type' => 'boolean',
                'group' => 'inventory',
                'label' => 'Default Withholding Tax Type',
                'description' => 'Default withholding tax type (receivable/payable)'
            ];
            $settings['inventory_default_early_payment_discount_account'] = [
                'value' => $request->default_early_payment_discount_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Early Payment Discount Account',
                'description' => 'Default chart account for early payment discount expenses'
            ];
            $settings['inventory_default_late_payment_fees_account'] = [
                'value' => $request->default_late_payment_fees_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Late Payment Fees Account',
                'description' => 'Default chart account for late payment fees income'
            ];
            $settings['inventory_default_receivable_account'] = [
                'value' => $request->default_receivable_account,
                'type' => 'integer',
                'group' => 'inventory',
                'label' => 'Default Accounts Receivable Account',
                'description' => 'Default chart account for accounts receivable'
            ];

            // Save or update each setting
            foreach ($settings as $key => $settingData) {
                \App\Models\SystemSetting::updateOrCreate(
                    ['key' => $key],
                    $settingData
                );
            }

            // Clear cache if exists
            if (method_exists(\App\Models\SystemSetting::class, 'clearCache')) {
                \App\Models\SystemSetting::clearCache();
            }

            return redirect()->route('settings.inventory.index')->with('success', 'Inventory settings updated successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.inventory.index')->with('error', 'Failed to update inventory settings: ' . $e->getMessage());
        }
    }

    // Inventory Locations Management
    public function inventoryLocations(Request $request)
    {
        if ($request->ajax()) {
            $locations = \App\Models\InventoryLocation::with(['manager', 'creator'])
                ->forBranch(auth()->user()->branch_id)
                ->select(['id', 'name', 'description', 'manager_id', 'is_active', 'created_at']);

            return datatables($locations)
                ->addColumn('manager_name', function ($location) {
                    return $location->manager_name;
                })
                ->addColumn('status_badge', function ($location) {
                    return $location->status_badge;
                })
                ->addColumn('actions', function ($location) {
                    return $location->actions;
                })
                ->editColumn('created_at', function ($location) {
                    return $location->created_at->format('d M Y');
                })
                ->editColumn('description', function ($location) {
                    return $location->description ? \Str::limit($location->description, 50) : 'No description';
                })
                ->rawColumns(['status_badge', 'actions'])
                ->make(true);
        }

        return view('settings.inventory.locations.index');
    }

    public function createInventoryLocation()
    {
        $users = \App\Models\User::forBranch(auth()->user()->branch_id)->active()->get();
        return view('settings.inventory.locations.create', compact('users'));
    }

    public function storeInventoryLocation(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
        ]);

        try {
            \App\Models\InventoryLocation::create([
                'name' => $request->name,
                'description' => $request->description,
                'manager_id' => $request->manager_id,
                'branch_id' => auth()->user()->branch_id,
                'created_by' => auth()->id(),
            ]);

            return redirect()->route('settings.inventory.locations.index')->with('success', 'Inventory location created successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to create inventory location: ' . $e->getMessage())->withInput();
        }
    }

    public function editInventoryLocation(\App\Models\InventoryLocation $location)
    {
        $users = \App\Models\User::forBranch(auth()->user()->branch_id)->active()->get();
        return view('settings.inventory.locations.edit', compact('location', 'users'));
    }

    public function showInventoryLocation(\App\Models\InventoryLocation $location)
    {
        return view('settings.inventory.locations.show', compact('location'));
    }

    public function updateInventoryLocation(Request $request, \App\Models\InventoryLocation $location)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'is_active' => 'boolean',
        ]);

        try {
            $location->update([
                'name' => $request->name,
                'description' => $request->description,
                'manager_id' => $request->manager_id,
                'is_active' => $request->has('is_active'),
            ]);

            return redirect()->route('settings.inventory.locations.index')->with('success', 'Inventory location updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update inventory location: ' . $e->getMessage())->withInput();
        }
    }

    public function destroyInventoryLocation(\App\Models\InventoryLocation $location)
    {
        try {
            $location->delete();
            return response()->json(['success' => true, 'message' => 'Inventory location deleted successfully!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete inventory location: ' . $e->getMessage()]);
        }
    }

    public function purchasesSettings()
    {
        // Optional: permission check similar to backup/system settings
        if (!auth()->user()->can('manage system settings') && !auth()->user()->hasRole('admin')) {
            // Allow viewing for those with generic settings access as fallback
        }

        $roles = Role::orderBy('name')->get();
        $users = User::where('company_id', current_company_id())->orderBy('name')->get();

        // Get all purchase settings with comprehensive defaults
        $currentSettings = [
            // Core Configuration
            'approval_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_approval_enabled', true),
            'require_budget_validation' => (bool) \App\Models\SystemSetting::getValue('purchases_require_budget_validation', true),
            'auto_generate_numbers' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_generate_numbers', true),
            'pr_prefix' => \App\Models\SystemSetting::getValue('purchases_pr_prefix', 'PR'),
            'po_prefix' => \App\Models\SystemSetting::getValue('purchases_po_prefix', 'PO'),
            'grn_prefix' => \App\Models\SystemSetting::getValue('purchases_grn_prefix', 'GRN'),
            'sequential_approval' => (bool) \App\Models\SystemSetting::getValue('purchases_sequential_approval', true),
            'approval_levels' => \App\Models\SystemSetting::getValue('purchases_approval_levels', [
                ['name' => 'Manager Approval', 'min_amount' => 0, 'max_amount' => null, 'approver_type' => 'role', 'approver_id' => null, 'notify' => true, 'order' => 1],
                ['name' => 'Finance Approval', 'min_amount' => 0, 'max_amount' => null, 'approver_type' => 'role', 'approver_id' => null, 'notify' => true, 'order' => 2],
                ['name' => 'Head of Procurement', 'min_amount' => 0, 'max_amount' => null, 'approver_type' => 'role', 'approver_id' => null, 'notify' => true, 'order' => 3],
            ]),
            
            // Budget & Validation
            'budget_check_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_budget_check_enabled', true),
            'budget_threshold' => \App\Models\SystemSetting::getValue('purchases_budget_threshold', 1000000),
            'direct_purchase_threshold' => \App\Models\SystemSetting::getValue('purchases_direct_purchase_threshold', 100000),
            'allow_budget_override' => (bool) \App\Models\SystemSetting::getValue('purchases_allow_budget_override', false),
            'require_cost_center' => (bool) \App\Models\SystemSetting::getValue('purchases_require_cost_center', true),
            'require_department' => (bool) \App\Models\SystemSetting::getValue('purchases_require_department', true),
            
            // RFQ & Quotation
            'rfq_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_rfq_enabled', true),
            'rfq_prefix' => \App\Models\SystemSetting::getValue('purchases_rfq_prefix', 'RFQ'),
            'min_suppliers_rfq' => \App\Models\SystemSetting::getValue('purchases_min_suppliers_rfq', 3),
            'max_suppliers_rfq' => \App\Models\SystemSetting::getValue('purchases_max_suppliers_rfq', 10),
            'rfq_validity_days' => \App\Models\SystemSetting::getValue('purchases_rfq_validity_days', 30),
            'auto_send_rfq_email' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_send_rfq_email', true),
            'quotation_evaluation_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_quotation_evaluation_enabled', true),
            'quotation_scoring_method' => \App\Models\SystemSetting::getValue('purchases_quotation_scoring_method', 'weighted'),
            'auto_award_lowest_price' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_award_lowest_price', false),
            
            // Tender Management
            'tender_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_tender_enabled', true),
            'tender_prefix' => \App\Models\SystemSetting::getValue('purchases_tender_prefix', 'TDR'),
            'tender_threshold' => \App\Models\SystemSetting::getValue('purchases_tender_threshold', 5000000),
            'tender_evaluation_methods' => \App\Models\SystemSetting::getValue('purchases_tender_evaluation_methods', ['meat', 'qcbs', 'lowest_price', 'lowest_evaluated_cost']),
            'tender_default_method' => \App\Models\SystemSetting::getValue('purchases_tender_default_method', 'meat'),
            'tender_two_envelope' => (bool) \App\Models\SystemSetting::getValue('purchases_tender_two_envelope', true),
            'tender_blind_evaluation' => (bool) \App\Models\SystemSetting::getValue('purchases_tender_blind_evaluation', true),
            'tender_committee_required' => (bool) \App\Models\SystemSetting::getValue('purchases_tender_committee_required', true),
            'tender_min_committee_size' => \App\Models\SystemSetting::getValue('purchases_tender_min_committee_size', 3),
            'tender_quorum_percentage' => \App\Models\SystemSetting::getValue('purchases_tender_quorum_percentage', 75),
            'tender_consensus_required' => (bool) \App\Models\SystemSetting::getValue('purchases_tender_consensus_required', true),
            'tender_consensus_threshold' => \App\Models\SystemSetting::getValue('purchases_tender_consensus_threshold', 80),
            
            // Goods Receipt & Quality Control
            'grn_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_grn_enabled', true),
            'quality_control_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_quality_control_enabled', true),
            'quality_check_required' => (bool) \App\Models\SystemSetting::getValue('purchases_quality_check_required', false),
            'auto_update_inventory' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_update_inventory', true),
            'require_warehouse' => (bool) \App\Models\SystemSetting::getValue('purchases_require_warehouse', true),
            'allow_partial_receipt' => (bool) \App\Models\SystemSetting::getValue('purchases_allow_partial_receipt', true),
            'auto_close_po_on_complete' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_close_po_on_complete', true),
            
            // Invoice & Payment
            'invoice_matching_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_invoice_matching_enabled', true),
            'three_way_matching' => (bool) \App\Models\SystemSetting::getValue('purchases_three_way_matching', true),
            'allow_price_variance' => (bool) \App\Models\SystemSetting::getValue('purchases_allow_price_variance', true),
            'price_variance_limit' => \App\Models\SystemSetting::getValue('purchases_price_variance_limit', 10),
            'allow_quantity_variance' => (bool) \App\Models\SystemSetting::getValue('purchases_allow_quantity_variance', true),
            'quantity_variance_limit' => \App\Models\SystemSetting::getValue('purchases_quantity_variance_limit', 5),
            'auto_post_to_accounting' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_post_to_accounting', true),
            'payment_approval_required' => (bool) \App\Models\SystemSetting::getValue('purchases_payment_approval_required', true),
            
            // Notifications & Workflow
            'email_notifications' => (bool) \App\Models\SystemSetting::getValue('purchases_email_notifications', true),
            'sms_notifications' => (bool) \App\Models\SystemSetting::getValue('purchases_sms_notifications', false),
            'in_app_notifications' => (bool) \App\Models\SystemSetting::getValue('purchases_in_app_notifications', true),
            'auto_escalation_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_auto_escalation_enabled', true),
            'escalation_days' => \App\Models\SystemSetting::getValue('purchases_escalation_days', 3),
            'reminder_frequency' => \App\Models\SystemSetting::getValue('purchases_reminder_frequency', 'daily'),
            
            // Security & Audit
            'audit_trail_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_audit_trail_enabled', true),
            'encrypt_bid_data' => (bool) \App\Models\SystemSetting::getValue('purchases_encrypt_bid_data', true),
            'require_digital_signature' => (bool) \App\Models\SystemSetting::getValue('purchases_require_digital_signature', false),
            'conflict_of_interest_check' => (bool) \App\Models\SystemSetting::getValue('purchases_conflict_of_interest_check', true),
            'tamper_evidence_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_tamper_evidence_enabled', true),
            
            // Supplier Management
            'supplier_portal_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_supplier_portal_enabled', false),
            'supplier_registration_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_supplier_registration_enabled', false),
            'supplier_verification_required' => (bool) \App\Models\SystemSetting::getValue('purchases_supplier_verification_required', true),
            'supplier_performance_tracking' => (bool) \App\Models\SystemSetting::getValue('purchases_supplier_performance_tracking', true),
            'supplier_blacklist_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_supplier_blacklist_enabled', true),
            
            // Reporting & Analytics
            'reporting_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_reporting_enabled', true),
            'dashboard_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_dashboard_enabled', true),
            'analytics_enabled' => (bool) \App\Models\SystemSetting::getValue('purchases_analytics_enabled', true),
            'kpi_tracking' => (bool) \App\Models\SystemSetting::getValue('purchases_kpi_tracking', true),
            'cost_savings_tracking' => (bool) \App\Models\SystemSetting::getValue('purchases_cost_savings_tracking', true),
        ];

        return view('settings.purchases', compact('roles', 'users', 'currentSettings'));
    }

    public function updatePurchasesSettings(Request $request)
    {
        $validated = $request->validate([
            // Core Configuration
            'approval_enabled' => 'nullable|boolean',
            'require_budget_validation' => 'nullable|boolean',
            'auto_generate_numbers' => 'nullable|boolean',
            'pr_prefix' => 'required|string|max:10',
            'po_prefix' => 'required|string|max:10',
            'grn_prefix' => 'nullable|string|max:10',
            'sequential_approval' => 'nullable|boolean',
            'approval_levels' => 'required|array',
            'approval_levels.*.name' => 'required|string|max:100',
            'approval_levels.*.min_amount' => 'nullable|numeric|min:0',
            'approval_levels.*.max_amount' => 'nullable|numeric|min:0',
            'approval_levels.*.approver_type' => 'required|in:role,user',
            'approval_levels.*.approver_id' => 'nullable|integer',
            'approval_levels.*.notify' => 'nullable|boolean',
            
            // Budget & Validation
            'budget_check_enabled' => 'nullable|boolean',
            'budget_threshold' => 'nullable|numeric|min:0',
            'direct_purchase_threshold' => 'nullable|numeric|min:0',
            'allow_budget_override' => 'nullable|boolean',
            'require_cost_center' => 'nullable|boolean',
            'require_department' => 'nullable|boolean',
            
            // RFQ & Quotation
            'rfq_enabled' => 'nullable|boolean',
            'rfq_prefix' => 'nullable|string|max:10',
            'min_suppliers_rfq' => 'nullable|integer|min:1|max:50',
            'max_suppliers_rfq' => 'nullable|integer|min:1|max:100',
            'rfq_validity_days' => 'nullable|integer|min:1|max:365',
            'auto_send_rfq_email' => 'nullable|boolean',
            'quotation_evaluation_enabled' => 'nullable|boolean',
            'quotation_scoring_method' => 'nullable|in:weighted,lowest_price,highest_score',
            'auto_award_lowest_price' => 'nullable|boolean',
            
            // Tender Management
            'tender_enabled' => 'nullable|boolean',
            'tender_prefix' => 'nullable|string|max:10',
            'tender_threshold' => 'nullable|numeric|min:0',
            'tender_evaluation_methods' => 'nullable|array',
            'tender_default_method' => 'nullable|in:meat,qcbs,lowest_price,lowest_evaluated_cost',
            'tender_two_envelope' => 'nullable|boolean',
            'tender_blind_evaluation' => 'nullable|boolean',
            'tender_committee_required' => 'nullable|boolean',
            'tender_min_committee_size' => 'nullable|integer|min:1|max:20',
            'tender_quorum_percentage' => 'nullable|integer|min:50|max:100',
            'tender_consensus_required' => 'nullable|boolean',
            'tender_consensus_threshold' => 'nullable|integer|min:50|max:100',
            
            // Goods Receipt & Quality Control
            'grn_enabled' => 'nullable|boolean',
            'quality_control_enabled' => 'nullable|boolean',
            'quality_check_required' => 'nullable|boolean',
            'auto_update_inventory' => 'nullable|boolean',
            'require_warehouse' => 'nullable|boolean',
            'allow_partial_receipt' => 'nullable|boolean',
            'auto_close_po_on_complete' => 'nullable|boolean',
            
            // Invoice & Payment
            'invoice_matching_enabled' => 'nullable|boolean',
            'three_way_matching' => 'nullable|boolean',
            'allow_price_variance' => 'nullable|boolean',
            'price_variance_limit' => 'nullable|numeric|min:0|max:100',
            'allow_quantity_variance' => 'nullable|boolean',
            'quantity_variance_limit' => 'nullable|numeric|min:0|max:100',
            'auto_post_to_accounting' => 'nullable|boolean',
            'payment_approval_required' => 'nullable|boolean',
            
            // Notifications & Workflow
            'email_notifications' => 'nullable|boolean',
            'sms_notifications' => 'nullable|boolean',
            'in_app_notifications' => 'nullable|boolean',
            'auto_escalation_enabled' => 'nullable|boolean',
            'escalation_days' => 'nullable|integer|min:1|max:30',
            'reminder_frequency' => 'nullable|in:hourly,daily,weekly',
            
            // Security & Audit
            'audit_trail_enabled' => 'nullable|boolean',
            'encrypt_bid_data' => 'nullable|boolean',
            'require_digital_signature' => 'nullable|boolean',
            'conflict_of_interest_check' => 'nullable|boolean',
            'tamper_evidence_enabled' => 'nullable|boolean',
            
            // Supplier Management
            'supplier_portal_enabled' => 'nullable|boolean',
            'supplier_registration_enabled' => 'nullable|boolean',
            'supplier_verification_required' => 'nullable|boolean',
            'supplier_performance_tracking' => 'nullable|boolean',
            'supplier_blacklist_enabled' => 'nullable|boolean',
            
            // Reporting & Analytics
            'reporting_enabled' => 'nullable|boolean',
            'dashboard_enabled' => 'nullable|boolean',
            'analytics_enabled' => 'nullable|boolean',
            'kpi_tracking' => 'nullable|boolean',
            'cost_savings_tracking' => 'nullable|boolean',
        ]);

        // Core Configuration
        \App\Models\SystemSetting::setValue('purchases_approval_enabled', $request->boolean('approval_enabled'), 'boolean', 'purchases', 'Enable Purchases Approval');
        \App\Models\SystemSetting::setValue('purchases_require_budget_validation', $request->boolean('require_budget_validation'), 'boolean', 'purchases', 'Require Budget Validation');
        \App\Models\SystemSetting::setValue('purchases_auto_generate_numbers', $request->boolean('auto_generate_numbers'), 'boolean', 'purchases', 'Auto Generate PR/PO Numbers');
        \App\Models\SystemSetting::setValue('purchases_sequential_approval', $request->boolean('sequential_approval'), 'boolean', 'purchases', 'Enable Sequential Approval');
        \App\Models\SystemSetting::setValue('purchases_pr_prefix', $validated['pr_prefix'], 'string', 'purchases', 'PR Number Prefix');
        \App\Models\SystemSetting::setValue('purchases_po_prefix', $validated['po_prefix'], 'string', 'purchases', 'PO Number Prefix');
        \App\Models\SystemSetting::setValue('purchases_grn_prefix', $validated['grn_prefix'] ?? 'GRN', 'string', 'purchases', 'GRN Number Prefix');

        // Budget & Validation
        \App\Models\SystemSetting::setValue('purchases_budget_check_enabled', $request->boolean('budget_check_enabled'), 'boolean', 'purchases', 'Enable Budget Checking');
        \App\Models\SystemSetting::setValue('purchases_budget_threshold', $validated['budget_threshold'] ?? 1000000, 'integer', 'purchases', 'Budget Threshold (TZS)');
        \App\Models\SystemSetting::setValue('purchases_direct_purchase_threshold', $validated['direct_purchase_threshold'] ?? 100000, 'integer', 'purchases', 'Direct Purchase Threshold (TZS)');
        \App\Models\SystemSetting::setValue('purchases_allow_budget_override', $request->boolean('allow_budget_override'), 'boolean', 'purchases', 'Allow Budget Override');
        \App\Models\SystemSetting::setValue('purchases_require_cost_center', $request->boolean('require_cost_center'), 'boolean', 'purchases', 'Require Cost Center');
        \App\Models\SystemSetting::setValue('purchases_require_department', $request->boolean('require_department'), 'boolean', 'purchases', 'Require Department');

        // RFQ & Quotation
        \App\Models\SystemSetting::setValue('purchases_rfq_enabled', $request->boolean('rfq_enabled'), 'boolean', 'purchases', 'Enable RFQ Process');
        \App\Models\SystemSetting::setValue('purchases_rfq_prefix', $validated['rfq_prefix'] ?? 'RFQ', 'string', 'purchases', 'RFQ Number Prefix');
        \App\Models\SystemSetting::setValue('purchases_min_suppliers_rfq', $validated['min_suppliers_rfq'] ?? 3, 'integer', 'purchases', 'Minimum Suppliers for RFQ');
        \App\Models\SystemSetting::setValue('purchases_max_suppliers_rfq', $validated['max_suppliers_rfq'] ?? 10, 'integer', 'purchases', 'Maximum Suppliers for RFQ');
        \App\Models\SystemSetting::setValue('purchases_rfq_validity_days', $validated['rfq_validity_days'] ?? 30, 'integer', 'purchases', 'RFQ Validity (Days)');
        \App\Models\SystemSetting::setValue('purchases_auto_send_rfq_email', $request->boolean('auto_send_rfq_email'), 'boolean', 'purchases', 'Auto Send RFQ Emails');
        \App\Models\SystemSetting::setValue('purchases_quotation_evaluation_enabled', $request->boolean('quotation_evaluation_enabled'), 'boolean', 'purchases', 'Enable Quotation Evaluation');
        \App\Models\SystemSetting::setValue('purchases_quotation_scoring_method', $validated['quotation_scoring_method'] ?? 'weighted', 'string', 'purchases', 'Quotation Scoring Method');
        \App\Models\SystemSetting::setValue('purchases_auto_award_lowest_price', $request->boolean('auto_award_lowest_price'), 'boolean', 'purchases', 'Auto Award to Lowest Price');

        // Tender Management
        \App\Models\SystemSetting::setValue('purchases_tender_enabled', $request->boolean('tender_enabled'), 'boolean', 'purchases', 'Enable Tender Management');
        \App\Models\SystemSetting::setValue('purchases_tender_prefix', $validated['tender_prefix'] ?? 'TDR', 'string', 'purchases', 'Tender Number Prefix');
        \App\Models\SystemSetting::setValue('purchases_tender_threshold', $validated['tender_threshold'] ?? 5000000, 'integer', 'purchases', 'Tender Threshold (TZS)');
        \App\Models\SystemSetting::setValue('purchases_tender_evaluation_methods', json_encode($validated['tender_evaluation_methods'] ?? ['meat', 'qcbs', 'lowest_price', 'lowest_evaluated_cost']), 'json', 'purchases', 'Available Evaluation Methods');
        \App\Models\SystemSetting::setValue('purchases_tender_default_method', $validated['tender_default_method'] ?? 'meat', 'string', 'purchases', 'Default Evaluation Method');
        \App\Models\SystemSetting::setValue('purchases_tender_two_envelope', $request->boolean('tender_two_envelope'), 'boolean', 'purchases', 'Enable Two-Envelope System');
        \App\Models\SystemSetting::setValue('purchases_tender_blind_evaluation', $request->boolean('tender_blind_evaluation'), 'boolean', 'purchases', 'Enable Blind Evaluation');
        \App\Models\SystemSetting::setValue('purchases_tender_committee_required', $request->boolean('tender_committee_required'), 'boolean', 'purchases', 'Require Evaluation Committee');
        \App\Models\SystemSetting::setValue('purchases_tender_min_committee_size', $validated['tender_min_committee_size'] ?? 3, 'integer', 'purchases', 'Minimum Committee Size');
        \App\Models\SystemSetting::setValue('purchases_tender_quorum_percentage', $validated['tender_quorum_percentage'] ?? 75, 'integer', 'purchases', 'Committee Quorum (%)');
        \App\Models\SystemSetting::setValue('purchases_tender_consensus_required', $request->boolean('tender_consensus_required'), 'boolean', 'purchases', 'Require Consensus for Award');
        \App\Models\SystemSetting::setValue('purchases_tender_consensus_threshold', $validated['tender_consensus_threshold'] ?? 80, 'integer', 'purchases', 'Consensus Threshold (%)');

        // Goods Receipt & Quality Control
        \App\Models\SystemSetting::setValue('purchases_grn_enabled', $request->boolean('grn_enabled'), 'boolean', 'purchases', 'Enable Goods Receipt Notes');
        \App\Models\SystemSetting::setValue('purchases_quality_control_enabled', $request->boolean('quality_control_enabled'), 'boolean', 'purchases', 'Enable Quality Control');
        \App\Models\SystemSetting::setValue('purchases_quality_check_required', $request->boolean('quality_check_required'), 'boolean', 'purchases', 'Require Quality Check');
        \App\Models\SystemSetting::setValue('purchases_auto_update_inventory', $request->boolean('auto_update_inventory'), 'boolean', 'purchases', 'Auto Update Inventory on Receipt');
        \App\Models\SystemSetting::setValue('purchases_require_warehouse', $request->boolean('require_warehouse'), 'boolean', 'purchases', 'Require Warehouse Assignment');
        \App\Models\SystemSetting::setValue('purchases_allow_partial_receipt', $request->boolean('allow_partial_receipt'), 'boolean', 'purchases', 'Allow Partial Receipts');
        \App\Models\SystemSetting::setValue('purchases_auto_close_po_on_complete', $request->boolean('auto_close_po_on_complete'), 'boolean', 'purchases', 'Auto Close PO on Complete Receipt');

        // Invoice & Payment
        \App\Models\SystemSetting::setValue('purchases_invoice_matching_enabled', $request->boolean('invoice_matching_enabled'), 'boolean', 'purchases', 'Enable Invoice Matching');
        \App\Models\SystemSetting::setValue('purchases_three_way_matching', $request->boolean('three_way_matching'), 'boolean', 'purchases', 'Enable Three-Way Matching');
        \App\Models\SystemSetting::setValue('purchases_allow_price_variance', $request->boolean('allow_price_variance'), 'boolean', 'purchases', 'Allow Price Variance');
        \App\Models\SystemSetting::setValue('purchases_price_variance_limit', $validated['price_variance_limit'] ?? 10, 'integer', 'purchases', 'Price Variance Limit (%)');
        \App\Models\SystemSetting::setValue('purchases_allow_quantity_variance', $request->boolean('allow_quantity_variance'), 'boolean', 'purchases', 'Allow Quantity Variance');
        \App\Models\SystemSetting::setValue('purchases_quantity_variance_limit', $validated['quantity_variance_limit'] ?? 5, 'integer', 'purchases', 'Quantity Variance Limit (%)');
        \App\Models\SystemSetting::setValue('purchases_auto_post_to_accounting', $request->boolean('auto_post_to_accounting'), 'boolean', 'purchases', 'Auto Post to Accounting');
        \App\Models\SystemSetting::setValue('purchases_payment_approval_required', $request->boolean('payment_approval_required'), 'boolean', 'purchases', 'Require Payment Approval');

        // Notifications & Workflow
        \App\Models\SystemSetting::setValue('purchases_email_notifications', $request->boolean('email_notifications'), 'boolean', 'purchases', 'Enable Email Notifications');
        \App\Models\SystemSetting::setValue('purchases_sms_notifications', $request->boolean('sms_notifications'), 'boolean', 'purchases', 'Enable SMS Notifications');
        \App\Models\SystemSetting::setValue('purchases_in_app_notifications', $request->boolean('in_app_notifications'), 'boolean', 'purchases', 'Enable In-App Notifications');
        \App\Models\SystemSetting::setValue('purchases_auto_escalation_enabled', $request->boolean('auto_escalation_enabled'), 'boolean', 'purchases', 'Enable Auto Escalation');
        \App\Models\SystemSetting::setValue('purchases_escalation_days', $validated['escalation_days'] ?? 3, 'integer', 'purchases', 'Escalation After (Days)');
        \App\Models\SystemSetting::setValue('purchases_reminder_frequency', $validated['reminder_frequency'] ?? 'daily', 'string', 'purchases', 'Reminder Frequency');

        // Security & Audit
        \App\Models\SystemSetting::setValue('purchases_audit_trail_enabled', $request->boolean('audit_trail_enabled'), 'boolean', 'purchases', 'Enable Audit Trail');
        \App\Models\SystemSetting::setValue('purchases_encrypt_bid_data', $request->boolean('encrypt_bid_data'), 'boolean', 'purchases', 'Encrypt Bid Data');
        \App\Models\SystemSetting::setValue('purchases_require_digital_signature', $request->boolean('require_digital_signature'), 'boolean', 'purchases', 'Require Digital Signatures');
        \App\Models\SystemSetting::setValue('purchases_conflict_of_interest_check', $request->boolean('conflict_of_interest_check'), 'boolean', 'purchases', 'Enable Conflict of Interest Check');
        \App\Models\SystemSetting::setValue('purchases_tamper_evidence_enabled', $request->boolean('tamper_evidence_enabled'), 'boolean', 'purchases', 'Enable Tamper Evidence');

        // Supplier Management
        \App\Models\SystemSetting::setValue('purchases_supplier_portal_enabled', $request->boolean('supplier_portal_enabled'), 'boolean', 'purchases', 'Enable Supplier Portal');
        \App\Models\SystemSetting::setValue('purchases_supplier_registration_enabled', $request->boolean('supplier_registration_enabled'), 'boolean', 'purchases', 'Allow Supplier Self-Registration');
        \App\Models\SystemSetting::setValue('purchases_supplier_verification_required', $request->boolean('supplier_verification_required'), 'boolean', 'purchases', 'Require Supplier Verification');
        \App\Models\SystemSetting::setValue('purchases_supplier_performance_tracking', $request->boolean('supplier_performance_tracking'), 'boolean', 'purchases', 'Enable Supplier Performance Tracking');
        \App\Models\SystemSetting::setValue('purchases_supplier_blacklist_enabled', $request->boolean('supplier_blacklist_enabled'), 'boolean', 'purchases', 'Enable Supplier Blacklist');

        // Reporting & Analytics
        \App\Models\SystemSetting::setValue('purchases_reporting_enabled', $request->boolean('reporting_enabled'), 'boolean', 'purchases', 'Enable Purchase Reporting');
        \App\Models\SystemSetting::setValue('purchases_dashboard_enabled', $request->boolean('dashboard_enabled'), 'boolean', 'purchases', 'Enable Purchase Dashboard');
        \App\Models\SystemSetting::setValue('purchases_analytics_enabled', $request->boolean('analytics_enabled'), 'boolean', 'purchases', 'Enable Purchase Analytics');
        \App\Models\SystemSetting::setValue('purchases_kpi_tracking', $request->boolean('kpi_tracking'), 'boolean', 'purchases', 'Enable KPI Tracking');
        \App\Models\SystemSetting::setValue('purchases_cost_savings_tracking', $request->boolean('cost_savings_tracking'), 'boolean', 'purchases', 'Enable Cost Savings Tracking');

        // Clean approval levels data
        $levels = array_values(array_map(function($level) {
            return [
                'name' => $level['name'],
                'min_amount' => isset($level['min_amount']) ? (float) $level['min_amount'] : null,
                'max_amount' => isset($level['max_amount']) ? (float) $level['max_amount'] : null,
                'approver_type' => $level['approver_type'],
                'approver_id' => $level['approver_id'] ?? null,
                'notify' => !empty($level['notify']),
                'order' => $level['order'] ?? 0, // Ensure order is set
            ];
        }, $validated['approval_levels']));

        \App\Models\SystemSetting::setValue('purchases_approval_levels', json_encode($levels), 'json', 'purchases', 'Approval Levels');

        \App\Models\SystemSetting::clearCache();

        return redirect()->route('settings.purchases')->with('success', 'Purchases settings updated successfully!');
    }
}
