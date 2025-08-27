<?php

namespace App\Services;

use App\Models\Inventory\Item;
use App\Models\InventoryCostLayer;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryCostService
{
    /**
     * Get the configured cost method from system settings
     */
    private function getCostMethod(): string
    {
        return SystemSetting::where('key', 'inventory_cost_method')->value('value') ?? 'fifo';
    }

    /**
     * Add inventory (purchase, adjustment in, opening balance, etc.)
     */
    public function addInventory(
        int $itemId,
        float $quantity,
        float $unitCost,
        string $transactionType,
        string $reference = null,
        string $transactionDate = null
    ): void {
        $transactionDate = $transactionDate ?: Carbon::now()->toDateString();
        
        // Create cost layer
        InventoryCostLayer::create([
            'item_id' => $itemId,
            'reference' => $reference,
            'transaction_type' => $transactionType,
            'quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $quantity * $unitCost,
            'transaction_date' => $transactionDate,
            'is_consumed' => false,
        ]);

        // Update item's weighted average cost if using weighted average method
        if ($this->getCostMethod() === 'weighted_average') {
            $this->updateWeightedAverageCost($itemId);
        }
    }

    /**
     * Remove inventory (sale, adjustment out, etc.) and return cost information
     */
    public function removeInventory(
        int $itemId,
        float $quantity,
        string $transactionType,
        string $reference = null,
        string $transactionDate = null
    ): array {
        $transactionDate = $transactionDate ?: Carbon::now()->toDateString();
        $costMethod = $this->getCostMethod();
        
        if ($costMethod === 'fifo') {
            return $this->removeInventoryFIFO($itemId, $quantity, $transactionType, $reference, $transactionDate);
        } else {
            return $this->removeInventoryWeightedAverage($itemId, $quantity, $transactionType, $reference, $transactionDate);
        }
    }

    /**
     * Remove inventory using FIFO method
     */
    private function removeInventoryFIFO(
        int $itemId,
        float $quantity,
        string $transactionType,
        string $reference,
        string $transactionDate
    ): array {
        $totalCost = 0;
        $remainingQuantity = $quantity;
        $costBreakdown = [];

        // Get available cost layers ordered by date (FIFO)
        $costLayers = InventoryCostLayer::where('item_id', $itemId)
            ->where('remaining_quantity', '>', 0)
            ->where('is_consumed', false)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        foreach ($costLayers as $layer) {
            if ($remainingQuantity <= 0) break;

            $quantityToTake = min($remainingQuantity, $layer->remaining_quantity);
            $layerCost = $quantityToTake * $layer->unit_cost;
            
            $totalCost += $layerCost;
            $costBreakdown[] = [
                'layer_id' => $layer->id,
                'quantity' => $quantityToTake,
                'unit_cost' => $layer->unit_cost,
                'total_cost' => $layerCost,
            ];

            // Update the layer
            $layer->remaining_quantity -= $quantityToTake;
            if ($layer->remaining_quantity <= 0) {
                $layer->is_consumed = true;
            }
            $layer->save();

            $remainingQuantity -= $quantityToTake;
        }

        // If no cost layers were found or total cost is 0, use item's cost_price as fallback
        if ($totalCost == 0) {
            $item = Item::find($itemId);
            $fallbackCost = $item->cost_price ?? 0;
            $totalCost = $quantity * $fallbackCost;
            
            $costBreakdown[] = [
                'quantity' => $quantity,
                'unit_cost' => $fallbackCost,
                'total_cost' => $totalCost,
                'note' => 'Using item cost_price as fallback - no cost layers available'
            ];
        }

        // Create negative cost layer for the removal
        InventoryCostLayer::create([
            'item_id' => $itemId,
            'reference' => $reference,
            'transaction_type' => $transactionType,
            'quantity' => -$quantity,
            'remaining_quantity' => 0,
            'unit_cost' => $totalCost / $quantity,
            'total_cost' => -$totalCost,
            'transaction_date' => $transactionDate,
            'is_consumed' => true,
        ]);

        return [
            'total_cost' => $totalCost,
            'average_unit_cost' => $quantity > 0 ? $totalCost / $quantity : 0,
            'cost_breakdown' => $costBreakdown,
        ];
    }

    /**
     * Remove inventory using Weighted Average method
     */
    private function removeInventoryWeightedAverage(
        int $itemId,
        float $quantity,
        string $transactionType,
        string $reference,
        string $transactionDate
    ): array {
        $item = Item::find($itemId);
        $averageCost = $item->cost_price ?? 0;
        $totalCost = $quantity * $averageCost;

        // Create negative cost layer for the removal
        InventoryCostLayer::create([
            'item_id' => $itemId,
            'reference' => $reference,
            'transaction_type' => $transactionType,
            'quantity' => -$quantity,
            'remaining_quantity' => 0,
            'unit_cost' => $averageCost,
            'total_cost' => -$totalCost,
            'transaction_date' => $transactionDate,
            'is_consumed' => true,
        ]);

        return [
            'total_cost' => $totalCost,
            'average_unit_cost' => $averageCost,
            'cost_breakdown' => [
                [
                    'quantity' => $quantity,
                    'unit_cost' => $averageCost,
                    'total_cost' => $totalCost,
                ]
            ],
        ];
    }

    /**
     * Update item's weighted average cost
     */
    private function updateWeightedAverageCost(int $itemId): void
    {
        $item = Item::find($itemId);
        if (!$item) return;

        // Calculate weighted average from all cost layers
        $layers = InventoryCostLayer::where('item_id', $itemId)
            ->where('remaining_quantity', '>', 0)
            ->where('is_consumed', false)
            ->get();

        $totalQuantity = $layers->sum('remaining_quantity');
        $totalValue = $layers->sum(function ($layer) {
            return $layer->remaining_quantity * $layer->unit_cost;
        });

        if ($totalQuantity > 0) {
            $weightedAverageCost = $totalValue / $totalQuantity;
            $item->update(['cost_price' => $weightedAverageCost]);
        }
    }

    /**
     * Get current inventory value for an item
     */
    public function getInventoryValue(int $itemId): array
    {
        $costMethod = $this->getCostMethod();
        
        if ($costMethod === 'fifo') {
            return $this->getInventoryValueFIFO($itemId);
        } else {
            return $this->getInventoryValueWeightedAverage($itemId);
        }
    }

    /**
     * Get inventory value using FIFO method
     */
    private function getInventoryValueFIFO(int $itemId): array
    {
        $layers = InventoryCostLayer::where('item_id', $itemId)
            ->where('remaining_quantity', '>', 0)
            ->where('is_consumed', false)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalQuantity = $layers->sum('remaining_quantity');
        $totalValue = $layers->sum(function ($layer) {
            return $layer->remaining_quantity * $layer->unit_cost;
        });

        return [
            'total_quantity' => $totalQuantity,
            'total_value' => $totalValue,
            'average_cost' => $totalQuantity > 0 ? $totalValue / $totalQuantity : 0,
            'cost_layers' => $layers->map(function ($layer) {
                return [
                    'date' => $layer->transaction_date,
                    'quantity' => $layer->remaining_quantity,
                    'unit_cost' => $layer->unit_cost,
                    'total_value' => $layer->remaining_quantity * $layer->unit_cost,
                ];
            }),
        ];
    }

    /**
     * Get inventory value using Weighted Average method
     */
    private function getInventoryValueWeightedAverage(int $itemId): array
    {
        $item = Item::find($itemId);
        $currentStock = $item->current_stock ?? 0;
        $averageCost = $item->cost_price ?? 0;
        $totalValue = $currentStock * $averageCost;

        return [
            'total_quantity' => $currentStock,
            'total_value' => $totalValue,
            'average_cost' => $averageCost,
            'cost_layers' => [
                [
                    'date' => Carbon::now()->toDateString(),
                    'quantity' => $currentStock,
                    'unit_cost' => $averageCost,
                    'total_value' => $totalValue,
                ]
            ],
        ];
    }

    /**
     * Recalculate all costs for an item (useful for data corrections)
     */
    public function recalculateItemCosts(int $itemId): void
    {
        $costMethod = $this->getCostMethod();
        
        if ($costMethod === 'weighted_average') {
            $this->updateWeightedAverageCost($itemId);
        }
        // For FIFO, costs are already tracked in layers, no recalculation needed
    }
} 