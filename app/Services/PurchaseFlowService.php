<?php

namespace App\Services;

use App\Models\PurchaseRequisition;
use App\Models\PurchaseOrder;
use App\Models\Tender;
use App\Models\TenderBid;
use App\Models\Supplier;
use App\Models\GoodsReceipt;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseFlowService
{
    protected $approvalService;
    protected $rfqService;
    protected $tenderService;

    public function __construct(
        PurchaseApprovalService $approvalService,
        RFQService $rfqService,
        TenderEvaluationService $tenderService
    ) {
        $this->approvalService = $approvalService;
        $this->rfqService = $rfqService;
        $this->tenderService = $tenderService;
    }

    /**
     * Process Purchase Requisition through the complete flow
     */
    public function processPurchaseRequisition(PurchaseRequisition $pr, $options = [])
    {
        try {
            DB::beginTransaction();

            // Step 1: Budget Validation
            $budgetValidation = $this->validateBudget($pr);
            if (!$budgetValidation['valid']) {
                $pr->update(['status' => 'rejected']);
                $this->notifyBudgetRejection($pr, $budgetValidation['reason']);
                DB::commit();
                return ['success' => false, 'message' => $budgetValidation['reason']];
            }

            // Step 2: Determine Procurement Method
            $procurementMethod = $this->determineProcurementMethod($pr, $options);
            
            if ($procurementMethod === 'direct') {
                // Direct Purchase Flow
                $result = $this->processDirectPurchase($pr, $options);
            } else {
                // Tender-based Procurement Flow
                $result = $this->processTenderBasedPurchase($pr, $options);
            }

            DB::commit();
            return $result;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Flow Error: ' . $e->getMessage(), [
                'pr_id' => $pr->id,
                'trace' => $e->getTraceAsString()
            ]);
            return ['success' => false, 'message' => 'Error processing purchase requisition: ' . $e->getMessage()];
        }
    }

    /**
     * Validate budget availability
     */
    private function validateBudget(PurchaseRequisition $pr)
    {
        $budgetCenter = $pr->budget_center;
        $amount = $pr->total_amount;

        // Check if budget validation is required
        if (!SystemSetting::getValue('purchases_require_budget_validation', true)) {
            return ['valid' => true, 'reason' => 'Budget validation not required'];
        }

        // TODO: Implement actual budget checking logic
        // This would typically check against budget allocations, spending limits, etc.
        
        // For now, return success (placeholder)
        return ['valid' => true, 'reason' => 'Budget validation passed'];
    }

    /**
     * Determine procurement method based on amount and settings
     */
    private function determineProcurementMethod(PurchaseRequisition $pr, $options = [])
    {
        $amount = $pr->total_amount;
        
        // Check if tender is explicitly requested
        if (isset($options['force_tender']) && $options['force_tender']) {
            return 'tender';
        }

        // Check tender thresholds from settings
        $tenderThreshold = SystemSetting::getValue('purchases_tender_threshold', 1000000); // 1M TZS
        
        if ($amount >= $tenderThreshold) {
            return 'tender';
        }

        // Check if direct purchase is allowed
        $allowDirectPurchase = SystemSetting::getValue('purchases_allow_direct', true);
        
        return $allowDirectPurchase ? 'direct' : 'tender';
    }

    /**
     * Process direct purchase (no tender required)
     */
    private function processDirectPurchase(PurchaseRequisition $pr, $options = [])
    {
        // Step 1: Check if approval is required
        if ($this->approvalService->isApprovalRequired($pr->total_amount)) {
            $pr->update(['status' => 'pending_approval']);
            $this->notifyApprovers($pr);
            return ['success' => true, 'message' => 'Purchase requisition submitted for approval', 'next_step' => 'approval'];
        }

        // Step 2: Auto-approve if no approval required
        $pr->update(['status' => 'approved']);

        // Step 3: Create Purchase Order
        $po = $this->createPurchaseOrderFromPR($pr, $options);

        if (!$po) {
            return ['success' => false, 'message' => 'Failed to create purchase order'];
        }

        // Step 4: Send to supplier
        $this->sendPurchaseOrderToSupplier($po);

        return [
            'success' => true, 
            'message' => 'Purchase order created and sent to supplier',
            'next_step' => 'receipt',
            'po_id' => $po->id
        ];
    }

    /**
     * Process tender-based purchase
     */
    private function processTenderBasedPurchase(PurchaseRequisition $pr, $options = [])
    {
        // Step 1: Create Tender
        $tender = $this->createTenderFromPR($pr, $options);
        
        if (!$tender) {
            return ['success' => false, 'message' => 'Failed to create tender'];
        }

        // Step 2: Generate RFQs
        $rfqResult = $this->rfqService->generateRFQsFromPR($pr, $options['supplier_ids'] ?? []);
        
        if (!$rfqResult['success']) {
            return $rfqResult;
        }

        // Step 3: Publish Tender
        $tender->update([
            'status' => 'published',
            'publish_at' => now()
        ]);

        $this->notifySuppliers($tender);

        return [
            'success' => true,
            'message' => 'Tender published successfully',
            'next_step' => 'tender_evaluation',
            'tender_id' => $tender->id
        ];
    }

    /**
     * Create Purchase Order from approved PR
     */
    public function createPurchaseOrderFromPR(PurchaseRequisition $pr, $options = [])
    {
        // Validate PR status
        if ($pr->status !== 'approved') {
            throw new \Exception('Purchase requisition must be approved to create PO');
        }

        // Get supplier (from options or default)
        $supplierId = $options['supplier_id'] ?? null;
        if (!$supplierId) {
            // TODO: Implement supplier selection logic
            $supplierId = 1; // Default supplier for now
        }

        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            throw new \Exception('Invalid supplier selected');
        }

        // Create PO
        $po = PurchaseOrder::create([
            'purchase_requisition_id' => $pr->id,
            'supplier_id' => $supplierId,
            'title' => $pr->title,
            'description' => $pr->description,
            'po_date' => now(),
            'expected_delivery_date' => $pr->expected_delivery_date,
            'currency' => $pr->currency,
            'subtotal' => $pr->total_amount,
            'tax_amount' => 0, // TODO: Calculate tax
            'total_amount' => $pr->total_amount,
            'status' => 'draft',
            'approval_status' => 'pending',
            'payment_terms' => $options['payment_terms'] ?? 'Net 30',
            'delivery_terms' => $options['delivery_terms'] ?? 'FOB Destination',
            'shipping_address' => $options['shipping_address'] ?? '',
            'billing_address' => $options['billing_address'] ?? '',
            'notes' => $options['notes'] ?? '',
            'terms_conditions' => $options['terms_conditions'] ?? '',
            'company_id' => $pr->company_id,
            'branch_id' => $pr->branch_id,
            'created_by' => auth()->id(),
        ]);

        // Create PO items from PR items
        foreach ($pr->items as $prItem) {
            $po->items()->create([
                'inventory_item_id' => $prItem->inventory_item_id,
                'item_name' => $prItem->item_name,
                'item_code' => $prItem->item_code,
                'quantity' => $prItem->quantity,
                'unit_price' => $prItem->unit_price,
                'total_amount' => $prItem->total_amount,
                'unit_of_measure' => $prItem->unit_of_measure,
                'specifications' => $prItem->specifications,
                'notes' => $prItem->notes,
            ]);
        }

        return $po;
    }

    /**
     * Create Tender from PR
     */
    public function createTenderFromPR(PurchaseRequisition $pr, $options = [])
    {
        $tender = Tender::create([
            'title' => $pr->title,
            'description' => $pr->description,
            'tender_type' => $options['tender_type'] ?? 'goods',
            'evaluation_method' => $options['evaluation_method'] ?? 'meat',
            'envelope_model' => $options['envelope_model'] ?? 'two_envelope',
            'base_currency' => $pr->currency,
            'permitted_currencies' => [$pr->currency],
            'close_at' => $options['close_at'] ?? Carbon::now()->addDays(30),
            'min_evaluators' => $options['min_evaluators'] ?? 3,
            'require_consensus' => $options['require_consensus'] ?? true,
            'blind_evaluation' => $options['blind_evaluation'] ?? true,
            'company_id' => $pr->company_id,
            'branch_id' => $pr->branch_id,
            'created_by' => auth()->id(),
            'procurement_officer_id' => auth()->id(),
        ]);

        // Create default criteria based on tender type
        $this->createDefaultCriteria($tender, $options);

        return $tender;
    }

    /**
     * Create default evaluation criteria for tender
     */
    private function createDefaultCriteria(Tender $tender, $options = [])
    {
        $criteria = [];

        // Compliance Criteria
        $criteria[] = [
            'type' => 'compliance',
            'name' => 'Registration Documents',
            'description' => 'Valid business registration and tax clearance',
            'is_knockout' => true,
            'auto_validate' => true,
            'validation_type' => 'file_presence',
            'validation_rules' => ['required_files' => ['registration', 'tax_clearance']],
            'display_order' => 1,
        ];

        $criteria[] = [
            'type' => 'compliance',
            'name' => 'Bid Security',
            'description' => 'Valid bid security as per tender requirements',
            'is_knockout' => true,
            'auto_validate' => false,
            'manual_verify' => true,
            'display_order' => 2,
        ];

        // Technical Criteria
        $criteria[] = [
            'type' => 'technical',
            'name' => 'Technical Experience',
            'description' => 'Relevant technical experience and qualifications',
            'weight' => 30,
            'max_score' => 5,
            'min_threshold' => 70,
            'scoring_rubric' => [
                1 => 'No relevant experience',
                2 => 'Limited experience',
                3 => 'Moderate experience',
                4 => 'Good experience',
                5 => 'Excellent experience'
            ],
            'display_order' => 3,
        ];

        $criteria[] = [
            'type' => 'technical',
            'name' => 'Technical Proposal',
            'description' => 'Quality and completeness of technical proposal',
            'weight' => 40,
            'max_score' => 5,
            'min_threshold' => 70,
            'scoring_rubric' => [
                1 => 'Poor proposal',
                2 => 'Below average',
                3 => 'Average',
                4 => 'Good',
                5 => 'Excellent'
            ],
            'display_order' => 4,
        ];

        // Financial Criteria
        $criteria[] = [
            'type' => 'financial',
            'name' => 'Price Competitiveness',
            'description' => 'Competitiveness of proposed price',
            'weight' => 30,
            'normalization_formula' => 'inverse_price',
            'display_order' => 5,
        ];

        // Create criteria
        foreach ($criteria as $criterionData) {
            $tender->criteria()->create($criterionData);
        }
    }

    /**
     * Send Purchase Order to supplier
     */
    public function sendPurchaseOrderToSupplier(PurchaseOrder $po)
    {
        // Update PO status
        $po->sendToSupplier();

        // TODO: Send email to supplier
        // TODO: Generate PDF and attach to email
        // TODO: Log dispatch

        // Notify supplier
        $this->notifySupplier($po);
    }

    /**
     * Process Goods Receipt
     */
    public function processGoodsReceipt(PurchaseOrder $po, $receiptData)
    {
        try {
            DB::beginTransaction();

            // Create Goods Receipt
            $receipt = GoodsReceipt::create([
                'purchase_order_id' => $po->id,
                'grn_number' => $this->generateGRNNumber(),
                'receipt_date' => $receiptData['receipt_date'] ?? now(),
                'received_by' => auth()->id(),
                'total_quantity' => $receiptData['total_quantity'],
                'total_amount' => $receiptData['total_amount'],
                'notes' => $receiptData['notes'] ?? '',
                'company_id' => $po->company_id,
                'branch_id' => $po->branch_id,
            ]);

            // Create receipt items
            foreach ($receiptData['items'] as $item) {
                $receipt->items()->create([
                    'purchase_order_item_id' => $item['po_item_id'],
                    'quantity_received' => $item['quantity_received'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total_amount'],
                    'quality_check' => $item['quality_check'] ?? 'passed',
                    'notes' => $item['notes'] ?? '',
                ]);
            }

            // Update PO receipt status
            $po->updateReceiptStatus();

            // Update inventory if applicable
            $this->updateInventory($receipt);

            DB::commit();
            return ['success' => true, 'receipt_id' => $receipt->id];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Goods Receipt Error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Process Supplier Invoice
     */
    public function processSupplierInvoice(PurchaseOrder $po, $invoiceData)
    {
        try {
            DB::beginTransaction();

            // Create Supplier Invoice
            $invoice = SupplierInvoice::create([
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'invoice_number' => $invoiceData['invoice_number'],
                'invoice_date' => $invoiceData['invoice_date'],
                'due_date' => $invoiceData['due_date'],
                'subtotal' => $invoiceData['subtotal'],
                'tax_amount' => $invoiceData['tax_amount'],
                'total_amount' => $invoiceData['total_amount'],
                'currency' => $invoiceData['currency'] ?? $po->currency,
                'status' => 'pending',
                'notes' => $invoiceData['notes'] ?? '',
                'company_id' => $po->company_id,
                'branch_id' => $po->branch_id,
            ]);

            // Create invoice items
            foreach ($invoiceData['items'] as $item) {
                $invoice->items()->create([
                    'purchase_order_item_id' => $item['po_item_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total_amount'],
                    'description' => $item['description'] ?? '',
                ]);
            }

            // Perform 3-way matching
            $matchingResult = $this->performThreeWayMatching($invoice);
            
            if ($matchingResult['matched']) {
                $invoice->update(['status' => 'approved']);
                $this->createAccountingEntries($invoice);
            } else {
                $invoice->update(['status' => 'exceptions']);
                $this->notifyInvoiceExceptions($invoice, $matchingResult['exceptions']);
            }

            DB::commit();
            return ['success' => true, 'invoice_id' => $invoice->id, 'matching' => $matchingResult];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Supplier Invoice Error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Perform 3-way matching (PO vs Invoice vs GRN)
     */
    private function performThreeWayMatching(SupplierInvoice $invoice)
    {
        $exceptions = [];
        $matched = true;

        $po = $invoice->purchaseOrder;
        $receipts = $po->receipts;

        // Check if invoice total matches PO total (within tolerance)
        $tolerance = 0.01; // 1% tolerance
        $difference = abs($invoice->total_amount - $po->total_amount);
        $toleranceAmount = $po->total_amount * $tolerance;

        if ($difference > $toleranceAmount) {
            $exceptions[] = "Invoice total ({$invoice->total_amount}) differs from PO total ({$po->total_amount})";
            $matched = false;
        }

        // Check if goods have been received
        if ($receipts->isEmpty()) {
            $exceptions[] = "No goods receipt found for this PO";
            $matched = false;
        }

        // Check individual line items
        foreach ($invoice->items as $invoiceItem) {
            $poItem = $invoiceItem->purchaseOrderItem;
            $receivedQuantity = $receipts->sum(function($receipt) use ($poItem) {
                return $receipt->items()->where('purchase_order_item_id', $poItem->id)->sum('quantity_received');
            });

            if ($invoiceItem->quantity > $receivedQuantity) {
                $exceptions[] = "Invoice quantity ({$invoiceItem->quantity}) exceeds received quantity ({$receivedQuantity}) for item {$poItem->item_name}";
                $matched = false;
            }
        }

        return ['matched' => $matched, 'exceptions' => $exceptions];
    }

    /**
     * Generate GRN number
     */
    private function generateGRNNumber()
    {
        $prefix = 'GRN';
        $year = date('Y');
        $lastGRN = GoodsReceipt::where('grn_number', 'like', $prefix . '-' . $year . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastGRN) {
            $lastNumber = intval(substr($lastGRN->grn_number, -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Update inventory after goods receipt
     */
    private function updateInventory(GoodsReceipt $receipt)
    {
        // TODO: Implement inventory update logic
        // This would typically update stock levels, create journal entries, etc.
    }

    /**
     * Create accounting entries for approved invoice
     */
    private function createAccountingEntries(SupplierInvoice $invoice)
    {
        // TODO: Implement accounting entry creation
        // This would create the appropriate journal entries for the invoice
    }

    /**
     * Notification methods (placeholders)
     */
    private function notifyBudgetRejection(PurchaseRequisition $pr, $reason)
    {
        // TODO: Send notification to requester and budget owner
    }

    private function notifyApprovers(PurchaseRequisition $pr)
    {
        // TODO: Send notification to approvers
    }

    private function notifySuppliers(Tender $tender)
    {
        // TODO: Send notification to suppliers about new tender
    }

    private function notifySupplier(PurchaseOrder $po)
    {
        // TODO: Send notification to supplier about new PO
    }

    private function notifyInvoiceExceptions(SupplierInvoice $invoice, $exceptions)
    {
        // TODO: Send notification about invoice exceptions
    }
} 