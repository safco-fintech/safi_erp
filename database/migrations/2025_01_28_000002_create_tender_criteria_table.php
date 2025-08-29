<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->onDelete('cascade');
            
            // Criterion Type & Structure
            $table->enum('type', ['compliance', 'technical', 'financial']);
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('tender_criteria')->onDelete('cascade'); // For subcriteria
            
            // Scoring Configuration
            $table->decimal('weight', 5, 2)->default(0); // percentage
            $table->integer('max_score')->default(5); // e.g., 0-5 scale
            $table->decimal('min_threshold', 5, 2)->nullable(); // minimum pass mark
            $table->boolean('is_knockout')->default(false); // compliance gate
            $table->boolean('is_critical')->default(false); // additional knockout for technical
            
            // Validation & Auto-check
            $table->boolean('auto_validate')->default(false);
            $table->string('validation_type')->nullable(); // 'regex', 'file_presence', 'date_check', 'numeric_range'
            $table->json('validation_rules')->nullable(); // validation parameters
            $table->boolean('manual_verify')->default(true);
            
            // Scoring Rubric
            $table->json('scoring_rubric')->nullable(); // what 0/3/5 means
            $table->text('evaluation_guidance')->nullable();
            
            // Financial Specific
            $table->string('normalization_formula')->nullable(); // 'inverse_price', 'linear_scale', 'tco_model'
            $table->json('formula_parameters')->nullable(); // parameters for the formula
            $table->decimal('abnormally_low_threshold', 5, 2)->nullable(); // percentage below average
            $table->decimal('unbalanced_bid_threshold', 5, 2)->nullable(); // variance threshold
            
            // Order & Display
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            $table->index(['tender_id', 'type']);
            $table->index(['tender_id', 'parent_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_criteria');
    }
}; 