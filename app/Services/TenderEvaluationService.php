<?php

namespace App\Services;

use App\Models\Tender;
use App\Models\TenderBid;
use App\Models\TenderEvaluation;
use App\Models\TenderCriterion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TenderEvaluationService
{
    /**
     * Calculate technical score for a bid
     */
    public function calculateTechnicalScore(TenderBid $bid)
    {
        $evaluations = $bid->technicalEvaluations()
            ->where('status', 'final')
            ->get();

        if ($evaluations->isEmpty()) {
            return 0;
        }

        $totalWeightedScore = 0;
        $totalWeight = 0;

        foreach ($evaluations as $evaluation) {
            $criterion = $evaluation->criterion;
            $weight = $criterion->weight;
            $score = $evaluation->consensus_score ?? $evaluation->normalized_score ?? 0;
            
            $totalWeightedScore += ($weight * $score);
            $totalWeight += $weight;
        }

        return $totalWeight > 0 ? $totalWeightedScore / $totalWeight : 0;
    }

    /**
     * Calculate financial score for a bid
     */
    public function calculateFinancialScore(TenderBid $bid)
    {
        $tender = $bid->tender;
        $financialCriteria = $tender->financialCriteria()->first();
        
        if (!$financialCriteria || !$bid->evaluated_cost) {
            return 0;
        }

        $lowestCost = $tender->bids()
            ->where('compliance_status', 'compliant')
            ->where('technical_status', 'passed')
            ->whereNotNull('evaluated_cost')
            ->min('evaluated_cost');

        if ($lowestCost && $lowestCost > 0) {
            return ($lowestCost / $bid->evaluated_cost) * 100;
        }

        return 0;
    }

    /**
     * Calculate total score for a bid
     */
    public function calculateTotalScore(TenderBid $bid)
    {
        $technicalScore = $this->calculateTechnicalScore($bid);
        $financialScore = $this->calculateFinancialScore($bid);

        $tender = $bid->tender;
        $technicalWeight = $tender->technicalCriteria()->sum('weight');
        $financialWeight = $tender->financialCriteria()->sum('weight');
        $totalWeight = $technicalWeight + $financialWeight;

        if ($totalWeight > 0) {
            return (($technicalScore * $technicalWeight) + ($financialScore * $financialWeight)) / $totalWeight;
        }

        return 0;
    }

    /**
     * Process evaluation consensus
     */
    public function processConsensus(TenderBid $bid, TenderCriterion $criterion)
    {
        $evaluations = $bid->evaluations()
            ->where('tender_criterion_id', $criterion->id)
            ->where('status', 'submitted')
            ->get();

        if ($evaluations->isEmpty()) {
            return false;
        }

        // Calculate consensus score (average of submitted scores)
        $totalScore = $evaluations->sum('normalized_score');
        $consensusScore = $totalScore / $evaluations->count();

        // Update all evaluations with consensus score
        foreach ($evaluations as $evaluation) {
            $evaluation->update([
                'consensus_score' => $consensusScore,
                'status' => 'consensus',
                'consensus_at' => now()
            ]);
        }

        return true;
    }

    /**
     * Finalize evaluation for a bid
     */
    public function finalizeEvaluation(TenderBid $bid)
    {
        try {
            DB::beginTransaction();

            // Process consensus for all criteria
            $criteria = $bid->tender->criteria()->where('type', '!=', 'compliance')->get();
            
            foreach ($criteria as $criterion) {
                $this->processConsensus($bid, $criterion);
            }

            // Calculate final scores
            $technicalScore = $this->calculateTechnicalScore($bid);
            $financialScore = $this->calculateFinancialScore($bid);
            $totalScore = $this->calculateTotalScore($bid);

            // Update bid scores
            $bid->updateScores($technicalScore, $financialScore, $totalScore);

            // Check if technical score meets minimum threshold
            $technicalCriteria = $bid->tender->technicalCriteria();
            $minThreshold = $technicalCriteria->min('min_threshold') ?? 70;

            if ($technicalScore >= $minThreshold) {
                $bid->update(['technical_status' => 'passed']);
            } else {
                $bid->update(['technical_status' => 'failed']);
            }

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Tender Evaluation Finalization Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Rank bids for award
     */
    public function rankBids(Tender $tender)
    {
        $bids = $tender->bids()
            ->where('compliance_status', 'compliant')
            ->where('technical_status', 'passed')
            ->whereNotNull('total_score')
            ->orderBy('total_score', 'desc')
            ->get();

        $rank = 1;
        foreach ($bids as $bid) {
            $bid->update(['rank' => $rank]);
            $rank++;
        }

        return $bids;
    }

    /**
     * Check for abnormally low bids
     */
    public function checkAbnormallyLowBids(Tender $tender)
    {
        $compliantBids = $tender->bids()
            ->where('compliance_status', 'compliant')
            ->whereNotNull('evaluated_cost')
            ->get();

        if ($compliantBids->count() < 3) {
            return []; // Need at least 3 bids for ALB check
        }

        $costs = $compliantBids->pluck('evaluated_cost')->toArray();
        $average = array_sum($costs) / count($costs);
        $standardDeviation = $this->calculateStandardDeviation($costs);

        $albThreshold = $tender->financialCriteria()->first()->abnormally_low_threshold ?? 20; // 20% below average
        $albBids = [];

        foreach ($compliantBids as $bid) {
            $percentageBelowAverage = (($average - $bid->evaluated_cost) / $average) * 100;
            
            if ($percentageBelowAverage > $albThreshold) {
                $albBids[] = [
                    'bid' => $bid,
                    'percentage_below_average' => $percentageBelowAverage,
                    'average_cost' => $average,
                    'standard_deviation' => $standardDeviation
                ];
            }
        }

        return $albBids;
    }

    /**
     * Calculate standard deviation
     */
    private function calculateStandardDeviation($values)
    {
        $mean = array_sum($values) / count($values);
        $variance = 0;
        
        foreach ($values as $value) {
            $variance += pow($value - $mean, 2);
        }
        
        $variance = $variance / count($values);
        return sqrt($variance);
    }

    /**
     * Check for unbalanced bids
     */
    public function checkUnbalancedBids(Tender $tender)
    {
        $unbalancedBids = [];
        $threshold = $tender->financialCriteria()->first()->unbalanced_bid_threshold ?? 30; // 30% variance

        $bids = $tender->bids()
            ->where('compliance_status', 'compliant')
            ->whereNotNull('price_breakdown')
            ->get();

        foreach ($bids as $bid) {
            $priceBreakdown = $bid->price_breakdown;
            if (!$priceBreakdown || !is_array($priceBreakdown)) {
                continue;
            }

            $prices = array_column($priceBreakdown, 'unit_price');
            $averagePrice = array_sum($prices) / count($prices);
            $maxVariance = 0;

            foreach ($prices as $price) {
                $variance = abs(($price - $averagePrice) / $averagePrice) * 100;
                $maxVariance = max($maxVariance, $variance);
            }

            if ($maxVariance > $threshold) {
                $unbalancedBids[] = [
                    'bid' => $bid,
                    'max_variance' => $maxVariance,
                    'threshold' => $threshold
                ];
            }
        }

        return $unbalancedBids;
    }

    /**
     * Generate evaluation report
     */
    public function generateEvaluationReport(Tender $tender)
    {
        $report = [
            'tender_info' => [
                'tender_number' => $tender->tender_number,
                'title' => $tender->title,
                'evaluation_method' => $tender->evaluation_method,
                'close_date' => $tender->close_at,
                'total_bids' => $tender->bids()->count(),
                'compliant_bids' => $tender->compliantBids()->count(),
            ],
            'evaluation_summary' => [
                'technical_evaluated' => $tender->bids()->where('technical_status', '!=', 'pending')->count(),
                'technical_passed' => $tender->bids()->where('technical_status', 'passed')->count(),
                'financial_evaluated' => $tender->bids()->where('financial_status', '!=', 'pending')->count(),
                'awarded_bids' => $tender->bids()->where('overall_status', 'awarded')->count(),
            ],
            'ranked_bids' => $tender->bids()
                ->where('compliance_status', 'compliant')
                ->where('technical_status', 'passed')
                ->whereNotNull('rank')
                ->orderBy('rank')
                ->get()
                ->map(function ($bid) {
                    return [
                        'rank' => $bid->rank,
                        'supplier' => $bid->supplier->name,
                        'technical_score' => $bid->technical_score,
                        'financial_score' => $bid->financial_score,
                        'total_score' => $bid->total_score,
                        'evaluated_cost' => $bid->evaluated_cost,
                        'bid_amount' => $bid->bid_amount,
                    ];
                }),
            'abnormally_low_bids' => $this->checkAbnormallyLowBids($tender),
            'unbalanced_bids' => $this->checkUnbalancedBids($tender),
            'evaluation_committee' => $tender->evaluationCommittee()
                ->with('user')
                ->get()
                ->map(function ($member) {
                    return [
                        'role' => $member->role,
                        'user' => $member->user->name,
                        'has_conflict' => $member->has_conflict_of_interest,
                    ];
                }),
        ];

        return $report;
    }

    /**
     * Award tender to winning bid
     */
    public function awardTender(Tender $tender, TenderBid $bid, $awardedBy)
    {
        try {
            DB::beginTransaction();

            // Update bid status
            $bid->update(['overall_status' => 'awarded']);

            // Update tender status
            $tender->update([
                'status' => 'awarded',
                'award_date' => now()
            ]);

            // Create purchase order from awarded bid
            $purchaseFlowService = app(PurchaseFlowService::class);
            $po = $purchaseFlowService->createPurchaseOrderFromTenderBid($bid);

            DB::commit();
            return ['success' => true, 'po_id' => $po->id ?? null];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Tender Award Error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
} 