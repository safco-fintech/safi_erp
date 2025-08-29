<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TenderCriterion extends Model
{
    use HasFactory;

    protected $fillable = [
        'tender_id', 'type', 'name', 'description', 'parent_id', 'weight', 'max_score',
        'min_threshold', 'is_knockout', 'is_critical', 'auto_validate', 'validation_type',
        'validation_rules', 'manual_verify', 'scoring_rubric', 'evaluation_guidance',
        'normalization_formula', 'formula_parameters', 'abnormally_low_threshold',
        'unbalanced_bid_threshold', 'display_order', 'is_active'
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'max_score' => 'integer',
        'min_threshold' => 'decimal:2',
        'is_knockout' => 'boolean',
        'is_critical' => 'boolean',
        'auto_validate' => 'boolean',
        'manual_verify' => 'boolean',
        'validation_rules' => 'array',
        'scoring_rubric' => 'array',
        'formula_parameters' => 'array',
        'abnormally_low_threshold' => 'decimal:2',
        'unbalanced_bid_threshold' => 'decimal:2',
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    // Constants
    const TYPES = ['compliance', 'technical', 'financial'];
    const VALIDATION_TYPES = ['regex', 'file_presence', 'date_check', 'numeric_range'];

    // Relationships
    public function tender()
    {
        return $this->belongsTo(Tender::class);
    }

    public function parent()
    {
        return $this->belongsTo(TenderCriterion::class, 'parent_id');
    }

    public function subcriteria()
    {
        return $this->hasMany(TenderCriterion::class, 'parent_id');
    }

    public function evaluations()
    {
        return $this->hasMany(TenderEvaluation::class);
    }

    public function bidDocuments()
    {
        return $this->hasMany(TenderBidDocument::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeCompliance($query)
    {
        return $query->where('type', 'compliance');
    }

    public function scopeTechnical($query)
    {
        return $query->where('type', 'technical');
    }

    public function scopeFinancial($query)
    {
        return $query->where('type', 'financial');
    }

    public function scopeKnockout($query)
    {
        return $query->where('is_knockout', true);
    }

    public function scopeCritical($query)
    {
        return $query->where('is_critical', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    // Helper Methods
    public function isCompliance()
    {
        return $this->type === 'compliance';
    }

    public function isTechnical()
    {
        return $this->type === 'technical';
    }

    public function isFinancial()
    {
        return $this->type === 'financial';
    }

    public function hasSubcriteria()
    {
        return $this->subcriteria()->exists();
    }

    public function isParent()
    {
        return $this->parent_id === null;
    }

    public function getTypeLabel()
    {
        return ucfirst($this->type);
    }

    public function getValidationTypeLabel()
    {
        return match($this->validation_type) {
            'regex' => 'Regular Expression',
            'file_presence' => 'File Presence',
            'date_check' => 'Date Check',
            'numeric_range' => 'Numeric Range',
            default => $this->validation_type
        };
    }

    public function getNormalizationFormulaLabel()
    {
        return match($this->normalization_formula) {
            'inverse_price' => 'Inverse Price',
            'linear_scale' => 'Linear Scale',
            'tco_model' => 'Total Cost of Ownership (TCO)',
            default => $this->normalization_formula
        };
    }

    public function getScoringRubricText()
    {
        if (!$this->scoring_rubric) {
            return null;
        }

        $text = [];
        foreach ($this->scoring_rubric as $score => $description) {
            $text[] = "Score {$score}: {$description}";
        }

        return implode("\n", $text);
    }

    public function validateDocument($document)
    {
        if (!$this->auto_validate || !$this->validation_rules) {
            return ['valid' => true, 'message' => 'Manual validation required'];
        }

        switch ($this->validation_type) {
            case 'regex':
                return $this->validateRegex($document);
            case 'file_presence':
                return $this->validateFilePresence($document);
            case 'date_check':
                return $this->validateDateCheck($document);
            case 'numeric_range':
                return $this->validateNumericRange($document);
            default:
                return ['valid' => false, 'message' => 'Unknown validation type'];
        }
    }

    private function validateRegex($document)
    {
        $pattern = $this->validation_rules['pattern'] ?? '';
        $content = $document->content ?? '';
        
        if (preg_match($pattern, $content)) {
            return ['valid' => true, 'message' => 'Pattern matched successfully'];
        }
        
        return ['valid' => false, 'message' => 'Content does not match required pattern'];
    }

    private function validateFilePresence($document)
    {
        $requiredFiles = $this->validation_rules['required_files'] ?? [];
        $uploadedFiles = $document->files ?? [];
        
        $missingFiles = array_diff($requiredFiles, $uploadedFiles);
        
        if (empty($missingFiles)) {
            return ['valid' => true, 'message' => 'All required files present'];
        }
        
        return ['valid' => false, 'message' => 'Missing files: ' . implode(', ', $missingFiles)];
    }

    private function validateDateCheck($document)
    {
        $dateField = $this->validation_rules['date_field'] ?? '';
        $minDate = $this->validation_rules['min_date'] ?? null;
        $maxDate = $this->validation_rules['max_date'] ?? null;
        
        $dateValue = $document->{$dateField} ?? null;
        
        if (!$dateValue) {
            return ['valid' => false, 'message' => 'Date field not found'];
        }
        
        $date = \Carbon\Carbon::parse($dateValue);
        
        if ($minDate && $date < \Carbon\Carbon::parse($minDate)) {
            return ['valid' => false, 'message' => "Date is before minimum allowed date: {$minDate}"];
        }
        
        if ($maxDate && $date > \Carbon\Carbon::parse($maxDate)) {
            return ['valid' => false, 'message' => "Date is after maximum allowed date: {$maxDate}"];
        }
        
        return ['valid' => true, 'message' => 'Date validation passed'];
    }

    private function validateNumericRange($document)
    {
        $field = $this->validation_rules['field'] ?? '';
        $min = $this->validation_rules['min'] ?? null;
        $max = $this->validation_rules['max'] ?? null;
        
        $value = $document->{$field} ?? null;
        
        if ($value === null) {
            return ['valid' => false, 'message' => 'Numeric field not found'];
        }
        
        if (!is_numeric($value)) {
            return ['valid' => false, 'message' => 'Field value is not numeric'];
        }
        
        if ($min !== null && $value < $min) {
            return ['valid' => false, 'message' => "Value {$value} is below minimum {$min}"];
        }
        
        if ($max !== null && $value > $max) {
            return ['valid' => false, 'message' => "Value {$value} is above maximum {$max}"];
        }
        
        return ['valid' => true, 'message' => 'Numeric validation passed'];
    }

    public function calculateNormalizedScore($rawScore)
    {
        if ($rawScore === null || $this->max_score <= 0) {
            return 0;
        }

        return ($rawScore / $this->max_score) * 100;
    }

    public function isPassingScore($score)
    {
        if ($this->min_threshold === null) {
            return true;
        }

        return $score >= $this->min_threshold;
    }
} 