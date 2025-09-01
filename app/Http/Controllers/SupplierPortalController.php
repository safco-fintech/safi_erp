<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\RequestForQuotation;
use App\Models\SupplierQuotation;
use App\Models\SupplierQuotationItem;
use App\Models\SupplierDocument;
use App\Models\SupplierContact;
use App\Models\SupplierBankAccount;
use App\Models\TenderClarification;
use App\Models\TenderParticipation;
use App\Models\TenderDocument;
use App\Models\TenderEvaluation;
use App\Models\TenderEvaluationCriteria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Mail\TenderAwardNotification;
use App\Mail\TenderRegretLetter;
use App\Mail\SupplierRegistrationConfirmation;

class SupplierPortalController extends Controller
{
    /**
     * Show supplier dashboard
     */
    public function dashboard($token)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $stats = [
            'total_rfqs' => $supplier->rfqs()->count(),
            'active_rfqs' => $supplier->rfqs()->where('status', 'sent')->count(),
            'submitted_quotations' => $supplier->quotations()->where('status', 'submitted')->count(),
            'awarded_tenders' => $supplier->quotations()->where('status', 'accepted')->count(),
        ];

        $recentRfqs = $supplier->rfqs()
            ->with(['purchaseRequisition'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $recentQuotations = $supplier->quotations()
            ->with(['requestForQuotation'])
            ->orderBy('submitted_at', 'desc')
            ->take(5)
            ->get();

        return view('supplier.dashboard.index', compact('supplier', 'stats', 'recentRfqs', 'recentQuotations'));
    }

    /**
     * Show supplier registration form
     */
    public function showRegistration()
    {
        return view('supplier.auth.register');
    }

    /**
     * Process supplier registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|unique:suppliers,email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'tin_number' => 'required|string|max:50|unique:suppliers,tax_registration_number',
            'vat_number' => 'nullable|string|max:50',
            'registration_number' => 'required|string|max:50',
            'business_license' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'brela_certificate' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'tin_certificate' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'vat_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            // Create supplier
            $supplier = Supplier::create([
                'supplier_code' => 'SUP-' . strtoupper(Str::random(8)),
                'name' => $request->company_name,
                'contact_person' => $request->contact_person,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $request->city,
                'country' => $request->country,
                'tax_registration_number' => $request->tin_number,
                'vat_number' => $request->vat_number,
                'status' => 'pending_approval',
                'access_token' => Str::random(64),
                'company_id' => 1, // Default company
                'branch_id' => 1,  // Default branch
            ]);

            // Upload documents
            $this->uploadSupplierDocuments($supplier, $request);

            // Send confirmation email
            Mail::to($supplier->email)->send(new SupplierRegistrationConfirmation($supplier));

            DB::commit();

            return redirect()->route('supplier.auth.login')
                ->with('success', 'Registration submitted successfully! You will receive an email once your account is approved.');

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Supplier registration failed: ' . $e->getMessage());
            return back()->with('error', 'Registration failed. Please try again.');
        }
    }

    /**
     * Show supplier login form
     */
    public function showLogin()
    {
        return view('supplier.auth.login');
    }

    /**
     * Process supplier login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $supplier = Supplier::where('email', $request->email)->first();

        if (!$supplier || !Hash::check($request->password, $supplier->password)) {
            return back()->with('error', 'Invalid credentials.');
        }

        if ($supplier->status !== 'active') {
            return back()->with('error', 'Your account is not yet approved or has been suspended.');
        }

        // Create session token
        return redirect()->route('supplier.dashboard', ['token' => $supplier->access_token]);
    }

    /**
     * Show RFQ details to supplier
     */
    public function showRFQ(Request $request, $rfqId, $token)
    {
        $rfq = RequestForQuotation::with(['items', 'supplier', 'purchaseRequisition'])
            ->where('id', $rfqId)
            ->firstOrFail();

        // Verify supplier access token
        if ($rfq->supplier->access_token !== $token) {
            abort(403, 'Invalid access token');
        }

        // Check if supplier has already submitted a quotation
        $existingQuotation = SupplierQuotation::where('request_for_quotation_id', $rfq->id)
            ->where('supplier_id', $rfq->supplier_id)
            ->first();

        return view('supplier.rfq.show', compact('rfq', 'existingQuotation'));
    }

    /**
     * Show quotation submission form
     */
    public function submitQuotation(Request $request, $rfqId, $token)
    {
        $rfq = RequestForQuotation::with(['items', 'supplier'])
            ->where('id', $rfqId)
            ->firstOrFail();

        // Verify supplier access token
        if ($rfq->supplier->access_token !== $token) {
            abort(403, 'Invalid access token');
        }

        // Check if supplier has already submitted a quotation
        $existingQuotation = SupplierQuotation::where('request_for_quotation_id', $rfq->id)
            ->where('supplier_id', $rfq->supplier_id)
            ->first();

        if ($existingQuotation) {
            return redirect()->route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $token])
                ->with('error', 'You have already submitted a quotation for this RFQ.');
        }

        return view('supplier.rfq.submit', compact('rfq'));
    }

    /**
     * Store supplier quotation
     */
    public function storeQuotation(Request $request, $rfqId, $token)
    {
        $rfq = RequestForQuotation::with(['items', 'supplier'])
            ->where('id', $rfqId)
            ->firstOrFail();

        // Verify supplier access token
        if ($rfq->supplier->access_token !== $token) {
            abort(403, 'Invalid access token');
        }

        // Check if supplier has already submitted a quotation
        $existingQuotation = SupplierQuotation::where('request_for_quotation_id', $rfq->id)
            ->where('supplier_id', $rfq->supplier_id)
            ->first();

        if ($existingQuotation) {
            return redirect()->route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $token])
                ->with('error', 'You have already submitted a quotation for this RFQ.');
        }

        // Validate request
        $request->validate([
            'items' => 'required|array',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.total_price' => 'required|numeric|min:0',
            'delivery_terms' => 'required|string|max:500',
            'payment_terms' => 'required|string|max:500',
            'delivery_time' => 'required|string|max:100',
            'validity_period' => 'required|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'technical_proposal' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'financial_proposal' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
            'bid_security' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        try {
            DB::beginTransaction();

            // Create supplier quotation
            $quotation = SupplierQuotation::create([
                'request_for_quotation_id' => $rfq->id,
                'supplier_id' => $rfq->supplier_id,
                'quotation_number' => SupplierQuotation::generateNumber(),
                'status' => 'submitted',
                'delivery_terms' => $request->delivery_terms,
                'payment_terms' => $request->payment_terms,
                'delivery_time' => $request->delivery_time,
                'validity_period' => $request->validity_period,
                'notes' => $request->notes,
                'submitted_at' => now(),
                'company_id' => $rfq->company_id,
                'branch_id' => $rfq->branch_id,
            ]);

            // Create quotation items
            $totalAmount = 0;
            foreach ($request->items as $itemId => $itemData) {
                $rfqItem = $rfq->items->find($itemId);
                if ($rfqItem) {
                    SupplierQuotationItem::create([
                        'supplier_quotation_id' => $quotation->id,
                        'rfq_item_id' => $itemId,
                        'item_name' => $rfqItem->item_name,
                        'item_code' => $rfqItem->item_code,
                        'quantity' => $rfqItem->quantity,
                        'unit_of_measure' => $rfqItem->unit_of_measure,
                        'unit_price' => $itemData['unit_price'],
                        'total_price' => $itemData['total_price'],
                        'specifications' => $rfqItem->specifications,
                    ]);
                    $totalAmount += $itemData['total_price'];
                }
            }

            // Upload documents
            $this->uploadQuotationDocuments($quotation, $request);

            // Update quotation with total amount
            $quotation->update(['total_amount' => $totalAmount]);

            // Update RFQ status if this is the first response
            if ($rfq->responses()->count() === 1) {
                $rfq->update(['status' => 'responded']);
            }

            // Log activity
            Log::info('Supplier quotation submitted', [
                'quotation_id' => $quotation->id,
                'supplier_id' => $rfq->supplier_id,
                'rfq_id' => $rfq->id,
                'total_amount' => $totalAmount,
            ]);

            DB::commit();

            return redirect()->route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $token])
                ->with('success', 'Your quotation has been submitted successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Failed to submit quotation: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to submit quotation. Please try again.');
        }
    }

    /**
     * Show tender notices
     */
    public function tenderNotices($token)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $openTenders = RequestForQuotation::where('status', 'sent')
            ->where('submission_deadline', '>', now())
            ->orderBy('submission_deadline', 'asc')
            ->paginate(10);

        $closedTenders = RequestForQuotation::where('status', 'closed')
            ->orderBy('submission_deadline', 'desc')
            ->paginate(10);

        $awardedTenders = RequestForQuotation::where('status', 'awarded')
            ->orderBy('updated_at', 'desc')
            ->paginate(10);

        return view('supplier.tenders.notices', compact('supplier', 'openTenders', 'closedTenders', 'awardedTenders'));
    }

    /**
     * Show tender details
     */
    public function showTender($token, $tenderId)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $tender = RequestForQuotation::with(['items', 'documents'])
            ->findOrFail($tenderId);

        $participation = TenderParticipation::where('supplier_id', $supplier->id)
            ->where('tender_id', $tenderId)
            ->first();

        $clarifications = TenderClarification::where('tender_id', $tenderId)
            ->where('supplier_id', $supplier->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('supplier.tenders.show', compact('supplier', 'tender', 'participation', 'clarifications'));
    }

    /**
     * Submit clarification request
     */
    public function submitClarification(Request $request, $token, $tenderId)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $request->validate([
            'question' => 'required|string|max:1000',
        ]);

        TenderClarification::create([
            'tender_id' => $tenderId,
            'supplier_id' => $supplier->id,
            'question' => $request->question,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Clarification request submitted successfully.');
    }

    /**
     * Declare intent to participate
     */
    public function declareParticipation(Request $request, $token, $tenderId)
    {
        $supplier = $this->getSupplierByToken($token);
        
        TenderParticipation::create([
            'tender_id' => $tenderId,
            'supplier_id' => $supplier->id,
            'declared_at' => now(),
            'status' => 'declared',
        ]);

        return back()->with('success', 'Participation declared successfully.');
    }

    /**
     * Show supplier profile
     */
    public function showProfile($token)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $documents = $supplier->documents()->orderBy('created_at', 'desc')->get();
        $contacts = $supplier->contacts()->orderBy('created_at', 'desc')->get();
        $bankAccounts = $supplier->bankAccounts()->orderBy('created_at', 'desc')->get();

        return view('supplier.profile.show', compact('supplier', 'documents', 'contacts', 'bankAccounts'));
    }

    /**
     * Show profile edit form
     */
    public function editProfile($token)
    {
        $supplier = $this->getSupplierByToken($token);
        
        return view('supplier.profile.edit', compact('supplier'));
    }

    /**
     * Update supplier profile
     */
    public function updateProfile(Request $request, $token)
    {
        $supplier = $this->getSupplierByToken($token);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
            'region' => 'required|string|max:100',
            'company_registration_name' => 'nullable|string|max:255',
            'tin_number' => 'nullable|string|max:50',
            'vat_number' => 'nullable|string|max:50',
            'products_or_services' => 'nullable|string|max:1000',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:50',
            'account_name' => 'nullable|string|max:255',
            'business_license' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'brela_certificate' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'tin_certificate' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'vat_certificate' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
        ]);

        // Update supplier information
        $supplier->update($request->only([
            'name', 'email', 'phone', 'address', 'region', 'company_registration_name',
            'tin_number', 'vat_number', 'products_or_services', 'bank_name',
            'bank_account_number', 'account_name'
        ]));

        // Upload documents if provided
        $this->uploadSupplierDocuments($supplier, $request);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Upload supplier documents
     */
    private function uploadSupplierDocuments($supplier, $request)
    {
        $documentTypes = [
            'business_license' => 'Business License',
            'brela_certificate' => 'BRELA Certificate',
            'tin_certificate' => 'TIN Certificate',
            'vat_certificate' => 'VAT Certificate',
        ];

        foreach ($documentTypes as $field => $type) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('supplier_documents/' . $supplier->id, $filename, 'private');

                SupplierDocument::create([
                    'supplier_id' => $supplier->id,
                    'document_type' => $type,
                    'file_name' => $filename,
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'status' => 'pending_verification',
                ]);
            }
        }
    }

    /**
     * Upload quotation documents
     */
    private function uploadQuotationDocuments($quotation, $request)
    {
        $documentTypes = [
            'technical_proposal' => 'Technical Proposal',
            'financial_proposal' => 'Financial Proposal',
            'bid_security' => 'Bid Security',
        ];

        foreach ($documentTypes as $field => $type) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('quotation_documents/' . $quotation->id, $filename, 'private');

                TenderDocument::create([
                    'tender_id' => $quotation->request_for_quotation_id,
                    'supplier_id' => $quotation->supplier_id,
                    'document_type' => $type,
                    'file_name' => $filename,
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'status' => 'submitted',
                ]);
            }
        }
    }

    /**
     * Get supplier by token
     */
    private function getSupplierByToken($token)
    {
        $supplier = Supplier::where('access_token', $token)->first();

        if (!$supplier) {
            abort(403, 'Invalid access token');
        }

        return $supplier;
    }

    /**
     * Generate access token for supplier
     */
    public static function generateAccessToken(Supplier $supplier)
    {
        $token = Str::random(64);
        $supplier->update(['access_token' => $token]);
        return $token;
    }

    /**
     * Logout supplier
     */
    public function logout($token)
    {
        $supplier = Supplier::where('access_token', $token)->first();
        if ($supplier) {
            // Optionally clear the access token on logout
            // $supplier->update(['access_token' => null]);
        }

        return redirect()->route('supplier.auth.login')
            ->with('success', 'Logged out successfully.');
    }
}
   