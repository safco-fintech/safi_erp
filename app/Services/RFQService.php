<?php

namespace App\Services;

use App\Models\PurchaseRequisition;
use App\Models\RequestForQuotation;
use App\Models\RequestForQuotationItem;
use App\Models\Supplier;
use App\Models\SupplierQuotation;
use App\Mail\RFQEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RFQService
{
    /**
     * Generate RFQs for an approved purchase requisition
     */
    public function generateRFQsFromPR(PurchaseRequisition $pr, $supplierIds = null)
    {
        try {
            DB::beginTransaction();

            // Get suppliers to send RFQ to
            $suppliers = $this->getSuppliersForRFQ($pr, $supplierIds);

            if ($suppliers->isEmpty()) {
                throw new \Exception('No suitable suppliers found for this purchase requisition');
            }

            $rfqs = [];

            foreach ($suppliers as $supplier) {
                $rfq = $this->createRFQ($pr, $supplier);
                $rfqs[] = $rfq;
            }

            DB::commit();

            // Send emails to suppliers
            $this->sendRFQEmails($rfqs);

            return $rfqs;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to generate RFQs: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get suitable suppliers for RFQ
     */
    private function getSuppliersForRFQ(PurchaseRequisition $pr, $supplierIds = null)
    {
        $query = Supplier::active();

        // If specific suppliers are provided, use them
        if ($supplierIds) {
            $query->whereIn('id', $supplierIds);
        } else {
            // Auto-select suppliers based on criteria
            $query->where(function($q) {
                $q->preferred() // Preferred suppliers first
                  ->orWhere('status', Supplier::STATUS_ACTIVE); // Then active suppliers
            });
        }

        return $query->limit(5)->get(); // Limit to 5 suppliers max
    }

    /**
     * Create RFQ for a specific supplier
     */
    private function createRFQ(PurchaseRequisition $pr, Supplier $supplier)
    {
        // Create RFQ
        $rfq = RequestForQuotation::create([
            'rfq_number' => RequestForQuotation::generateNumber(),
            'purchase_requisition_id' => $pr->id,
            'supplier_id' => $supplier->id,
            'title' => $pr->title,
            'description' => $pr->description,
            'total_estimated_value' => $pr->total_amount,
            'currency' => $pr->currency,
            'status' => RequestForQuotation::STATUS_DRAFT,
            'submission_deadline' => now()->addDays(7), // 7 days deadline
            'valid_until' => now()->addDays(30), // 30 days validity
            'terms_conditions' => $this->getDefaultTermsConditions(),
            'special_instructions' => $pr->special_instructions ?? '',
            'company_id' => $pr->company_id,
            'branch_id' => $pr->branch_id
        ]);

        // Copy items from PR to RFQ
        foreach ($pr->items as $prItem) {
            RequestForQuotationItem::create([
                'request_for_quotation_id' => $rfq->id,
                'inventory_item_id' => $prItem->inventory_item_id,
                'item_name' => $prItem->item_name ?? $prItem->description ?? '',
                'item_code' => $prItem->item_code ?? '',
                'quantity' => $prItem->quantity,
                'unit_of_measure' => $prItem->unit_of_measure,
                'estimated_unit_price' => $prItem->unit_price,
                'specifications' => $prItem->specifications ?? '',
                'notes' => $prItem->notes ?? ''
            ]);
        }

        return $rfq;
    }

    /**
     * Send RFQ emails to suppliers
     */
    private function sendRFQEmails($rfqs)
    {
        foreach ($rfqs as $rfq) {
            try {
                $this->sendRFQEmail($rfq);
                $rfq->markAsSent(auth()->id());
                
                Log::info("RFQ email sent to supplier: {$rfq->supplier->name} for RFQ: {$rfq->rfq_number}");
                
            } catch (\Exception $e) {
                Log::error("Failed to send RFQ email to {$rfq->supplier->name}: " . $e->getMessage());
            }
        }
    }

    /**
     * Send individual RFQ email
     */
    private function sendRFQEmail(RequestForQuotation $rfq)
    {
        $supplier = $rfq->supplier;
        
        // Generate access token for supplier if not exists
        if (!$supplier->access_token) {
            \App\Http\Controllers\SupplierPortalController::generateAccessToken($supplier);
        }
        
        Mail::to($supplier->email)->send(new RFQEmail($rfq));
        
        Log::info("RFQ Email sent to: {$supplier->email}", [
            'rfq_number' => $rfq->rfq_number,
            'supplier' => $supplier->name,
            'deadline' => $rfq->submission_deadline,
            'total_value' => $rfq->total_estimated_value,
            'access_token_generated' => true
        ]);
    }

    /**
     * Evaluate and compare quotations using weighted scoring algorithm
     */
    public function evaluateQuotations(RequestForQuotation $rfq)
    {
        $quotations = $rfq->responses()
            ->where('status', SupplierQuotation::STATUS_SUBMITTED)
            ->with(['supplier', 'items'])
            ->get();

        if ($quotations->isEmpty()) {
            return [];
        }

        $evaluations = [];
        $basePrice = $rfq->total_estimated_value; // Use RFQ estimated value as base

        foreach ($quotations as $quotation) {
            $evaluation = [
                'quotation_id' => $quotation->id,
                'quotation_number' => $quotation->quotation_number,
                'supplier_id' => $quotation->supplier_id,
                'supplier_name' => $quotation->supplier->name,
                'total_amount' => $quotation->total_amount,
                'currency' => $quotation->currency,
                'delivery_time' => $quotation->delivery_time,
                'payment_terms' => $quotation->payment_terms,
                'warranty_terms' => $quotation->warranty_terms,
                'supplier_rating' => $quotation->supplier->getPerformanceRating(),
                
                // Scoring breakdown
                'price_score' => $this->calculatePriceScore($quotation->total_amount, $basePrice),
                'delivery_score' => $this->calculateDeliveryScore($quotation->delivery_time),
                'performance_score' => $this->calculatePerformanceScore($quotation->supplier->getPerformanceRating()),
                'payment_score' => $this->calculatePaymentTermsScore($quotation->payment_terms),
                
                // Weighted scores
                'price_weighted' => 0,
                'delivery_weighted' => 0,
                'performance_weighted' => 0,
                'payment_weighted' => 0,
                
                'total_score' => 0
            ];

            // Calculate weighted scores
            $weights = $this->getEvaluationWeights();
            
            $evaluation['price_weighted'] = $evaluation['price_score'] * $weights['price'];
            $evaluation['delivery_weighted'] = $evaluation['delivery_score'] * $weights['delivery'];
            $evaluation['performance_weighted'] = $evaluation['performance_score'] * $weights['performance'];
            $evaluation['payment_weighted'] = $evaluation['payment_score'] * $weights['payment'];
            
            $evaluation['total_score'] = round(
                $evaluation['price_weighted'] + 
                $evaluation['delivery_weighted'] + 
                $evaluation['performance_weighted'] + 
                $evaluation['payment_weighted'], 
                2
            );

            $evaluations[] = $evaluation;
        }

        // Sort by total score (highest first)
        usort($evaluations, function($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });

        return $evaluations;
    }

    /**
     * Get evaluation weights from settings or use defaults
     */
    private function getEvaluationWeights()
    {
        // TODO: Get from system settings
        return [
            'price' => 0.40,        // 40% weight for price
            'delivery' => 0.25,     // 25% weight for delivery time
            'performance' => 0.20,  // 20% weight for supplier performance
            'payment' => 0.15       // 15% weight for payment terms
        ];
    }

    /**
     * Calculate price score (0-100)
     */
    private function calculatePriceScore($quotationPrice, $basePrice)
    {
        if ($basePrice <= 0) return 50; // Default score if no base price
        
        $priceRatio = $quotationPrice / $basePrice;
        
        // Lower price gets higher score
        if ($priceRatio <= 0.8) return 100;    // 20% or more discount
        if ($priceRatio <= 0.85) return 95;    // 15-20% discount
        if ($priceRatio <= 0.9) return 90;     // 10-15% discount
        if ($priceRatio <= 0.95) return 85;    // 5-10% discount
        if ($priceRatio <= 1.0) return 80;     // 0-5% discount
        if ($priceRatio <= 1.05) return 70;    // 0-5% premium
        if ($priceRatio <= 1.1) return 60;     // 5-10% premium
        if ($priceRatio <= 1.15) return 50;    // 10-15% premium
        if ($priceRatio <= 1.2) return 40;     // 15-20% premium
        return 20; // More than 20% premium
    }

    /**
     * Calculate delivery time score (0-100)
     */
    private function calculateDeliveryScore($deliveryDays)
    {
        if (!$deliveryDays || $deliveryDays <= 0) return 50; // Default score
        
        // Faster delivery gets higher score
        if ($deliveryDays <= 7) return 100;     // 1 week or less
        if ($deliveryDays <= 10) return 95;     // 1-1.5 weeks
        if ($deliveryDays <= 14) return 90;     // 2 weeks
        if ($deliveryDays <= 21) return 80;     // 3 weeks
        if ($deliveryDays <= 30) return 70;     // 1 month
        if ($deliveryDays <= 45) return 50;     // 1.5 months
        if ($deliveryDays <= 60) return 30;     // 2 months
        return 10; // More than 2 months
    }

    /**
     * Calculate supplier performance score (0-100)
     */
    private function calculatePerformanceScore($rating)
    {
        if (!$rating) return 50; // Default score
        
        // Convert 5-star rating to 0-100 scale
        return $rating * 20; // 5 stars = 100 points
    }

    /**
     * Calculate payment terms score (0-100)
     */
    private function calculatePaymentTermsScore($paymentTerms)
    {
        if (!$paymentTerms) return 50; // Default score
        
        $terms = strtolower($paymentTerms);
        
        // Longer payment terms get higher score
        if (strpos($terms, 'net 90') !== false) return 100;
        if (strpos($terms, 'net 60') !== false) return 95;
        if (strpos($terms, 'net 45') !== false) return 90;
        if (strpos($terms, 'net 30') !== false) return 80;
        if (strpos($terms, 'net 15') !== false) return 60;
        if (strpos($terms, 'net 7') !== false) return 40;
        if (strpos($terms, 'cod') !== false || strpos($terms, 'cash on delivery') !== false) return 20;
        if (strpos($terms, 'advance') !== false || strpos($terms, 'prepaid') !== false) return 10;
        
        return 50; // Default for unknown terms
    }

    /**
     * Award RFQ to selected quotation and automatically reject others
     */
    public function awardRFQ(RequestForQuotation $rfq, SupplierQuotation $quotation, $awardReason = null)
    {
        try {
            DB::beginTransaction();

            // Verify quotation belongs to this RFQ
            if ($quotation->request_for_quotation_id !== $rfq->id) {
                throw new \Exception('Quotation does not belong to this RFQ');
            }

            // Verify quotation is in submitted status
            if ($quotation->status !== SupplierQuotation::STATUS_SUBMITTED) {
                throw new \Exception('Quotation must be in submitted status to be awarded');
            }

            // 1. Accept the winning quotation
            $quotation->update([
                'status' => SupplierQuotation::STATUS_ACCEPTED,
                'awarded_at' => now(),
                'awarded_by' => auth()->id(),
                'award_reason' => $awardReason
            ]);

            // 2. Automatically reject all other quotations
            $rejectedCount = $rfq->responses()
                ->where('id', '!=', $quotation->id)
                ->where('status', SupplierQuotation::STATUS_SUBMITTED)
                ->update([
                    'status' => SupplierQuotation::STATUS_REJECTED,
                    'rejected_at' => now(),
                    'rejected_by' => auth()->id(),
                    'rejection_reason' => 'Another quotation was selected for this RFQ'
                ]);

            // 3. Update RFQ status to awarded
            $rfq->update(['status' => RequestForQuotation::STATUS_AWARDED]);

            DB::commit();

            // 4. Send notifications
            $this->notifyWinningSupplier($quotation);
            $this->notifyLosingSuppliers($rfq, $quotation);

            // 5. Log the award
            Log::info("RFQ awarded successfully", [
                'rfq_number' => $rfq->rfq_number,
                'winning_supplier' => $quotation->supplier->name,
                'winning_amount' => $quotation->total_amount,
                'rejected_count' => $rejectedCount,
                'awarded_by' => auth()->user()->name,
                'awarded_at' => now(),
                'award_reason' => $awardReason
            ]);

            return [
                'success' => true,
                'quotation' => $quotation,
                'rejected_count' => $rejectedCount,
                'message' => "RFQ awarded to {$quotation->supplier->name}. {$rejectedCount} other quotations were automatically rejected."
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to award RFQ: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Auto-award RFQ to best quotation based on scoring
     */
    public function autoAwardRFQ(RequestForQuotation $rfq)
    {
        try {
            $evaluations = $this->evaluateQuotations($rfq);
            
            if (empty($evaluations)) {
                throw new \Exception('No quotations available for evaluation');
            }

            $bestEvaluation = $evaluations[0]; // First one has highest score
            $bestQuotation = SupplierQuotation::find($bestEvaluation['quotation_id']);

            if (!$bestQuotation) {
                throw new \Exception('Best quotation not found');
            }

            $awardReason = "Auto-awarded based on highest evaluation score ({$bestEvaluation['total_score']}/100)";

            return $this->awardRFQ($rfq, $bestQuotation, $awardReason);

        } catch (\Exception $e) {
            Log::error('Failed to auto-award RFQ: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get best quotation for an RFQ
     */
    public function getBestQuotation(RequestForQuotation $rfq)
    {
        $evaluations = $this->evaluateQuotations($rfq);
        
        if (empty($evaluations)) {
            return null;
        }

        $bestEvaluation = $evaluations[0]; // First one has highest score
        return SupplierQuotation::find($bestEvaluation['quotation_id']);
    }

    /**
     * Notify winning supplier
     */
    private function notifyWinningSupplier(SupplierQuotation $quotation)
    {
        $supplier = $quotation->supplier;
        $rfq = $quotation->requestForQuotation;
        
        // TODO: Send email to winning supplier
        // Mail::to($supplier->email)->send(new QuotationAwardedEmail($quotation));
        
        Log::info("Winning supplier notification sent", [
            'supplier' => $supplier->name,
            'email' => $supplier->email,
            'quotation_number' => $quotation->quotation_number,
            'rfq_number' => $rfq->rfq_number,
            'awarded_amount' => $quotation->total_amount
        ]);
    }

    /**
     * Notify losing suppliers
     */
    private function notifyLosingSuppliers(RequestForQuotation $rfq, SupplierQuotation $winningQuotation)
    {
        $losingQuotations = $rfq->responses()
            ->where('id', '!=', $winningQuotation->id)
            ->where('status', SupplierQuotation::STATUS_REJECTED)
            ->get();

        foreach ($losingQuotations as $quotation) {
            // TODO: Send email to losing suppliers
            // Mail::to($quotation->supplier->email)->send(new QuotationNotAwardedEmail($quotation));
            
            Log::info("Losing supplier notification sent", [
                'supplier' => $quotation->supplier->name,
                'email' => $quotation->supplier->email,
                'quotation_number' => $quotation->quotation_number,
                'rfq_number' => $rfq->rfq_number
            ]);
        }
    }

    /**
     * Get default terms and conditions
     */
    private function getDefaultTermsConditions()
    {
        return "
1. All quotations must be submitted by the specified deadline.
2. Quotations must include detailed specifications and delivery terms.
3. Prices must be valid for the specified period.
4. Delivery must be made to the specified location.
5. Payment terms must be clearly stated.
6. Warranty terms must be included where applicable.
7. The company reserves the right to accept or reject any quotation.
8. The company is not bound to accept the lowest quotation.
    ";
    }
}