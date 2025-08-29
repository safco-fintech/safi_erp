<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->onDelete('cascade');
            $table->foreignId('tender_bid_id')->constrained()->onDelete('cascade');
            $table->foreignId('tender_criterion_id')->constrained()->onDelete('cascade');
            $table->foreignId('evaluator_id')->constrained('users')->onDelete('cascade');
            
            // Evaluation Details
            $table->decimal('raw_score', 5, 2)->nullable(); // e.g., 0-5 scale
            $table->decimal('normalized_score', 5, 2)->nullable(); // e.g., 0-100
            $table->text('comments')->nullable();
            $table->text('justification')->nullable();
            
            // Evaluation Status
            $table->enum('status', ['draft', 'submitted', 'consensus', 'final'])->default('draft');
            $table->boolean('is_consensus_score')->default(false);
            $table->decimal('consensus_score', 5, 2)->nullable();
            
            // Conflict of Interest
            $table->boolean('has_conflict_of_interest')->default(false);
            $table->text('conflict_declaration')->nullable();
            $table->boolean('is_blind_evaluation')->default(true);
            
            // Timestamps
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamp('consensus_at')->nullable();
            
            $table->timestamps();
            
            $table->unique(['tender_bid_id', 'tender_criterion_id', 'evaluator_id'], 'tender_eval_unique');
            $table->index(['tender_id', 'evaluator_id']);
            $table->index(['tender_bid_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_evaluations');
    }
}; 