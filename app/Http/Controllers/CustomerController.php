<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\CashDepositAccount;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\Company;


use App\Models\User;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

class CustomerController extends Controller
{
    // Display all customers
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $branchId = auth()->user()->branch_id;
            $customers = Customer::with(['branch', 'company'])
                ->where('branch_id', $branchId)
                ->latest();

            return datatables()->of($customers)
                ->addColumn('actions', function ($customer) {
                    $actions = '';
                    
                    if (auth()->user()->can('view customer profile')) {
                        $actions .= '<a href="' . route('customers.show', Hashids::encode($customer->id)) . '" class="btn btn-sm btn-outline-info me-1"><i class="bx bx-show"></i></a>';
                    }
                    
                    if (auth()->user()->can('edit customer')) {
                        $actions .= '<a href="' . route('customers.edit', Hashids::encode($customer->id)) . '" class="btn btn-sm btn-outline-primary me-1"><i class="bx bx-edit"></i></a>';
                    }
                    
                    if (auth()->user()->can('delete customer')) {
                        $actions .= '<form action="' . route('customers.destroy', Hashids::encode($customer->id)) . '" method="POST" class="d-inline-block delete-form">';
                        $actions .= csrf_field() . method_field('DELETE');
                        $actions .= '<button class="btn btn-sm btn-outline-danger" data-name="' . $customer->name . '"><i class="bx bx-trash"></i></button>';
                        $actions .= '</form>';
                    }
                    
                    return $actions;
                })
                ->addColumn('customer_avatar', function ($customer) {
                    return '<div class="d-flex align-items-center">
                        <div class="avatar avatar-sm bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center shadow" style="width:36px; height:36px;">
                            <span class="avatar-title text-white fw-bold" style="font-size:1.25rem;">' . strtoupper(substr($customer->name, 0, 1)) . '</span>
                        </div>
                        <div class="fw-bold">' . $customer->name . '</div>
                    </div>';
                })
                ->addColumn('formatted_credit_limit', function ($customer) {
                    return $customer->credit_limit ? number_format($customer->credit_limit, 2) : 'N/A';
                })
                ->editColumn('email', function ($customer) {
                    return $customer->email ?? 'N/A';
                })
                ->editColumn('branch.name', function ($customer) {
                    return $customer->branch ? $customer->branch->name : 'N/A';
                })
                ->rawColumns(['actions', 'customer_avatar'])
                ->make(true);
        }

        $branchId = auth()->user()->branch_id;
        $customerCount = Customer::where('branch_id', $branchId)->count();
        return view('customers.index', compact('customerCount'));
    }





    // Show form to create a new customer
    public function create()
    {
        $branches = Branch::all();
        $companies = Company::all();
        $registrars = User::all();
        $collateralTypes = CashDepositAccount::where('is_active', 1)->get();

        return view('customers.create', compact('branches', 'companies', 'registrars', 'collateralTypes'));
    }

    // Store a new customer
    public function store(Request $request)
    {
        // Basic validation rules
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|in:active,inactive,suspended',
            'credit_limit' => 'nullable|numeric|min:0',
            'company_name' => 'nullable|string|max:255',
            'company_registration_number' => 'nullable|string|max:100',
            'tin_number' => 'nullable|string|max:50',
            'vat_number' => 'nullable|string|max:50',
            'send_welcome_sms' => 'nullable|boolean',
        ];

        $validated = $request->validate($rules);

        // Prepare customer data
        $data = $request->except(['customerNo']);
        $password = 12345;
        $date = now()->toDateString();

        $data['customerNo'] = 100000 + (\App\Models\Customer::max('id') ?? 0) + 1;
        $data['password'] = Hash::make($password);
        $data['branch_id'] = auth()->user()->branch_id;
        $data['company_id'] = auth()->user()->company_id;
        
        $data['status'] = $request->status ?? 'active'; // Use status from request or default to active



        DB::beginTransaction();
        try {
            $customer = \App\Models\Customer::create($data);

 
            // Send welcome SMS if requested
            if ($request->has('send_welcome_sms') && $request->send_welcome_sms) {
                try {
                    $this->sendWelcomeSMS($customer);
                } catch (\Exception $e) {
                    // Log the SMS error but don't fail the customer creation
                    \Log::error('Failed to send welcome SMS: ' . $e->getMessage());
                }
            }

            DB::commit();
            return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create customer: ' . $e->getMessage());
        }
    }


    // Display one customer
    public function show($encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404);
        }

        $customer = Customer::with([
            'collaterals.type', 
            'salesOrders',
            'salesProformas',
            'salesInvoices',
            'salesDeliveries',
            'payments',
            'receipts',
            'journals',
            'glTransactions'
        ])->findOrFail($id);

        // If it's an AJAX request, return JSON
        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'customer' => $customer
            ]);
        }

        return view('customers.show', compact('customer'));
    }

    // DataTable for customer cash deposits
    public function cashDepositsDataTable($encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404);
        }

        $customer = Customer::findOrFail($id);
        $deposits = $customer->collaterals()->with('type');

        return datatables()->of($deposits)
            ->addColumn('type_name', function ($deposit) {
                return $deposit->type->name ?? 'N/A';
            })
            ->addColumn('formatted_amount', function ($deposit) {
                return number_format($deposit->amount, 2);
            })
            ->addColumn('formatted_date', function ($deposit) {
                return $deposit->created_at->format('M d, Y');
            })
            ->addColumn('actions', function ($deposit) {
                $actions = '';
                
                if (auth()->user()->can('view cash deposits')) {
                    $actions .= '<a href="' . route('cash_deposits.show', Hashids::encode($deposit->id)) . '" class="btn btn-sm btn-warning">View</a>';
                }
                
                return $actions;
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    // API endpoint to get customer's cash deposits
    public function getCashDeposits($id)
    {
        $customer = Customer::with('collaterals.type')->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'cash_deposits' => $customer->collaterals
        ]);
    }

    // DataTable for customer unpaid invoices
    public function unpaidInvoicesDataTable($encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404);
        }

        $customer = Customer::findOrFail($id);
        $invoices = $customer->salesInvoices()->where('status', '!=', 'paid');

        return datatables()->of($invoices)
            ->addIndexColumn()
            ->addColumn('invoice_number', function ($invoice) {
                return $invoice->invoice_number;
            })
            ->addColumn('formatted_date', function ($invoice) {
                return $invoice->invoice_date->format('M d, Y');
            })
            ->addColumn('formatted_total', function ($invoice) {
                return number_format($invoice->total_amount, 2);
            })
            ->addColumn('formatted_balance', function ($invoice) {
                return number_format($invoice->balance_due, 2);
            })
            ->addColumn('status_badge', function ($invoice) {
                $statusClass = $invoice->status == 'paid' ? 'success' : ($invoice->status == 'partial' ? 'warning' : 'danger');
                return '<span class="badge bg-' . $statusClass . '">' . ucfirst($invoice->status) . '</span>';
            })
            ->addColumn('actions', function ($invoice) {
                $actions = '<a href="' . route('sales.invoices.show', Hashids::encode($invoice->id)) . '" class="btn btn-sm btn-info me-1">View</a>';
                
                if ($invoice->balance_due > 0) {
                    $actions .= '<a href="' . route('sales.invoices.payment-form', Hashids::encode($invoice->id)) . '" class="btn btn-sm btn-success me-1">Record Payment</a>';
                }
                
                return $actions;
            })
            ->rawColumns(['status_badge', 'actions'])
            ->make(true);
    }

    // Show form to edit a customer
    public function edit($encodedId)
    {
        $id = \Vinkla\Hashids\Facades\Hashids::decode($encodedId)[0] ?? null;
        if (!$id) {
            abort(404);
        }
        $customer = Customer::findOrFail($id);
        $branchId = auth()->user()->branch_id;
        $collateralTypes = CashDepositAccount::where('is_active', 1)->get();
        $branches = Branch::all();
        $companies = Company::all();
        $registrars = User::all();
        return view('customers.edit', compact('branches', 'companies', 'registrars', 'collateralTypes', 'customer'));
    }

    // Update customer data
    public function update(Request $request, $encodedId)
    {
        $id = \Vinkla\Hashids\Facades\Hashids::decode($encodedId)[0] ?? null;
        if (!$id) {
            abort(404);
        }
        $customer = Customer::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|in:active,inactive,suspended',
            'has_cash_deposit' => 'nullable|boolean',
            'deposit_account_id' => 'nullable|exists:cash_deposit_accounts,id',
            'credit_limit' => 'nullable|numeric|min:0',
            'company_name' => 'nullable|string|max:255',
            'company_registration_number' => 'nullable|string|max:100',
            'tin_number' => 'nullable|string|max:50',
            'vat_number' => 'nullable|string|max:50',

        ]);

        $data = $request->except(['customerNo', 'deposit_account_id']);

        // Set these from logged-in user
        $data['branch_id'] = auth()->user()->branch_id;
        $data['company_id'] = auth()->user()->company_id;
        $data['registrar'] = auth()->id();
        $data['has_cash_deposit'] = $request->has('has_cash_deposit') ? true : false; // Set boolean value



        DB::beginTransaction();
        try {
            $customer->update($data);

            // Handle cash collateral
            if ($request->has('has_cash_deposit') && $request->has('deposit_account_id') && $request->deposit_account_id) {
                // Check if collateral already exists
                $existingDeposit = \App\Models\CashDeposit::where('customer_id', $customer->id)->first();

                if ($existingDeposit) {
                    $existingDeposit->update([
                        'type_id' => $request->input('deposit_account_id'),
                    ]);
                } else {
                    \App\Models\CashDeposit::create([
                        'customer_id' => $customer->id,
                        'type_id' => $request->input('deposit_account_id'),
                        'amount' => 0,
                        'branch_id' => auth()->user()->branch_id,
                        'company_id' => auth()->user()->company_id,
                    ]);
                }
            } else {
                // If not checked, remove existing collateral
                \App\Models\CashDeposit::where('customer_id', $customer->id)->delete();
            }


            DB::commit();
            return redirect()->route('customers.show', $encodedId)->with('success', 'Customer updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update customer: ' . $e->getMessage());
        }
    }

    // Delete customer
    public function destroy($encodedId)
    {
        $decoded = Hashids::decode($encodedId)[0] ?? null;
        try {
            $customer = Customer::findOrFail($decoded);
            $customer->delete();
            return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete customer: ' . $e->getMessage());
        }
    }

    // Show bulk upload form
    public function bulkUpload()
    {
        $collateralTypes = CashDepositAccount::where('is_active', 1)->get();
        return view('customers.bulk-upload', compact('collateralTypes'));
    }

    // Process bulk upload
    public function bulkUploadStore(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120', // 5MB max
            'has_cash_deposit' => 'nullable|boolean',
            'deposit_account_id' => 'nullable|exists:cash_deposit_accounts,id',
        ]);

        if ($request->has('has_cash_deposit') && !$request->deposit_account_id) {
            return back()->withErrors(['deposit_account_id' => 'Please select a collateral type when applying cash collateral.']);
        }

        try {
            $file = $request->file('csv_file');
            $path = $file->getRealPath();

            $data = array_map('str_getcsv', file($path));
            $header = array_shift($data); // Remove header row

            // Validate CSV structure
            $requiredColumns = ['name', 'phone'];
            $missingColumns = array_diff($requiredColumns, array_map('strtolower', $header));

            if (!empty($missingColumns)) {
                return back()->withErrors(['csv_file' => 'Missing required columns: ' . implode(', ', $missingColumns)]);
            }

            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($data as $rowIndex => $row) {
                try {
                    $rowData = array_combine(array_map('strtolower', $header), $row);

                    // Validate required fields
                    if (
                        empty($rowData['name']) || empty($rowData['phone']) 
                    ) {
                        $errors[] = "Row " . ($rowIndex + 2) . ": Missing required fields";
                        $errorCount++;
                        continue;
                    }

                    // Create customer data
                    $customerData = [
                        'name' => trim($rowData['name']),
                        'phone' => trim($rowData['phone']),
                        'description' => trim($rowData['description'] ?? ''),
                        'customerNo' => 100000 + (Customer::max('id') ?? 0) + 1,
                        'branch_id' => auth()->user()->branch_id,
                        'company_id' => auth()->user()->company_id,
                        'registrar' => auth()->id(),
                        'has_cash_deposit' => $request->has('has_cash_deposit'),
                        'status' => 'active', // Set default status
                    ];

                    $customer = Customer::create($customerData);

                    // Add cash collateral if selected
                    if ($request->has('has_cash_deposit') && $request->deposit_account_id) {
                        \App\Models\CashDeposit::create([
                            'customer_id' => $customer->id,
                            'type_id' => $request->deposit_account_id,
                            'amount' => 0,
                            'branch_id' => auth()->user()->branch_id,
                            'company_id' => auth()->user()->company_id,
                        ]);
                    }

                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
                    $errorCount++;
                }
            }

            if ($errorCount > 0) {
                DB::rollBack();
                return back()->withErrors(['csv_file' => 'Upload completed with errors. ' . $errorCount . ' rows failed.'])->with('upload_errors', $errors);
            }

            DB::commit();

            $message = "Successfully uploaded {$successCount} customers.";
            if ($request->has('has_cash_deposit')) {
                $message .= " Cash collateral applied to all customers.";
            }

            return redirect()->route('customers.index')->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['csv_file' => 'Failed to process CSV file: ' . $e->getMessage()]);
        }
    }

    // Download sample CSV
    public function downloadSample()
    {
        $filename = 'customer_bulk_upload_sample.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            // Add headers
            fputcsv($file, [
                'name',
                'phone',
                'description'
            ]);

            // Add sample data
            fputcsv($file, [
                'John Doe',
                '0712345678',
                'Sample customer'
            ]);

            fputcsv($file, [
                'Jane Smith',
                '0723456789',
                'Another sample'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Format phone number for SMS sending
     * If starts with 0, remove 0 and add 255
     * If starts with +255, remove +
     */
    private function formatPhoneNumber($phone)
    {
        // Remove any spaces, dashes, or other characters
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // If starts with 0, remove 0 and add 255
        if (preg_match('/^0/', $phone)) {
            $phone = '255' . substr($phone, 1);
        }
        
        // If starts with +255, remove +
        if (preg_match('/^\+255/', $phone)) {
            $phone = substr($phone, 1);
        }
        
        // If starts with 255, keep as is
        if (preg_match('/^255/', $phone)) {
            // Already in correct format
        } else {
            // If it doesn't match any pattern, assume it needs 255 prefix
            $phone = '255' . $phone;
        }
        
        return $phone;
    }

    /**
     * Send welcome SMS to customer using Beem API
     */
    private function sendWelcomeSMS($customer)
    {
        $apiKey = config('services.beem.api_key');
        $secretKey = config('services.beem.secret_key');
        $senderId = config('services.beem.sender_id', 'SAFCO');

        if (!$apiKey || !$secretKey) {
            throw new \Exception('Beem SMS configuration not found');
        }

        // Format the phone number
        $formattedPhone = $this->formatPhoneNumber($customer->phone);
        
        \Log::info('Sending SMS to formatted number: ' . $formattedPhone . ' (original: ' . $customer->phone . ')');

        $message = "Karibu {$customer->name}! Umesajiliwa kwenye mfumo wetu. Nambari yako ya mteja ni: {$customer->customerNo}. Asante!";
        
        $url = 'https://apisms.beem.africa/v1/send';
        
        $data = [
            'source_addr' => $senderId,
            'schedule_time' => '',
            'encoding' => 0,
            'message' => $message,
            'recipients' => [
                [
                    'recipient_id' => 1,
                    'dest_addr' => $formattedPhone
                ]
            ]
        ];

        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($apiKey . ':' . $secretKey)
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new \Exception('SMS sending failed. HTTP Code: ' . $httpCode . ', Response: ' . $response);
        }

        $result = json_decode($response, true);
        
        if (isset($result['successful']) && $result['successful'] === false) {
            throw new \Exception('SMS sending failed: ' . ($result['message'] ?? 'Unknown error'));
        }

        \Log::info('Welcome SMS sent successfully to customer: ' . $customer->name . ' (' . $formattedPhone . ')');
    }
}
