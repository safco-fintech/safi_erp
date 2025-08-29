<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class PurchaseApprovalService
{
    /**
     * Get required approval levels for a purchase amount
     */
    public function getRequiredApprovalLevels($amount)
    {
        $levels = SystemSetting::getValue('purchases_approval_levels', []) ?? [];
        $sequentialApproval = SystemSetting::getValue('purchases_sequential_approval', true);
        
        if (empty($levels)) {
            return [];
        }
        
        // Sort levels by order
        usort($levels, function($a, $b) {
            return ($a['order'] ?? 0) - ($b['order'] ?? 0);
        });
        
        if ($sequentialApproval) {
            // Sequential approval: return all levels in order
            return $levels;
        } else {
            // Amount-based approval: return only applicable levels
            $applicableLevels = [];
            foreach ($levels as $level) {
                $minAmount = $level['min_amount'] ?? 0;
                $maxAmount = $level['max_amount'] ?? PHP_FLOAT_MAX;
                
                if ($amount >= $minAmount && ($maxAmount === null || $amount <= $maxAmount)) {
                    $applicableLevels[] = $level;
                }
            }
            return $applicableLevels;
        }
    }
    
    /**
     * Get the next approver for a purchase requisition
     */
    public function getNextApprover($pr, $currentLevel = 0)
    {
        $requiredLevels = $this->getRequiredApprovalLevels($pr->total_amount);
        
        if ($currentLevel >= count($requiredLevels)) {
            return null; // All levels approved
        }
        
        $level = $requiredLevels[$currentLevel];
        
        if ($level['approver_type'] === 'role') {
            $roleId = $level['approver_id'];
            if ($roleId) {
                return User::role($roleId)->first();
            }
        } else {
            $userId = $level['approver_id'];
            if ($userId) {
                return User::find($userId);
            }
        }
        
        return null;
    }
    
    /**
     * Check if a user can approve a specific level
     */
    public function canUserApproveLevel($user, $pr, $levelIndex)
    {
        $requiredLevels = $this->getRequiredApprovalLevels($pr->total_amount);
        
        if ($levelIndex >= count($requiredLevels)) {
            return false;
        }
        
        $level = $requiredLevels[$levelIndex];
        
        if ($level['approver_type'] === 'role') {
            $roleId = $level['approver_id'];
            if ($roleId) {
                return $user->hasRole($roleId);
            }
        } else {
            $userId = $level['approver_id'];
            if ($userId) {
                return $user->id == $userId;
            }
        }
        
        return false;
    }
    
    /**
     * Process approval for a purchase requisition
     */
    public function processApproval($pr, $approver, $comments = null)
    {
        $currentLevel = $pr->current_approval_level ?? 0;
        $requiredLevels = $this->getRequiredApprovalLevels($pr->total_amount);
        
        // Check if this is the correct level to approve
        if ($currentLevel >= count($requiredLevels)) {
            throw new \Exception('Purchase requisition is already fully approved');
        }
        
        $currentApprovalLevel = $requiredLevels[$currentLevel];
        
        // Verify approver has permission
        if (!$this->canUserApproveLevel($approver, $pr, $currentLevel)) {
            throw new \Exception('You do not have permission to approve this level');
        }
        
        // Record approval
        $approvalHistory = $pr->approval_history ?? [];
        $approvalHistory[] = [
            'level' => $currentLevel + 1,
            'level_name' => $currentApprovalLevel['name'],
            'approver_id' => $approver->id,
            'approver_name' => $approver->name,
            'approved_at' => now()->toDateTimeString(),
            'comments' => $comments
        ];
        
        $pr->update([
            'approval_history' => $approvalHistory,
            'current_approval_level' => $currentLevel + 1
        ]);
        
        // Check if more approvals needed
        if ($currentLevel + 1 >= count($requiredLevels)) {
            // Final approval - PR is fully approved
            $pr->update(['status' => 'fully_approved']);
            $this->notifyRequester($pr, 'Purchase requisition fully approved');
            return 'fully_approved';
        } else {
            // More approvals needed - notify next approver
            $nextLevel = $requiredLevels[$currentLevel + 1];
            $this->notifyNextApprover($pr, $nextLevel);
            $pr->update(['status' => 'pending_approval']);
            return 'pending_next_approval';
        }
    }
    
    /**
     * Get approval status for display
     */
    public function getApprovalStatus($pr)
    {
        $currentLevel = $pr->current_approval_level ?? 0;
        $requiredLevels = $this->getRequiredApprovalLevels($pr->total_amount);
        $approvalHistory = $pr->approval_history ?? [];
        
        $result = [
            'total_levels' => count($requiredLevels),
            'completed_levels' => $currentLevel,
            'percentage' => $requiredLevels ? round(($currentLevel / count($requiredLevels)) * 100) : 0,
            'levels' => [],
            'status' => 'no_approval_required'
        ];
        
        if (empty($requiredLevels)) {
            return $result;
        }
        
        // Build levels array
        foreach ($requiredLevels as $index => $level) {
            $levelStatus = 'waiting';
            $approver = null;
            $approvedAt = null;
            
            if ($index < $currentLevel) {
                $levelStatus = 'completed';
                // Find approval in history
                foreach ($approvalHistory as $approval) {
                    if ($approval['level'] == $index + 1) {
                        $approvedAt = $approval['approved_at'];
                        break;
                    }
                }
            } elseif ($index == $currentLevel) {
                $levelStatus = 'current';
                $approver = $this->getNextApprover($pr, $index);
            }
            
            $result['levels'][] = [
                'name' => $level['name'],
                'approver' => $level['approver_type'] === 'role' ? 
                    \Spatie\Permission\Models\Role::find($level['approver_id'])->name ?? 'Unknown Role' :
                    \App\Models\User::find($level['approver_id'])->name ?? 'Unknown User',
                'status' => $levelStatus,
                'approved_at' => $approvedAt
            ];
        }
        
        if ($currentLevel >= count($requiredLevels)) {
            $result['status'] = 'fully_approved';
        } else {
            $result['status'] = 'pending_approval';
        }
        
        return $result;
    }
    
    /**
     * Notify the next approver
     */
    private function notifyNextApprover($pr, $level)
    {
        if (!$level['notify']) {
            return;
        }
        
        $approver = null;
        if ($level['approver_type'] === 'role') {
            $roleId = $level['approver_id'];
            if ($roleId) {
                $approver = User::role($roleId)->first();
            }
        } else {
            $userId = $level['approver_id'];
            if ($userId) {
                $approver = User::find($userId);
            }
        }
        
        if ($approver) {
            // TODO: Send notification
            Log::info("Purchase approval notification sent to: {$approver->name} for PR: {$pr->id}");
        }
    }
    
    /**
     * Notify the requester
     */
    private function notifyRequester($pr, $message)
    {
        // TODO: Send notification to requester
        Log::info("Purchase requisition notification sent to requester: {$message} for PR: {$pr->id}");
    }
    
    /**
     * Check if approval is required for a purchase amount
     */
    public function isApprovalRequired($amount)
    {
        $approvalEnabled = SystemSetting::getValue('purchases_approval_enabled', true);
        if (!$approvalEnabled) {
            return false;
        }
        
        $requiredLevels = $this->getRequiredApprovalLevels($amount);
        return !empty($requiredLevels);
    }
} 