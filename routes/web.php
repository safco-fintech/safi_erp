<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OtpEmailController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\CustomerController;

use App\Http\Controllers\AccountClassGroupController;
use App\Http\Controllers\Accounting\BankReconciliationController;
use App\Http\Controllers\Accounting\BillPurchaseController;
use App\Http\Controllers\Accounting\BudgetController;

use App\Http\Controllers\Accounting\JournalEntryController;
use App\Http\Controllers\Accounting\PaymentVoucherController;
use App\Http\Controllers\Accounting\ReceiptVoucherController;
use App\Http\Controllers\Accounting\Reports\BankReconciliationReportController;
use App\Http\Controllers\Accounting\SupplierController;
use App\Http\Controllers\ActivityLogsController;
use App\Http\Controllers\ChartAccountController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CashDepositAccountController;
use App\Http\Controllers\CashDepositController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JournalController;


use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\MovementController;
use App\Http\Controllers\Inventory\TransferController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\Sales\DeliveryController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\CreditNoteController;
use App\Http\Controllers\Sales\SalesOrderController;
use App\Http\Controllers\Sales\SalesProformaController;
use App\Http\Controllers\Sales\CashSaleController;
use App\Http\Controllers\Sales\PosSaleController;

Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::get('/verify-sms', [AuthController::class, 'showVerificationForm'])->name('verify-sms');
Route::post('/verify-sms', [AuthController::class, 'verifySmsCode']);

Route::get('/forgotPassword', [AuthController::class, 'showForgotPasswordForm'])->name('forgotPassword');
Route::post('/forgotPassword', [AuthController::class, 'forgotPassword']);

Route::get('/verify-otp-password', [AuthController::class, 'showVerificationForm'])->name('verify-otp-password');
Route::post('/verify-otp-password', [AuthController::class, 'verifyPasswordCode']);

Route::get('/reset-password', [AuthController::class, 'showNewPasswordForm'])->name('new-password-form');
Route::post('/reset-password', [AuthController::class, 'storeNewPassword']);

Route::get('/resend-otp/{phone}', [AuthController::class, 'resendOtp'])->name('resend.otp');

// Language switching
Route::get('/language/{locale}', [LanguageController::class, 'switchLanguage'])->name('language.switch');
// Test language route
Route::get('/test-language', function () {
    return view('test-language');
})->name('test.language');

Route::get('/request-email-otp', [OtpEmailController::class, 'showEmailForm'])->name('email-otp-form');
Route::post('/send-email-otp', [OtpEmailController::class, 'sendOtpEmail'])->name('email-otp-send');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

// Reports Route
Route::get('/reports', [ReportsController::class, 'index'])->middleware('auth')->name('reports.index');
Route::get('/reports/customers', [ReportsController::class, 'customers'])->middleware('auth')->name('reports.customers');
Route::get('/reports/inventory', [ReportsController::class, 'transactions'])->middleware('auth')->name('reports.inventory');
Route::get('/reports/sales', [ReportsController::class, 'sales'])->middleware('auth')->name('reports.sales');
Route::get('/reports/accounting', [ReportsController::class, 'accounting'])->middleware('auth')->name('reports.accounting');

////////////////////////////////////////ROLES & PERMISSIONSMANAGEMENT /////////////////////////////////////////////
Route::middleware(['auth'])->group(function () {
    // Explicit route model binding for Role
    Route::model('role', \App\Models\Role::class);

    // Roles management
    Route::get('roles', [RolePermissionController::class, 'index'])->name('roles.index');
    Route::get('roles/create', [RolePermissionController::class, 'create'])->name('roles.create');
    Route::post('roles', [RolePermissionController::class, 'store'])->name('roles.store');
    Route::get('roles/{role}', [RolePermissionController::class, 'show'])->name('roles.show');
    Route::get('roles/{role}/edit', [RolePermissionController::class, 'edit'])->name('roles.edit');
    Route::match(['PUT', 'PATCH'], 'roles/{role}', [RolePermissionController::class, 'update'])->name('roles.update');
    Route::delete('roles/{role}', [RolePermissionController::class, 'destroy'])->name('roles.destroy');

    // Menu management for roles
    Route::get('roles/{role}/menus', [RolePermissionController::class, 'manageMenus'])->name('roles.menus');
    Route::post('roles/{role}/menus/assign', [RolePermissionController::class, 'assignMenus'])->name('roles.menus.assign');
    Route::delete('roles/{role}/menus/remove', [RolePermissionController::class, 'removeMenu'])->name('roles.menus.remove');

    // Permissions management
    Route::get('permissions', [RolePermissionController::class, 'permissions'])->name('permissions.index');
    Route::post('permissions', [RolePermissionController::class, 'createPermission'])->name('permissions.store');
    Route::delete('permissions/{permission}', [RolePermissionController::class, 'deletePermission'])->name('permissions.destroy');



    // User role assignment
    Route::post('users/{user}/assign-roles', [RolePermissionController::class, 'assignToUser'])->name('users.assign-roles');
    Route::delete('users/{user}/remove-role', [RolePermissionController::class, 'removeFromUser'])->name('users.remove-role');

    // Role statistics
    Route::get('roles-stats', [RolePermissionController::class, 'getStats'])->name('roles.stats');
});
////////////////////////////////////////////// END ROLES & PERMISSIONS MANAGEMENT //////////////////////////////////////////

////////////////////////////////////////////// USER MANAGEMENT /////////////////////////////////////////////////////

// Additional user routes (must come BEFORE resource route)
Route::get('/users/profile', [UserController::class, 'profile'])->name('users.profile')->middleware('auth');
Route::put('/users/profile', [UserController::class, 'updateProfile'])->name('users.profile.update')->middleware('auth');

Route::resource('users', UserController::class)->middleware(['auth', 'company.scope']);

// Additional user routes that require user parameter
Route::patch('/users/{user}/status', [UserController::class, 'changeStatus'])->name('users.status')->middleware(['auth', 'company.scope']);
Route::post('/users/{user}/roles', [UserController::class, 'assignRoles'])->name('users.roles')->middleware(['auth', 'company.scope']);

////////////////////////////////////////////// END /////////////////////////////////////////////////////////////////

////////////////////////////////////////////// SETTINGS ROUTES ////////////////////////////////////////////////

Route::prefix('settings')->name('settings.')->middleware(['auth', 'company.scope'])->group(function () {

    

    Route::get('/', [SettingsController::class, 'index'])->name('index');

    // Company Settings
    Route::get('/company', [SettingsController::class, 'companySettings'])->name('company');
    Route::put('/company', [SettingsController::class, 'updateCompanySettings'])->name('company.update');

    // Branch Settings
    Route::get('/branches', [SettingsController::class, 'branchSettings'])->name('branches');
    Route::get('/branches/create', [SettingsController::class, 'createBranch'])->name('branches.create');
    Route::post('/branches', [SettingsController::class, 'storeBranch'])->name('branches.store');
    Route::get('/branches/{branch}/edit', [SettingsController::class, 'editBranch'])->name('branches.edit');
    Route::put('/branches/{branch}', [SettingsController::class, 'updateBranch'])->name('branches.update');
    Route::delete('/branches/{branch}', [SettingsController::class, 'destroyBranch'])->name('branches.destroy');

    // User Settings
    Route::get('/user', [SettingsController::class, 'userSettings'])->name('user');
    Route::put('/user', [SettingsController::class, 'updateUserSettings'])->name('user.update');

    // System Settings
    Route::get('/system', [SettingsController::class, 'systemSettings'])->name('system');
    Route::put('/system', [SettingsController::class, 'updateSystemSettings'])->name('system.update');
    Route::post('/system/reset', [SettingsController::class, 'resetSystemSettings'])->name('system.reset');
    Route::post('/system/test-email', [SettingsController::class, 'testEmailConfig'])->name('system.test-email');

    // Backup Settings
    Route::get('/backup', [SettingsController::class, 'backupSettings'])->name('backup');
    Route::post('/backup/create', [SettingsController::class, 'createBackup'])->name('backup.create');
    Route::post('/backup/restore', [SettingsController::class, 'restoreBackup'])->name('backup.restore');
    Route::get('/backup/{hash_id}/download', [SettingsController::class, 'downloadBackup'])->name('backup.download');
    Route::delete('/backup/{hash_id}', [SettingsController::class, 'deleteBackup'])->name('backup.delete');
    Route::post('/backup/clean', [SettingsController::class, 'cleanOldBackups'])->name('backup.clean');

    // AI Assistant Settings
    Route::get('/ai', [SettingsController::class, 'aiAssistantSettings'])->name('ai');
    Route::post('/ai/chat', [SettingsController::class, 'aiChat'])->name('ai.chat')->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    Route::get('/ai/test', function () {
        return response()->json([
            'csrf_token' => csrf_token(),
            'status' => 'success',
            'message' => 'AI Assistant connection test successful'
        ]);
    })->name('ai.test');

    //////logs route///
    Route::get('/logs',[ActivityLogsController::class,'index'])->name('logs.index');

    // Fees Settings
    Route::get('/fees', [SettingsController::class, 'feesSettings'])->name('fees');
    Route::put('/fees', [SettingsController::class, 'updateFeesSettings'])->name('fees.update');

    // Inventory Settings
    Route::get('/inventory', [SettingsController::class, 'inventorySettings'])->name('inventory');
    Route::put('/inventory', [SettingsController::class, 'updateInventorySettings'])->name('inventory.update');
    
    // Inventory Locations
    Route::get('/inventory-settings/locations', [SettingsController::class, 'inventoryLocations'])->name('inventory.locations.index')->middleware('check.inventory.cost.method');
    Route::get('/inventory-settings/locations/create', [SettingsController::class, 'createInventoryLocation'])->name('inventory.locations.create')->middleware('check.inventory.cost.method');
    Route::post('/inventory-settings/locations', [SettingsController::class, 'storeInventoryLocation'])->name('inventory.locations.store')->middleware('check.inventory.cost.method');
    Route::get('/inventory-settings/locations/{location}', [SettingsController::class, 'showInventoryLocation'])->name('inventory.locations.show')->middleware('check.inventory.cost.method');
    Route::get('/inventory-settings/locations/{location}/edit', [SettingsController::class, 'editInventoryLocation'])->name('inventory.locations.edit')->middleware('check.inventory.cost.method');
    Route::put('/inventory-settings/locations/{location}', [SettingsController::class, 'updateInventoryLocation'])->name('inventory.locations.update')->middleware('check.inventory.cost.method');
    Route::delete('/inventory-settings/locations/{location}', [SettingsController::class, 'destroyInventoryLocation'])->name('inventory.locations.destroy')->middleware('check.inventory.cost.method');

    // Purchases Settings
    Route::get('/purchases', [SettingsController::class, 'purchasesSettings'])->name('purchases');
    Route::put('/purchases', [SettingsController::class, 'updatePurchasesSettings'])->name('purchases.update');
});

// Purchases: Purchase Requisitions
Route::prefix('purchases')->name('purchases.')->middleware(['auth', 'company.scope'])->group(function () {
    Route::get('/', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('index');
    Route::get('/requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'index'])->name('requisitions.index');
    Route::get('/requisitions/create', [\App\Http\Controllers\PurchaseRequisitionController::class, 'create'])->name('requisitions.create');
    Route::post('/requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'store'])->name('requisitions.store');
    Route::get('/requisitions/{pr}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'show'])->name('requisitions.show');
    Route::get('/requisitions/{pr}/edit', [\App\Http\Controllers\PurchaseRequisitionController::class, 'edit'])->name('requisitions.edit');
    Route::put('/requisitions/{pr}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'update'])->name('requisitions.update');

    Route::post('/requisitions/{pr}/approve', [\App\Http\Controllers\PurchaseRequisitionController::class, 'approve'])->name('requisitions.approve');
    Route::post('/requisitions/{pr}/reject', [\App\Http\Controllers\PurchaseRequisitionController::class, 'reject'])->name('requisitions.reject');
    Route::post('/requisitions/{pr}/submit', [\App\Http\Controllers\PurchaseRequisitionController::class, 'submit'])->name('requisitions.submit');

            Route::get('/requisitions/{pr}/rfq', [\App\Http\Controllers\PurchaseRequisitionController::class, 'showRFQForm'])->name('requisitions.generate-rfq');
        Route::post('/requisitions/{pr}/rfq', [\App\Http\Controllers\PurchaseRequisitionController::class, 'generateRFQs'])->name('requisitions.generate-rfq.submit');
        
        // RFQ Management Routes
        Route::get('/rfq', [\App\Http\Controllers\RequestForQuotationController::class, 'index'])->name('rfq.index');
        Route::get('/rfq/{rfq}', [\App\Http\Controllers\RequestForQuotationController::class, 'show'])->name('rfq.show');
        Route::get('/rfq/{rfq}/responses', [\App\Http\Controllers\RequestForQuotationController::class, 'responses'])->name('rfq.responses');
        Route::get('/rfq/{rfq}/evaluate', [\App\Http\Controllers\RequestForQuotationController::class, 'evaluate'])->name('rfq.evaluate');
        Route::post('/rfq/{rfq}/award', [\App\Http\Controllers\RequestForQuotationController::class, 'award'])->name('rfq.award');
        Route::post('/rfq/{rfq}/close', [\App\Http\Controllers\RequestForQuotationController::class, 'close'])->name('rfq.close');
        Route::post('/rfq/{rfq}/cancel', [\App\Http\Controllers\RequestForQuotationController::class, 'cancel'])->name('rfq.cancel');
        Route::get('/requisitions/{pr}/export-pdf', [\App\Http\Controllers\PurchaseRequisitionController::class, 'exportPDF'])->name('requisitions.export-pdf');
        

        
        Route::get('/approvals/pending', [\App\Http\Controllers\PurchaseRequisitionController::class, 'pendingApprovals'])->name('requisitions.pending-approvals');
});

// Supplier Portal Routes (External Access - No Authentication Required)
Route::prefix('supplier')->name('supplier.')->group(function () {
    // Authentication
    Route::get('/register', [\App\Http\Controllers\SupplierPortalController::class, 'showRegistration'])->name('auth.register');
    Route::post('/register', [\App\Http\Controllers\SupplierPortalController::class, 'register'])->name('auth.register.submit');
    Route::get('/login', [\App\Http\Controllers\SupplierPortalController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [\App\Http\Controllers\SupplierPortalController::class, 'login'])->name('auth.login.submit');
    Route::get('/logout/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'logout'])->name('auth.logout');

    // Dashboard
    Route::get('/dashboard/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'dashboard'])->name('dashboard');

    // RFQ Management
    Route::get('/rfq/{rfq}/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'showRFQ'])->name('rfq.show');
    Route::get('/rfq/{rfq}/{token}/submit', [\App\Http\Controllers\SupplierPortalController::class, 'submitQuotation'])->name('rfq.submit');
    Route::post('/rfq/{rfq}/{token}/submit', [\App\Http\Controllers\SupplierPortalController::class, 'storeQuotation'])->name('rfq.store');

    // Tender Management
    Route::get('/tenders/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'tenderNotices'])->name('tenders.notices');
    Route::get('/tenders/{token}/{tender}', [\App\Http\Controllers\SupplierPortalController::class, 'showTender'])->name('tenders.show');
    Route::post('/tenders/{token}/{tender}/clarification', [\App\Http\Controllers\SupplierPortalController::class, 'submitClarification'])->name('tenders.clarification');
    Route::post('/tenders/{token}/{tender}/participate', [\App\Http\Controllers\SupplierPortalController::class, 'declareParticipation'])->name('tenders.participate');

    // Profile Management
    Route::get('/profile/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'showProfile'])->name('profile.show');
    Route::get('/profile/{token}/edit', [\App\Http\Controllers\SupplierPortalController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'updateProfile'])->name('profile.update');
});

////////////////////////////////////////////// END SETTINGS ROUTES /////////////////////////////////////////////

////////////////////////////////////////////// BRANCH MANAGEMENT ///////////////////////////////////////////////////

//Route::resource('branches', BranchController::class)->middleware('auth');

//Route::resource('companies', CompanyController::class)->middleware('auth');

Route::resource('cash_deposit_accounts', CashDepositAccountController::class)->middleware('auth');

////////////////////////////////////////////// END /////////////////////////////////////////////////////////////////

////////////////////////////////////////////// SUPER ADMIN ROUTES ////////////////////////////////////////////////

Route::prefix('super-admin')->name('super-admin.')->middleware(['auth', 'role:super-admin'])->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');

    // Companies
    Route::get('/companies', [SuperAdminController::class, 'companies'])->name('companies');
    Route::get('/companies/create', [SuperAdminController::class, 'createCompany'])->name('companies.create');
    Route::post('/companies', [SuperAdminController::class, 'storeCompany'])->name('companies.store');
    Route::get('/companies/{company}', [SuperAdminController::class, 'showCompany'])->name('companies.show');
    Route::get('/companies/{company}/edit', [SuperAdminController::class, 'editCompany'])->name('companies.edit');
    Route::put('/companies/{company}', [SuperAdminController::class, 'updateCompany'])->name('companies.update');
    Route::delete('/companies/{company}', [SuperAdminController::class, 'destroyCompany'])->name('companies.destroy');

    // Branches
    Route::get('/branches', [SuperAdminController::class, 'branches'])->name('branches');

    // Users
    Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
});

////////////////////////////////////////////// END SUPER ADMIN ROUTES /////////////////////////////////////////////

////////////////////////////////////////////// ACCOUNTING MANAGEMENT ///////////////////////////////////////////////

Route::prefix('accounting')->name('accounting.')->middleware('auth')->group(function () {
    // Account Class Groups
    Route::get('/account-class-groups', [AccountClassGroupController::class, 'index'])->name('account-class-groups.index');
    Route::get('/account-class-groups/create', [AccountClassGroupController::class, 'create'])->name('account-class-groups.create');
    Route::post('/account-class-groups', [AccountClassGroupController::class, 'store'])->name('account-class-groups.store');
    Route::get('/account-class-groups/{encodedId}', [AccountClassGroupController::class, 'show'])->name('account-class-groups.show');
    Route::get('/account-class-groups/{encodedId}/edit', [AccountClassGroupController::class, 'edit'])->name('account-class-groups.edit');
    Route::put('/account-class-groups/{encodedId}', [AccountClassGroupController::class, 'update'])->name('account-class-groups.update');
    Route::delete('/account-class-groups/{encodedId}', [AccountClassGroupController::class, 'destroy'])->name('account-class-groups.destroy');

    // Chart Accounts
    Route::get('/chart-accounts', [ChartAccountController::class, 'index'])->name('chart-accounts.index');
    Route::get('/chart-accounts/create', [ChartAccountController::class, 'create'])->name('chart-accounts.create');
    Route::post('/chart-accounts', [ChartAccountController::class, 'store'])->name('chart-accounts.store');
    Route::get('/chart-accounts/{encodedId}', [ChartAccountController::class, 'show'])->name('chart-accounts.show');
    Route::get('/chart-accounts/{encodedId}/edit', [ChartAccountController::class, 'edit'])->name('chart-accounts.edit');
    Route::put('/chart-accounts/{encodedId}', [ChartAccountController::class, 'update'])->name('chart-accounts.update');
    Route::delete('/chart-accounts/{encodedId}', [ChartAccountController::class, 'destroy'])->name('chart-accounts.destroy');

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{encodedId}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::get('/suppliers/{encodedId}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/suppliers/{encodedId}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::patch('/suppliers/{encodedId}/status', [SupplierController::class, 'changeStatus'])->name('suppliers.changeStatus');
    Route::delete('/suppliers/{encodedId}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    // Payment Vouchers
    Route::resource('payment-vouchers', PaymentVoucherController::class);
    Route::get('/payment-vouchers/{paymentVoucher}/download-attachment', [PaymentVoucherController::class, 'downloadAttachment'])->name('payment-vouchers.download-attachment');
    Route::delete('/payment-vouchers/{paymentVoucher}/remove-attachment', [PaymentVoucherController::class, 'removeAttachment'])->name('payment-vouchers.remove-attachment');
    Route::get('/payment-vouchers/{paymentVoucher}/export-pdf', [PaymentVoucherController::class, 'exportPdf'])->name('payment-vouchers.export-pdf');

    // Bill and Payment PDF Export Routes
    Route::get('/bill-purchases/{billPurchase}/export-pdf', [BillPurchaseController::class, 'exportPdf'])->name('bill-purchases.export-pdf');
    Route::get('/payments/{payment}/export-pdf', [BillPurchaseController::class, 'exportPaymentPdf'])->name('bill-payments.export-pdf');

    // Receipt Vouchers
    Route::get('/receipt-vouchers', [ReceiptVoucherController::class, 'index'])->name('receipt-vouchers.index');
    Route::get('/receipt-vouchers/create', [ReceiptVoucherController::class, 'create'])->name('receipt-vouchers.create');
    Route::post('/receipt-vouchers', [ReceiptVoucherController::class, 'store'])->name('receipt-vouchers.store');
    Route::get('/receipt-vouchers/{encodedId}', [ReceiptVoucherController::class, 'show'])->name('receipt-vouchers.show');
    Route::get('/receipt-vouchers/{encodedId}/edit', [ReceiptVoucherController::class, 'edit'])->name('receipt-vouchers.edit');
    Route::put('/receipt-vouchers/{encodedId}', [ReceiptVoucherController::class, 'update'])->name('receipt-vouchers.update');
    Route::delete('/receipt-vouchers/{encodedId}', [ReceiptVoucherController::class, 'destroy'])->name('receipt-vouchers.destroy');
    Route::get('/receipt-vouchers/{encodedId}/download-attachment', [ReceiptVoucherController::class, 'downloadAttachment'])->name('receipt-vouchers.download-attachment');
    Route::delete('/receipt-vouchers/{encodedId}/remove-attachment', [ReceiptVoucherController::class, 'removeAttachment'])->name('receipt-vouchers.remove-attachment');
    Route::get('/receipt-vouchers-debug', [ReceiptVoucherController::class, 'debug'])->name('receipt-vouchers.debug');

    // Bank Accounts
    Route::get('/bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts');
    Route::get('/bank-accounts/create', [BankAccountController::class, 'create'])->name('bank-accounts.create');
    Route::post('/bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
    Route::get('/bank-accounts/{encodedId}', [BankAccountController::class, 'show'])->name('bank-accounts.show');
    Route::get('/bank-accounts/{encodedId}/edit', [BankAccountController::class, 'edit'])->name('bank-accounts.edit');
    Route::put('/bank-accounts/{encodedId}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
    Route::delete('/bank-accounts/{encodedId}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');

    // Bank Reconciliation
    Route::resource('bank-reconciliation', BankReconciliationController::class);

    Route::post('/bank-reconciliation/{bankReconciliation}/add-bank-statement-item', [BankReconciliationController::class, 'addBankStatementItem'])->name('bank-reconciliation.add-bank-statement-item');
    Route::post('/bank-reconciliation/{bankReconciliation}/match-items', [BankReconciliationController::class, 'matchItems'])->name('bank-reconciliation.match-items');
    Route::post('/bank-reconciliation/{bankReconciliation}/unmatch-items', [BankReconciliationController::class, 'unmatchItems'])->name('bank-reconciliation.unmatch-items');
    Route::post('/bank-reconciliation/{bankReconciliation}/complete', [BankReconciliationController::class, 'completeReconciliation'])->name('bank-reconciliation.complete');
    Route::post('/bank-reconciliation/{bankReconciliation}/update-book-balance', [BankReconciliationController::class, 'updateBookBalance'])->name('bank-reconciliation.update-book-balance');
    Route::post('/bank-reconciliation/refresh-all', [BankReconciliationController::class, 'refreshAllReconciliations'])->name('bank-reconciliation.refresh-all');

    // Bill Purchases
    Route::get('/bill-purchases', [BillPurchaseController::class, 'index'])->name('bill-purchases');
    Route::get('/bill-purchases/create', [BillPurchaseController::class, 'create'])->name('bill-purchases.create');
    Route::post('/bill-purchases', [BillPurchaseController::class, 'store'])->name('bill-purchases.store');

    // Bill Payment Management (must come before bill-purchases/{billPurchase} routes)
    Route::get('/bill-purchases/payment/{payment}', [BillPurchaseController::class, 'showPayment'])->name('bill-purchases.payment.show');
    Route::get('/bill-purchases/payment/{payment}/edit', [BillPurchaseController::class, 'editPayment'])->name('bill-purchases.payment.edit');
    Route::put('/bill-purchases/payment/{payment}', [BillPurchaseController::class, 'updatePayment'])->name('bill-purchases.payment.update');
    Route::delete('/bill-purchases/payment/{payment}', [BillPurchaseController::class, 'deletePayment'])->name('bill-purchases.payment.delete');

    Route::get('/bill-purchases/{billPurchase}', [BillPurchaseController::class, 'show'])->name('bill-purchases.show');
    Route::get('/bill-purchases/{billPurchase}/edit', [BillPurchaseController::class, 'edit'])->name('bill-purchases.edit');
    Route::put('/bill-purchases/{billPurchase}', [BillPurchaseController::class, 'update'])->name('bill-purchases.update');
    Route::delete('/bill-purchases/{billPurchase}', [BillPurchaseController::class, 'destroy'])->name('bill-purchases.destroy');
    Route::get('/bill-purchases/{billPurchase}/payment', [BillPurchaseController::class, 'showPaymentForm'])->name('bill-purchases.payment');
    Route::post('/bill-purchases/{billPurchase}/payment', [BillPurchaseController::class, 'processPayment'])->name('bill-purchases.process-payment');

    // Budget
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
Route::get('/budgets/create', [BudgetController::class, 'create'])->name('budgets.create');
Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
Route::get('/budgets/import', [BudgetController::class, 'import'])->name('budgets.import');
Route::post('/budgets/import', [BudgetController::class, 'storeImport'])->name('budgets.store-import');
Route::get('/budgets/template/download', [BudgetController::class, 'downloadTemplate'])->name('budgets.download-template');
Route::get('/budgets/{budget}/export/excel', [BudgetController::class, 'exportExcel'])->name('budgets.export-excel');
Route::get('/budgets/{budget}/export/pdf', [BudgetController::class, 'exportPdf'])->name('budgets.export-pdf');


Route::get('/budgets/{budget}', [BudgetController::class, 'show'])->name('budgets.show');
Route::get('/budgets/{budget}/edit', [BudgetController::class, 'edit'])->name('budgets.edit');
Route::put('/budgets/{budget}', [BudgetController::class, 'update'])->name('budgets.update');
Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');



    // Journal Entries CRUD
    Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
    Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/journals/{journal}', [JournalController::class, 'show'])->name('journals.show');
    Route::get('/journals/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
    Route::put('/journals/{journal}', [JournalController::class, 'update'])->name('journals.update');
    Route::delete('/journals/{journal}', [JournalController::class, 'destroy'])->name('journals.destroy');
    Route::get('/journals/{journal}/export-pdf', [JournalController::class, 'exportPdf'])->name('journals.export-pdf');

    // Reports Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/other-income', [App\Http\Controllers\Accounting\Reports\OtherIncomeReportController::class, 'index'])->name('other-income');
        // Trial Balance Report
        Route::get('/trial-balance', [App\Http\Controllers\Accounting\Reports\TrialBalanceReportController::class, 'index'])->name('trial-balance');
        Route::get('/trial-balance/export', [App\Http\Controllers\Accounting\Reports\TrialBalanceReportController::class, 'export'])->name('trial-balance.export');
        Route::get('/income-statement', [App\Http\Controllers\Accounting\Reports\IncomeStatementReportController::class, 'index'])->name('income-statement');
        Route::get('/income-statement/export', [App\Http\Controllers\Accounting\Reports\IncomeStatementReportController::class, 'export'])->name('income-statement.export');
        Route::get('/cash-book', [App\Http\Controllers\Accounting\Reports\CashBookReportController::class, 'index'])->name('cash-book');
        Route::get('/cash-book/export', [App\Http\Controllers\Accounting\Reports\CashBookReportController::class, 'export'])->name('cash-book.export');
        Route::get('/accounting-notes', [App\Http\Controllers\Accounting\Reports\AccountingNotesReportController::class, 'index'])->name('accounting-notes');
        Route::get('/accounting-notes/export', [App\Http\Controllers\Accounting\Reports\AccountingNotesReportController::class, 'export'])->name('accounting-notes.export');
        Route::get('/balance-sheet', [App\Http\Controllers\Accounting\Reports\BalanceSheetReportController::class, 'index'])->name('balance-sheet');
        Route::get('/balance-sheet/export', [App\Http\Controllers\Accounting\Reports\BalanceSheetReportController::class, 'export'])->name('balance-sheet.export');
        Route::get('/cash-flow', [App\Http\Controllers\Accounting\Reports\CashFlowReportController::class, 'index'])->name('cash-flow');
        Route::match(['GET', 'POST'], '/cash-flow/export', [App\Http\Controllers\Accounting\Reports\CashFlowReportController::class, 'export'])->name('cash-flow.export');
        Route::get('/general-ledger', [App\Http\Controllers\Accounting\Reports\GeneralLedgerReportController::class, 'index'])->name('general-ledger');
        Route::get('/general-ledger/export', [App\Http\Controllers\Accounting\Reports\GeneralLedgerReportController::class, 'export'])->name('general-ledger.export');
        Route::get('/expenses-summary', [App\Http\Controllers\Accounting\Reports\ExpensesSummaryReportController::class, 'index'])->name('expenses-summary');
        Route::get('/expenses-summary/export', [App\Http\Controllers\Accounting\Reports\ExpensesSummaryReportController::class, 'export'])->name('expenses-summary.export');
        Route::get('/accounting-notes', [App\Http\Controllers\Accounting\Reports\AccountingNotesReportController::class, 'index'])->name('accounting-notes');
        Route::get('/changes-equity', [App\Http\Controllers\Accounting\Reports\ChangesEquityReportController::class, 'index'])->name('changes-equity');
        Route::post('/changes-equity', [App\Http\Controllers\Accounting\Reports\ChangesEquityReportController::class, 'export'])->name('changes-equity.export');
        Route::get('/bank-reconciliation', [BankReconciliationReportController::class, 'index'])->name('bank-reconciliation-report');
        Route::get('/bank-reconciliation/generate', [BankReconciliationReportController::class, 'generate'])->name('bank-reconciliation-report.generate');
        Route::get('/bank-reconciliation/{bankReconciliation}/show', [BankReconciliationReportController::class, 'show'])->name('bank-reconciliation-report.show');
        Route::get('/bank-reconciliation/{bankReconciliation}/export', [BankReconciliationReportController::class, 'exportReconciliation'])->name('bank-reconciliation-report.export');
        Route::get('/budget-report', [App\Http\Controllers\Accounting\Reports\BudgetReportController::class, 'index'])->name('budget-report');
        Route::get('/budget-report/export', [App\Http\Controllers\Accounting\Reports\BudgetReportController::class, 'export'])->name('budget-report.export');
        Route::get('/budget-report/export-pdf', [App\Http\Controllers\Accounting\Reports\BudgetReportController::class, 'exportPdf'])->name('budget-report.export-pdf');
    });

    // Transaction Routes
    Route::get('/transactions/double-entries/{accountId}', [App\Http\Controllers\TransactionController::class, 'doubleEntries'])->name('transactions.doubleEntries');
    Route::get('/transactions/details/{transactionId}/{transactionType?}', [App\Http\Controllers\TransactionController::class, 'showTransactionDetails'])->name('transactions.details');






});

////////////////////////////////////////////// END ACCOUNTING MANAGEMENT ///////////////////////////////////////////

////////////////////////////////////////////// INVENTORY MANAGEMENT ///////////////////////////////////////////

Route::prefix('inventory')->name('inventory.')->middleware(['auth', 'company.scope', 'check.inventory.cost.method'])->group(function () {
    // Inventory Management Dashboard
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    
    // Inventory Items
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::post('/items/import', [ItemController::class, 'import'])->name('items.import');
    Route::get('/items/download-template', [ItemController::class, 'downloadTemplate'])->name('items.download-template');
    Route::get('/items/{encodedId}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/items/{encodedId}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{encodedId}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{encodedId}', [ItemController::class, 'destroy'])->name('items.destroy');

    // Inventory Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Stock Movements
    Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');
    Route::get('/movements/create', [MovementController::class, 'create'])->name('movements.create');
    Route::post('/movements', [MovementController::class, 'store'])->name('movements.store');
    Route::get('/movements/{movement}', [MovementController::class, 'show'])->name('movements.show');
    Route::get('/movements/{movement}/edit', [MovementController::class, 'edit'])->name('movements.edit');
    Route::put('/movements/{movement}', [MovementController::class, 'update'])->name('movements.update');
    Route::delete('/movements/{movement}', [MovementController::class, 'destroy'])->name('movements.destroy');

    // Transfers
    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
    Route::get('/transfers/{transfer}/edit', [TransferController::class, 'edit'])->name('transfers.edit');
    Route::put('/transfers/{transfer}', [TransferController::class, 'update'])->name('transfers.update');
    Route::delete('/transfers/{transfer}', [TransferController::class, 'destroy'])->name('transfers.destroy');
});

// API Routes for AJAX calls
Route::get('/api/branches/{branch}/locations', function($branchId) {
    $locations = \App\Models\InventoryLocation::where('branch_id', $branchId)
        ->where('is_active', true)
        ->select('id', 'name')
        ->orderBy('name')
        ->get();
    
    return response()->json($locations);
})->name('api.branches.locations');

////////////////////////////////////////////// END INVENTORY MANAGEMENT ///////////////////////////////////////////

////////////////////////////////////////////// PURCHASE MANAGEMENT ///////////////////////////////////////////

Route::prefix('purchases')->name('purchases.')->middleware(['auth', 'company.scope', 'check.inventory.cost.method'])->group(function () {
    Route::get('/', [PurchaseController::class, 'index'])->name('index');
});

////////////////////////////////////////////// END PURCHASE MANAGEMENT ///////////////////////////////////////////

////////////////////////////////////////////// CUSTOMER MANAGEMENT ///////////////////////////////////////////

Route::middleware(['auth'])->group(function () {
    // Customer routes
    Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/penalty', [CustomerController::class, 'penaltList'])->name('customers.penalty');
    Route::get('customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');

    // Bulk upload routes (must come before parameterized routes)
    Route::get('customers/bulk-upload', [CustomerController::class, 'bulkUpload'])->name('customers.bulk-upload');
    Route::post('customers/bulk-upload', [CustomerController::class, 'bulkUploadStore'])->name('customers.bulk-upload.store');
    Route::get('customers/download-sample', [CustomerController::class, 'downloadSample'])->name('customers.download-sample');

    // Parameterized routes (must come after specific routes)
    Route::get('customers/{encodedId}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('customers/{encodedId}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('customers/{encodedId}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('customers/{encodedId}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    
    // Customer DataTable routes
    Route::get('customers/{encodedId}/deposits-datatable', [CustomerController::class, 'cashDepositsDataTable'])->name('customers.deposits.datatable');
Route::get('customers/{encodedId}/invoices-datatable', [CustomerController::class, 'unpaidInvoicesDataTable'])->name('customers.invoices.datatable');
Route::get('api/customers/{id}/cash-deposits', [CustomerController::class, 'getCashDeposits'])->name('api.customers.cash-deposits');
});

////////////////////////////////////////////// END CUSTOMER MANAGEMENT ///////////////////////////////////////////

////////////////////////////////////////////// CASH DEPOSITS MANAGEMENT ///////////////////////////////////////////

Route::middleware(['auth', 'company.scope'])->prefix('cash_deposits')->group(function () {
    // Debug route to check user context
    Route::get('/debug-user', function () {
        $user = auth()->user();
        return response()->json([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'branch_id' => $user->branch_id,
            'company_id' => $user->company_id,
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'has_delete_permission' => $user->can('delete cash deposit'),
            'current_company_id' => config('app.current_company_id'),
            'current_branch_id' => config('app.current_branch_id'),
        ]);
    })->name('cash_deposits.debug');


    Route::get('/', [CashDepositController::class, 'index'])->name('cash_deposits.index');
    Route::get('/create', [CashDepositController::class, 'create'])->name('cash_deposits.create');
    Route::post('/', [CashDepositController::class, 'store'])->name('cash_deposits.store');
    Route::get('/{CashDeposit}', [CashDepositController::class, 'show'])->name('cash_deposits.show');
    Route::get('/{CashDeposit}/edit', [CashDepositController::class, 'edit'])->name('cash_deposits.edit');
    Route::delete('/{CashDeposit}/delete', [CashDepositController::class, 'destroy'])->name('cash_deposits.destroy');
    Route::put('/{CashDeposit}', [CashDepositController::class, 'update'])->name('cash_deposits.update');
    Route::get('/customer/{encodedCustomerId}/transactions', [CashDepositController::class, 'customerTransactions'])->name('cash_deposits.customer_transactions');
    Route::get('/customer/{encodedCustomerId}/transactions-datatable', [CashDepositController::class, 'customerTransactionsDataTable'])->name('cash_deposits.customer_transactions.datatable');


    // Direct Receipt and Payment Routes for Cash Deposit
    Route::get('/receipts/{receipt}/edit', [CashDepositController::class, 'editReceipt'])->name('receipts.edit');
    Route::put('/receipts/{receipt}', [CashDepositController::class, 'updateReceipt'])->name('receipts.update');
    Route::delete('/receipts/{receipt}', [CashDepositController::class, 'deleteReceipt'])->name('receipts.destroy');

    Route::get('/payments/{payment}/edit', [CashDepositController::class, 'editPayment'])->name('payments.edit');
    Route::put('/payments/{payment}', [CashDepositController::class, 'updatePayment'])->name('payments.update');
    Route::delete('/payments/{payment}', [CashDepositController::class, 'deletePayment'])->name('payments.destroy');

    // Deposit and Withdrawal routes
    Route::get('/{CashDeposit}/deposit', [CashDepositController::class, 'deposit'])->name('cash_deposits.deposit');
    Route::post('/deposit-store', [CashDepositController::class, 'depositStore'])->name('cash_deposits.depositStore');
    Route::get('/{CashDeposit}/withdraw', [CashDepositController::class, 'withdraw'])->name('cash_deposits.withdraw');
    Route::post('/withdraw-store', [CashDepositController::class, 'withdrawStore'])->name('cash_deposits.withdrawStore');
});

////////////////////////////////////////////// END CASH DEPOSITS MANAGEMENT ///////////////////////////////////////////



// Chat routes
Route::middleware(['auth'])->group(function () {
    Route::get('/chat', [App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/messages/{user}', [App\Http\Controllers\ChatController::class, 'fetchMessages'])->name('chat.messages');
    Route::post('/chat/send', [App\Http\Controllers\ChatController::class, 'sendMessage'])->name('chat.send');
    Route::post('/chat/mark-read', [App\Http\Controllers\ChatController::class, 'markAsRead'])->name('chat.mark-read');
    Route::get('/chat/unread-count', [App\Http\Controllers\ChatController::class, 'getUnreadCount'])->name('chat.unread-count');
    Route::post('/chat/clear', [App\Http\Controllers\ChatController::class, 'clearChat'])->name('chat.clear');
    Route::get('/chat/online-users', [App\Http\Controllers\ChatController::class, 'getOnlineUsers'])->name('chat.online-users');
    Route::get('/chat/download/{messageId}', [App\Http\Controllers\ChatController::class, 'downloadFile'])->name('chat.download');
});

////////////////////////////////////////////// SALES MANAGEMENT ///////////////////////////////////////////

Route::prefix('sales')->name('sales.')->middleware(['auth', 'company.scope', 'check.inventory.cost.method'])->group(function () {
    Route::get('/', [App\Http\Controllers\Sales\SalesController::class, 'index'])->name('index');
    
    // Test endpoint for debugging
    Route::get('/test-auth', function () {
        return response()->json([
            'authenticated' => auth()->check(),
            'user' => auth()->user(),
            'proformas_count' => App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->count()
        ]);
    })->name('test-auth');
    
                    // Sales Proforma Routes
                Route::resource('proformas', SalesProformaController::class);
                Route::get('proformas/item-details/{id}', [SalesProformaController::class, 'getItemDetails'])->name('proformas.item-details');
                Route::patch('proformas/{id}/status', [SalesProformaController::class, 'updateStatus'])->name('proformas.update-status');
                Route::post('proformas/{id}/convert', [SalesProformaController::class, 'convertToDocument'])->name('proformas.convert');
                Route::get('proformas/{id}/export-pdf', [SalesProformaController::class, 'exportPdf'])->name('proformas.export-pdf');
                
                // Sales Order Routes
Route::resource('orders', SalesOrderController::class);
Route::get('orders/item-details/{id}', [SalesOrderController::class, 'getItemDetails'])->name('orders.item-details');
Route::patch('orders/{id}/update-status', [SalesOrderController::class, 'updateStatus'])->name('orders.update-status');
Route::get('orders/convert-from-proforma/{proformaId}', [SalesOrderController::class, 'convertFromProforma'])->name('orders.convert-from-proforma');
Route::post('orders/{id}/convert-to-invoice', [SalesOrderController::class, 'convertToInvoice'])->name('orders.convert-to-invoice');
Route::post('orders/{id}/convert-to-delivery', [SalesOrderController::class, 'convertToDelivery'])->name('orders.convert-to-delivery');
Route::post('orders/{id}/convert-to-cash', [SalesOrderController::class, 'convertToCash'])->name('orders.convert-to-cash');

// Sales Invoice Routes
    Route::get('invoices', [SalesInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [SalesInvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices', [SalesInvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{encodedId}', [SalesInvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{encodedId}/edit', [SalesInvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('invoices/{encodedId}', [SalesInvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('invoices/{encodedId}', [SalesInvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::post('invoices/{encodedId}/send-email', [SalesInvoiceController::class, 'sendEmail'])->name('invoices.send-email');
    
    Route::get('invoices/item-details/{id}', [SalesInvoiceController::class, 'getInventoryItem'])->name('invoices.item-details');
Route::get('invoices/sales-order/{orderId}/details', [SalesInvoiceController::class, 'getSalesOrderDetails'])->name('invoices.sales-order-details');
Route::post('invoices/convert-from-order/{orderId}', [SalesInvoiceController::class, 'convertFromOrder'])->name('invoices.convert-from-order');
    Route::get('invoices/{encodedId}/payment', [SalesInvoiceController::class, 'showPaymentForm'])->name('invoices.payment-form');
Route::post('invoices/{encodedId}/payment', [SalesInvoiceController::class, 'recordPayment'])->name('invoices.record-payment');
Route::get('invoices/{encodedId}/export-pdf', [SalesInvoiceController::class, 'exportPdf'])->name('invoices.export-pdf');
Route::get('invoices/payment/{paymentId}/edit', [SalesInvoiceController::class, 'editPayment'])->name('invoices.payment.edit');
Route::put('invoices/payment/{paymentId}', [SalesInvoiceController::class, 'updatePayment'])->name('invoices.payment.update');
Route::get('invoices/receipt/{receiptId}/edit', [SalesInvoiceController::class, 'editReceipt'])->name('invoices.receipt.edit');
Route::put('invoices/receipt/{receiptId}', [SalesInvoiceController::class, 'updateReceipt'])->name('invoices.receipt.update');
Route::post('invoices/{encodedId}/reverse-payment', [SalesInvoiceController::class, 'reversePayment'])->name('invoices.reverse-payment');
Route::delete('invoices/{encodedId}/payment', [SalesInvoiceController::class, 'deletePayment'])->name('invoices.delete-payment');
Route::delete('invoices/payment/{encodedId}', [SalesInvoiceController::class, 'deleteInvoicePayment'])->name('invoices.delete-invoice-payment');
Route::get('invoices/customer/{customerId}/cash-deposits', [SalesInvoiceController::class, 'getCustomerCashDeposits'])->name('invoices.customer-cash-deposits');
Route::post('invoices/{encodedId}/apply-late-fees', [SalesInvoiceController::class, 'applyLatePaymentFees'])->name('invoices.apply-late-fees');

// Credit Note Routes
Route::resource('credit-notes', CreditNoteController::class);
Route::post('credit-notes/{encodedId}/approve', [CreditNoteController::class, 'approve'])->name('credit-notes.approve');
Route::post('credit-notes/{encodedId}/cancel', [CreditNoteController::class, 'cancel'])->name('credit-notes.cancel');
Route::post('credit-notes/{encodedId}/apply', [CreditNoteController::class, 'apply'])->name('credit-notes.apply');
Route::post('credit-notes/{encodedId}/apply-to-invoice', [CreditNoteController::class, 'applyToInvoice'])->name('credit-notes.apply-to-invoice');
Route::post('credit-notes/{encodedId}/process-refund', [CreditNoteController::class, 'processRefund'])->name('credit-notes.process-refund');
Route::get('credit-notes/customer/{customerId}/invoices', [CreditNoteController::class, 'getCustomerInvoices'])->name('credit-notes.customer-invoices');
Route::get('credit-notes/customer/{customerId}/available-invoices', [CreditNoteController::class, 'getAvailableInvoices'])->name('credit-notes.available-invoices');
Route::get('credit-notes/invoice/{invoiceId}/items', [CreditNoteController::class, 'getInvoiceItems'])->name('credit-notes.invoice-items');
Route::get('credit-notes/item-details/{id}', [CreditNoteController::class, 'getInventoryItem'])->name('credit-notes.item-details');
Route::get('credit-notes/statistics', [CreditNoteController::class, 'getStatistics'])->name('credit-notes.statistics');

// Debug route for credit note testing
Route::post('credit-notes/test-debug', [CreditNoteController::class, 'testDebug'])->name('credit-notes.test-debug');

// Cash Sales Routes
Route::get('cash-sales/customer/{customerId}/cash-deposits', [CashSaleController::class, 'getCustomerCashDeposits'])->name('cash-sales.customer-cash-deposits');
Route::get('cash-sales/item-details/{id}', [CashSaleController::class, 'getInventoryItem'])->name('cash-sales.item-details');
Route::get('cash-sales/{encodedId}/print', [CashSaleController::class, 'print'])->name('cash-sales.print');
Route::resource('cash-sales', CashSaleController::class);

// POS Sales Routes
Route::get('pos', [PosSaleController::class, 'index'])->name('pos.index');
Route::post('pos', [PosSaleController::class, 'store'])->name('pos.store');
Route::get('pos/list', [PosSaleController::class, 'list'])->name('pos.list');
Route::get('pos/statistics', [PosSaleController::class, 'statistics'])->name('pos.statistics');
Route::get('pos/{encodedId}', [PosSaleController::class, 'show'])->name('pos.show');
Route::get('pos/{encodedId}/edit', [PosSaleController::class, 'edit'])->name('pos.edit');
Route::put('pos/{encodedId}', [PosSaleController::class, 'update'])->name('pos.update');
Route::get('pos/{encodedId}/receipt', [PosSaleController::class, 'printReceipt'])->name('pos.receipt');
Route::delete('pos/{encodedId}/void', [PosSaleController::class, 'void'])->name('pos.void');
Route::post('pos/item-details', [PosSaleController::class, 'getItemDetails'])->name('pos.item-details');

// Legacy POS routes (for backward compatibility)
Route::resource('pos-sales', PosSaleController::class);
Route::get('pos-sales/item-details/{id}', [PosSaleController::class, 'getInventoryItem'])->name('pos-sales.item-details');
Route::get('pos-sales/{encodedId}/print', [PosSaleController::class, 'print'])->name('pos-sales.print');
Route::post('pos-sales/{encodedId}/mark-printed', [PosSaleController::class, 'markReceiptPrinted'])->name('pos-sales.mark-printed');

// Delivery Routes
Route::resource('deliveries', DeliveryController::class);
Route::patch('deliveries/{id}/start-picking', [DeliveryController::class, 'startPicking'])->name('deliveries.start-picking');
Route::patch('deliveries/{id}/complete-picking', [DeliveryController::class, 'completePicking'])->name('deliveries.complete-picking');
Route::patch('deliveries/{id}/start-delivery', [DeliveryController::class, 'startDelivery'])->name('deliveries.start-delivery');
Route::patch('deliveries/{id}/complete-delivery', [DeliveryController::class, 'completeDelivery'])->name('deliveries.complete-delivery');
Route::get('deliveries/{id}/generate-note', [DeliveryController::class, 'generateDeliveryNote'])->name('deliveries.generate-note');
Route::get('deliveries/convert-from-order/{orderId}', [DeliveryController::class, 'convertFromOrder'])->name('deliveries.convert-from-order');
});

////////////////////////////////////////////// END SALES MANAGEMENT ///////////////////////////////////////////

Route::post('/logout', function () {
    Auth::logout();
    return redirect('/')->with('success', 'You are successfully logout.');
})->middleware('auth');

// Exchange Rate API Routes
Route::prefix('api/exchange-rates')->group(function () {
    Route::get('/rate', [App\Http\Controllers\Api\ExchangeRateController::class, 'getRate'])->name('api.exchange-rates.rate');
    Route::get('/convert', [App\Http\Controllers\Api\ExchangeRateController::class, 'convertAmount'])->name('api.exchange-rates.convert');
    Route::get('/history', [App\Http\Controllers\Api\ExchangeRateController::class, 'getHistory'])->name('api.exchange-rates.history');
    Route::get('/currencies', [App\Http\Controllers\Api\ExchangeRateController::class, 'getSupportedCurrencies'])->name('api.exchange-rates.currencies');
    Route::post('/clear-cache', [App\Http\Controllers\Api\ExchangeRateController::class, 'clearCache'])->name('api.exchange-rates.clear-cache');
});

// Currency Reports Routes
Route::prefix('reports/currency')->group(function () {
    Route::get('/', [App\Http\Controllers\Reports\Sales\CurrencyReportController::class, 'index'])->name('reports.currency.index');
    Route::get('/summary', [App\Http\Controllers\Reports\Sales\CurrencyReportController::class, 'summary'])->name('reports.currency.summary');
    Route::get('/comparison', [App\Http\Controllers\Reports\Sales\CurrencyReportController::class, 'comparison'])->name('reports.currency.comparison');
    Route::get('/exchange-rate-analysis', [App\Http\Controllers\Reports\Sales\CurrencyReportController::class, 'exchangeRateAnalysis'])->name('reports.currency.exchange-rate-analysis');
    Route::get('/export-pdf', [App\Http\Controllers\Reports\Sales\CurrencyReportController::class, 'exportPdf'])->name('reports.currency.export-pdf');
});
