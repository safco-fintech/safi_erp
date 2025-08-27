<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Vinkla\Hashids\Facades\Hashids;

use App\Models\Inventory\Item;
use App\Models\Inventory\Category;
use App\Models\Inventory\Movement;
use App\Models\InventoryLocation;
use App\Models\ChartAccount;
use App\Models\GlTransaction;
use App\Models\AccountClass;
use App\Models\AccountClassGroup;
use App\Services\InventoryCostService;
use App\Models\InventoryCostLayer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Yajra\DataTables\Facades\DataTables;

class ItemController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Item::class);
        
        if ($request->ajax()) {
            $items = Item::with(['category', 'location'])
                ->where('branch_id', Auth::user()->branch_id)
                ->select('inventory_items.*');

            return DataTables::of($items)
                ->addColumn('category_name', function ($item) {
                    return $item->category_name;
                })
                ->addColumn('location_name', function ($item) {
                    return $item->location_name;
                })
                ->addColumn('status_badge', function ($item) {
                    return $item->status_badge;
                })
                ->addColumn('actions', function ($item) {
                    return $item->actions;
                })
                ->rawColumns(['status_badge', 'actions'])
                ->make(true);
        }

        // Get categories and locations for import modal
        $categories = Category::where('branch_id', Auth::user()->branch_id)->get();
        $locations = InventoryLocation::where('branch_id', Auth::user()->branch_id)->get();

        return view('inventory.items.index', compact('categories', 'locations'));
    }

    public function create()
    {
        $this->authorize('create', Item::class);
        $categories = Category::where('branch_id', Auth::user()->branch_id)->get();
        $locations = InventoryLocation::where('branch_id', Auth::user()->branch_id)->get();
        
        // Get accounts for dropdowns based on account classes with company filtering
        $companyId = Auth::user()->company_id;
        
        $inventoryAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->where('name', 'Assets');
        })->get();

        $salesAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Revenue', 'Income']);
        })->get();

        $costAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->where('name', 'Expenses');
        })->get();

        $vatAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $withholdingTaxAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $discountAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Expenses']);
        })->get();

        $withholdingTaxExpenseAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Expenses']);
        })->get();

        $purchasePayableAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $discountIncomeAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Revenue', 'Income']);
        })->get();

        return view('inventory.items.create', compact('categories', 'locations', 'inventoryAccounts', 'salesAccounts', 'costAccounts', 'vatAccounts', 'withholdingTaxAccounts', 'withholdingTaxExpenseAccounts', 'purchasePayableAccounts', 'discountAccounts', 'discountIncomeAccounts'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Item::class);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:inventory_items,code',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:inventory_categories,id',
            'location_id' => 'nullable|exists:inventory_locations,id',
            'item_type' => 'required|in:product,service',
            'unit_of_measure' => 'nullable|string|max:50',
            'cost_price' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'minimum_stock' => 'nullable|integer|min:0',
            'maximum_stock' => 'nullable|integer|min:0',
            'reorder_level' => 'nullable|integer|min:0',
            'inventory_account_id' => 'nullable|exists:chart_accounts,id',
            'sales_account_id' => 'required|exists:chart_accounts,id',
            'cost_account_id' => 'nullable|exists:chart_accounts,id',
            'vat_account_id' => 'nullable|exists:chart_accounts,id',
            'withholding_tax_account_id' => 'nullable|exists:chart_accounts,id',
            'discount_account_id' => 'nullable|exists:chart_accounts,id',
            'is_active' => 'nullable|boolean',
            'track_stock' => 'nullable|boolean',
            'withholding_tax_expense_account_id' => 'nullable|exists:chart_accounts,id',
            'purchase_payable_account_id' => 'nullable|exists:chart_accounts,id',
            'discount_income_account_id' => 'nullable|exists:chart_accounts,id',
            'is_withholding_receivable' => 'nullable|boolean',
            'has_opening_balance' => 'nullable|boolean',
            'opening_balance_quantity' => 'nullable|numeric|min:0',
            'opening_balance_value' => 'nullable|numeric|min:0',
        ]);

        // Validate opening balance fields if has_opening_balance is checked
        if ($request->boolean('has_opening_balance')) {
            $request->validate([
                'opening_balance_quantity' => 'required|numeric|min:0',
                'cost_price' => 'required|numeric|min:0',
                'inventory_account_id' => 'required|exists:chart_accounts,id',
            ], [
                'opening_balance_quantity.required' => 'Opening balance quantity is required when opening balance is enabled.',
                'cost_price.required' => 'Cost price is required when opening balance is enabled.',
                'inventory_account_id.required' => 'Inventory account is required when opening balance is enabled.',
            ]);
        }

        try {
            DB::beginTransaction();

            // Calculate initial stock based on opening balance
            $initialStock = 0;
            if ($request->boolean('has_opening_balance')) {
                $initialStock = $request->opening_balance_quantity;
            }

            // Calculate opening balance value automatically
            $openingBalanceValue = 0;
            if ($request->boolean('has_opening_balance') && $request->opening_balance_quantity > 0) {
                $openingBalanceValue = $request->opening_balance_quantity * $request->cost_price;
            }

            $item = Item::create([
                'branch_id' => Auth::user()->branch_id,
                'name' => $request->name,
                'code' => $request->code,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'location_id' => $request->location_id,
                'item_type' => $request->item_type,
                'unit_of_measure' => $request->unit_of_measure,
                'cost_price' => $request->cost_price,
                'unit_price' => $request->unit_price,
                'minimum_stock' => $request->minimum_stock,
                'maximum_stock' => $request->maximum_stock,
                'reorder_level' => $request->reorder_level,
                'current_stock' => $initialStock,
                'inventory_account_id' => $request->inventory_account_id,
                'sales_account_id' => $request->sales_account_id,
                'cost_account_id' => $request->cost_account_id,
                'vat_account_id' => $request->vat_account_id,
                'withholding_tax_account_id' => $request->withholding_tax_account_id,
                'withholding_tax_expense_account_id' => $request->withholding_tax_expense_account_id,
                'purchase_payable_account_id' => $request->purchase_payable_account_id,
                'discount_account_id' => $request->discount_account_id,
                'discount_income_account_id' => $request->discount_income_account_id,
                'is_withholding_receivable' => $request->boolean('is_withholding_receivable', false),
                'is_active' => $request->boolean('is_active', true),
                'track_stock' => $request->boolean('track_stock', true),
                'has_opening_balance' => $request->boolean('has_opening_balance', false),
                'opening_balance_quantity' => $request->opening_balance_quantity ?? 0,
                'opening_balance_value' => $openingBalanceValue,
            ]);

            // Create opening balance GL transactions if enabled
            if ($request->boolean('has_opening_balance') && $request->opening_balance_quantity > 0) {
                $this->createOpeningBalanceTransactions($item, $request->opening_balance_quantity, $openingBalanceValue);
            }

            // Create inventory movement for opening balance
            if ($request->boolean('has_opening_balance') && $request->opening_balance_quantity > 0) {
                $this->createOpeningBalanceMovement($item, $request->opening_balance_quantity);
            }

            DB::commit();

            return redirect()->route('inventory.items.index')
                ->with('success', 'Inventory item created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create inventory item: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show($encodedId)
    {
        $decoded = Hashids::decode($encodedId);
        $itemId = !empty($decoded) ? $decoded[0] : null;
        
        if (!$itemId) {
            return redirect()->route('inventory.items.index')
                ->with('error', 'Invalid item ID');
        }

        $item = Item::findOrFail($itemId);
        $this->authorize('view', $item);
        
        $item->load(['category', 'inventoryAccount', 'salesAccount', 'costAccount', 'vatAccount', 'withholdingTaxAccount', 'withholdingTaxExpenseAccount', 'purchasePayableAccount', 'discountAccount', 'discountIncomeAccount', 'movements' => function($query) {
            $query->latest()->limit(10);
        }]);

        // Get cost layer information
        $costService = new InventoryCostService();
        $inventoryValue = $costService->getInventoryValue($item->id);
        
        // Get recent cost layers for display
        $costLayers = InventoryCostLayer::where('item_id', $item->id)
            ->where('remaining_quantity', '>', 0)
            ->where('is_consumed', false)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->limit(10)
            ->get();

        return view('inventory.items.show', compact('item', 'inventoryValue', 'costLayers'));
    }

    public function edit($encodedId)
    {
        $decoded = Hashids::decode($encodedId);
        $itemId = !empty($decoded) ? $decoded[0] : null;
        
        if (!$itemId) {
            return redirect()->route('inventory.items.index')
                ->with('error', 'Invalid item ID');
        }

        $item = Item::findOrFail($itemId);
        $this->authorize('update', $item);
        
        $categories = Category::where('branch_id', Auth::user()->branch_id)->get();
        $locations = InventoryLocation::where('branch_id', Auth::user()->branch_id)->get();
        
        // Get accounts for dropdowns based on account classes with company filtering
        $companyId = Auth::user()->company_id;
        
        $inventoryAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->where('name', 'Assets');
        })->get();

        $salesAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Revenue', 'Income']);
        })->get();

        $costAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->where('name', 'Expenses');
        })->get();

        $vatAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $withholdingTaxAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $discountAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Expenses']);
        })->get();

        $withholdingTaxExpenseAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Expenses']);
        })->get();

        $purchasePayableAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Liabilities']);
        })->get();

        $discountIncomeAccounts = ChartAccount::whereHas('accountClassGroup', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->whereHas('accountClassGroup.accountClass', function ($query) {
            $query->whereIn('name', ['Revenue', 'Income']);
        })->get();

        return view('inventory.items.edit', compact('item', 'categories', 'locations', 'inventoryAccounts', 'salesAccounts', 'costAccounts', 'vatAccounts', 'withholdingTaxAccounts', 'withholdingTaxExpenseAccounts', 'purchasePayableAccounts', 'discountAccounts', 'discountIncomeAccounts'));
    }

    public function update(Request $request, $encodedId)
    {
        $itemId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$itemId) {
            return redirect()->route('inventory.items.index')
                ->with('error', 'Invalid item ID');
        }

        $item = Item::findOrFail($itemId);
        $this->authorize('update', $item);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:inventory_items,code,' . $item->id,
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:inventory_categories,id',
            'location_id' => 'nullable|exists:inventory_locations,id',
            'item_type' => 'required|in:product,service',
            'unit_of_measure' => 'nullable|string|max:50',
            'cost_price' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'minimum_stock' => 'nullable|integer|min:0',
            'maximum_stock' => 'nullable|integer|min:0',
            'reorder_level' => 'nullable|integer|min:0',
            'inventory_account_id' => 'nullable|exists:chart_accounts,id',
            'sales_account_id' => 'required|exists:chart_accounts,id',
            'cost_account_id' => 'nullable|exists:chart_accounts,id',
            'vat_account_id' => 'nullable|exists:chart_accounts,id',
            'withholding_tax_account_id' => 'nullable|exists:chart_accounts,id',
            'discount_account_id' => 'nullable|exists:chart_accounts,id',
            'is_active' => 'nullable|boolean',
            'track_stock' => 'nullable|boolean',
            'withholding_tax_expense_account_id' => 'nullable|exists:chart_accounts,id',
            'purchase_payable_account_id' => 'nullable|exists:chart_accounts,id',
            'discount_income_account_id' => 'nullable|exists:chart_accounts,id',
            'is_withholding_receivable' => 'nullable|boolean',
            'has_opening_balance' => 'nullable|boolean',
            'opening_balance_quantity' => 'nullable|numeric|min:0',
        ]);

        // Validate opening balance fields if has_opening_balance is checked
        if ($request->boolean('has_opening_balance')) {
            $request->validate([
                'opening_balance_quantity' => 'required|numeric|min:0',
                'cost_price' => 'required|numeric|min:0',
                'inventory_account_id' => 'required|exists:chart_accounts,id',
            ], [
                'opening_balance_quantity.required' => 'Opening balance quantity is required when opening balance is enabled.',
                'cost_price.required' => 'Cost price is required when opening balance is enabled.',
                'inventory_account_id.required' => 'Inventory account is required when opening balance is enabled.',
            ]);
        }

        try {
            DB::beginTransaction();

            // Calculate opening balance value automatically
            $openingBalanceValue = 0;
            if ($request->boolean('has_opening_balance') && $request->opening_balance_quantity > 0) {
                $openingBalanceValue = $request->opening_balance_quantity * $request->cost_price;
            }

            // Check if opening balance is being added for the first time
            $isAddingOpeningBalance = $request->boolean('has_opening_balance') && 
                                    !$item->has_opening_balance && 
                                    $request->opening_balance_quantity > 0;

            $item->update([
                'name' => $request->name,
                'code' => $request->code,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'location_id' => $request->location_id,
                'item_type' => $request->item_type,
                'unit_of_measure' => $request->unit_of_measure,
                'cost_price' => $request->cost_price,
                'unit_price' => $request->unit_price,
                'minimum_stock' => $request->minimum_stock,
                'maximum_stock' => $request->maximum_stock,
                'reorder_level' => $request->reorder_level,
                'inventory_account_id' => $request->inventory_account_id,
                'sales_account_id' => $request->sales_account_id,
                'cost_account_id' => $request->cost_account_id,
                'vat_account_id' => $request->vat_account_id,
                'withholding_tax_account_id' => $request->withholding_tax_account_id,
                'withholding_tax_expense_account_id' => $request->withholding_tax_expense_account_id,
                'purchase_payable_account_id' => $request->purchase_payable_account_id,
                'discount_account_id' => $request->discount_account_id,
                'discount_income_account_id' => $request->discount_income_account_id,
                'is_withholding_receivable' => $request->boolean('is_withholding_receivable', false),
                'is_active' => $request->boolean('is_active', true),
                'track_stock' => $request->boolean('track_stock', true),
                'has_opening_balance' => $request->boolean('has_opening_balance', false),
                'opening_balance_quantity' => $request->opening_balance_quantity ?? 0,
                'opening_balance_value' => $openingBalanceValue,
            ]);

            // Create opening balance GL transactions and movements if being added for the first time
            if ($isAddingOpeningBalance) {
                $this->createOpeningBalanceTransactions($item, $request->opening_balance_quantity, $openingBalanceValue);
                $this->createOpeningBalanceMovement($item, $request->opening_balance_quantity);
                
                // Update current stock to include opening balance
                $item->update(['current_stock' => $request->opening_balance_quantity]);
            }

            DB::commit();

            return redirect()->route('inventory.items.index')
                ->with('success', 'Inventory item updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update inventory item: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy($encodedId)
    {
        $itemId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$itemId) {
            return redirect()->route('inventory.items.index')
                ->with('error', 'Invalid item ID');
        }

        $item = Item::findOrFail($itemId);
        $this->authorize('delete', $item);
        
        // Check if item has any stock movements
        if ($item->movements()->exists()) {
            return back()->with('error', 'Cannot delete item with existing stock movements.');
        }

        $item->delete();

        return redirect()->route('inventory.items.index')
            ->with('success', 'Inventory item deleted successfully.');
    }

    public function import(Request $request)
    {
        $this->authorize('create', Item::class);
        
        $request->validate([
            'location_id' => 'required|exists:inventory_locations,id',
            'category_id' => 'required|exists:inventory_categories,id',
            'item_type' => 'required|in:product,service',
            'csv_file' => 'required|file|mimes:csv,txt|max:2048'
        ]);

        // Check if inventory settings table exists and has default accounts
        $defaultAccounts = $this->getDefaultAccounts();
        if (!$defaultAccounts) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory settings table is empty. Please configure default accounts in inventory settings first.'
            ], 422);
        }

        try {
            $file = $request->file('csv_file');
            $csvData = array_map('str_getcsv', file($file->getRealPath()));
            $header = array_shift($csvData);

            // Validate CSV header
            $requiredColumns = ['name', 'code', 'unit_price'];
            $missingColumns = array_diff($requiredColumns, $header);
            
            if (!empty($missingColumns)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required columns: ' . implode(', ', $missingColumns)
                ], 422);
            }

            $imported = 0;
            $errors = [];
            
            foreach ($csvData as $rowIndex => $row) {
                if (count($row) !== count($header)) {
                    $errors[] = "Row " . ($rowIndex + 2) . ": Column count mismatch";
                    continue;
                }

                $data = array_combine($header, $row);
                
                // Skip empty rows
                if (empty(trim($data['name'])) || empty(trim($data['code']))) {
                    continue;
                }

                try {
                    Item::create([
                        'branch_id' => Auth::user()->branch_id,
                        'category_id' => $request->category_id,
                        'location_id' => $request->location_id,
                        'name' => trim($data['name']),
                        'code' => trim($data['code']),
                        'description' => isset($data['description']) ? trim($data['description']) : null,
                        'item_type' => $request->item_type,
                        'unit_of_measure' => isset($data['unit_of_measure']) ? trim($data['unit_of_measure']) : null,
                        'cost_price' => isset($data['cost_price']) && is_numeric($data['cost_price']) ? $data['cost_price'] : null,
                        'unit_price' => is_numeric($data['unit_price']) ? $data['unit_price'] : 0,
                        'minimum_stock' => isset($data['minimum_stock']) && is_numeric($data['minimum_stock']) ? $data['minimum_stock'] : null,
                        'maximum_stock' => isset($data['maximum_stock']) && is_numeric($data['maximum_stock']) ? $data['maximum_stock'] : null,
                        'reorder_level' => isset($data['reorder_level']) && is_numeric($data['reorder_level']) ? $data['reorder_level'] : null,
                        'current_stock' => 0,
                        'inventory_account_id' => $defaultAccounts['inventory_account_id'],
                        'sales_account_id' => $defaultAccounts['sales_account_id'],
                        'cost_account_id' => $defaultAccounts['cost_account_id'],
                        'is_active' => true,
                        'track_stock' => $request->item_type === 'product',
                    ]);
                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
                }
            }

            $message = "Successfully imported {$imported} items.";
            if (!empty($errors)) {
                $message .= " " . count($errors) . " errors occurred.";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'imported' => $imported,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="inventory_items_template.csv"',
        ];

        $columns = [
            'name',
            'code', 
            'description',
            'unit_of_measure',
            'cost_price',
            'unit_price',
            'minimum_stock',
            'maximum_stock',
            'reorder_level'
        ];

        // Sample beverage products data (Prices in TZS)
        $sampleData = [
            ['Coca Cola 500ml', 'CC500', 'Coca Cola soft drink 500ml bottle', 'bottles', '800', '1200', '50', '500', '100'],
            ['Pepsi 500ml', 'PP500', 'Pepsi soft drink 500ml bottle', 'bottles', '750', '1150', '50', '500', '100'],
            ['Sprite 500ml', 'SP500', 'Sprite lemon-lime drink 500ml bottle', 'bottles', '750', '1150', '40', '400', '80'],
            ['Fanta Orange 500ml', 'FO500', 'Fanta orange flavored drink 500ml bottle', 'bottles', '750', '1150', '40', '400', '80'],
            ['Mountain Dew 500ml', 'MD500', 'Mountain Dew citrus drink 500ml bottle', 'bottles', '850', '1250', '30', '300', '60'],
            ['Red Bull Energy 250ml', 'RB250', 'Red Bull energy drink 250ml can', 'cans', '1500', '2500', '20', '200', '40'],
            ['Monster Energy 500ml', 'ME500', 'Monster energy drink 500ml can', 'cans', '1800', '2800', '15', '150', '30'],
            ['Aquafina Water 500ml', 'AQ500', 'Aquafina purified water 500ml bottle', 'bottles', '300', '600', '100', '1000', '200'],
            ['Dasani Water 500ml', 'DS500', 'Dasani purified water 500ml bottle', 'bottles', '300', '600', '100', '1000', '200'],
            ['7UP 500ml', 'SU500', '7UP lemon-lime drink 500ml bottle', 'bottles', '750', '1150', '40', '400', '80'],
            ['Dr Pepper 500ml', 'DP500', 'Dr Pepper soft drink 500ml bottle', 'bottles', '800', '1200', '30', '300', '60'],
            ['Gatorade Sports Drink 500ml', 'GT500', 'Gatorade sports drink 500ml bottle', 'bottles', '1000', '1800', '25', '250', '50'],
            ['Powerade Sports Drink 500ml', 'PW500', 'Powerade sports drink 500ml bottle', 'bottles', '950', '1750', '25', '250', '50'],
            ['Juice Orange 1L', 'JO1L', 'Fresh orange juice 1 liter carton', 'cartons', '2000', '3500', '20', '200', '40'],
            ['Juice Apple 1L', 'JA1L', 'Fresh apple juice 1 liter carton', 'cartons', '2200', '3700', '20', '200', '40'],
            ['Iced Tea Lemon 500ml', 'IT500', 'Lemon flavored iced tea 500ml bottle', 'bottles', '900', '1500', '35', '350', '70'],
            ['Coffee Frappuccino 500ml', 'CF500', 'Coffee frappuccino drink 500ml bottle', 'bottles', '1200', '2000', '20', '200', '40'],
            ['Green Tea 500ml', 'GT500B', 'Unsweetened green tea 500ml bottle', 'bottles', '1000', '1600', '25', '250', '50'],
            ['Coconut Water 500ml', 'CW500', 'Natural coconut water 500ml bottle', 'bottles', '1500', '2500', '15', '150', '30'],
            ['Energy Shot 60ml', 'ES60', 'High caffeine energy shot 60ml bottle', 'bottles', '800', '1500', '50', '500', '100']
        ];

        $callback = function() use ($columns, $sampleData) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            
            // Add sample beverage data
            foreach ($sampleData as $row) {
                fputcsv($file, $row);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getDefaultAccounts()
    {
        // Get default accounts from inventory settings
        $inventoryAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_inventory_account')->value('value');
        $salesAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_sales_account')->value('value');
        $costAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_cost_account')->value('value');
        $vatAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_vat_account')->value('value');
        $withholdingTaxAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_account')->value('value');
        $withholdingTaxExpenseAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_expense_account')->value('value');
        $purchasePayableAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_purchase_payable_account')->value('value');
        $discountAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_discount_account')->value('value');
        $discountIncomeAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_discount_income_account')->value('value');
        $openingBalanceAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value');
        $isWithholdingReceivable = \App\Models\SystemSetting::where('key', 'inventory_default_is_withholding_receivable')->value('value') ?? false;

        // If no required settings found, return null to trigger error
        if (!$inventoryAccountId || !$salesAccountId || !$costAccountId) {
            return null;
        }

        // Verify required accounts exist
        $inventoryAccount = ChartAccount::find($inventoryAccountId);
        $salesAccount = ChartAccount::find($salesAccountId);
        $costAccount = ChartAccount::find($costAccountId);

        if (!$inventoryAccount || !$salesAccount || !$costAccount) {
            return null;
        }

        return [
            'inventory_account_id' => $inventoryAccountId,
            'sales_account_id' => $salesAccountId,
            'cost_account_id' => $costAccountId,
            'vat_account_id' => $vatAccountId,
            'withholding_tax_account_id' => $withholdingTaxAccountId,
            'withholding_tax_expense_account_id' => $withholdingTaxExpenseAccountId,
            'purchase_payable_account_id' => $purchasePayableAccountId,
            'discount_account_id' => $discountAccountId,
            'discount_income_account_id' => $discountIncomeAccountId,
            'opening_balance_account_id' => $openingBalanceAccountId,
            'is_withholding_receivable' => $isWithholdingReceivable,
        ];
    }

    /**
     * Create opening balance GL transactions
     */
    private function createOpeningBalanceTransactions($item, $quantity, $value)
    {
        if (!$item->inventory_account_id) {
            throw new \Exception('Inventory account is required for opening balance transactions.');
        }

        // Get opening balance account from inventory settings
        $openingBalanceAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value');
        
        if (!$openingBalanceAccountId) {
            throw new \Exception('Opening balance account is not configured in inventory settings.');
        }

        $openingBalanceAccount = ChartAccount::find($openingBalanceAccountId);
        if (!$openingBalanceAccount) {
            throw new \Exception('Opening balance account not found.');
        }

        // Use item ID as transaction ID
        $transactionId = $item->id;

        // Create debit entry (Inventory Asset)
        GlTransaction::create([
            'chart_account_id' => $item->inventory_account_id,
            'amount' => $value,
            'nature' => 'debit',
            'transaction_id' => $transactionId,
            'transaction_type' => 'opening_balance',
            'date' => now(),
            'description' => 'Opening balance - ' . $item->name,
            'branch_id' => auth()->user()->branch_id,
            'user_id' => auth()->id(),
        ]);

        // Create credit entry (Opening Balance Equity)
        GlTransaction::create([
            'chart_account_id' => $openingBalanceAccount->id,
            'amount' => $value,
            'nature' => 'credit',
            'transaction_id' => $transactionId,
            'transaction_type' => 'opening_balance',
            'date' => now(),
            'description' => 'Opening balance - ' . $item->name,
            'branch_id' => auth()->user()->branch_id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Create opening balance inventory movement
     */
    private function createOpeningBalanceMovement($item, $quantity)
    {
        $costService = new InventoryCostService();
        
        // Add to cost layers
        $costService->addInventory(
            $item->id,
            $quantity,
            $item->cost_price ?? 0,
            'opening_balance',
            'Opening Balance - ' . $item->code,
            now()->toDateString()
        );

        Movement::create([
            'item_id' => $item->id,
            'user_id' => auth()->id(),
            'movement_type' => 'inventory_in',
            'quantity' => $quantity,
            'unit_cost' => $item->cost_price ?? 0,
            'total_cost' => ($item->cost_price ?? 0) * $quantity,
            'balance_before' => 0,
            'balance_after' => $quantity,
            'reference' => 'Opening Balance - ' . $item->code,
            'notes' => 'Opening balance stock entry',
            'movement_date' => now()->toDateString(),
        ]);
    }
}
