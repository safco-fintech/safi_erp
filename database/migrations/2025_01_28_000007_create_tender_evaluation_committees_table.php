<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_evaluation_committees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Committee Role
            $table->enum('role', [
                'procurement_officer', 'technical_evaluator', 'financial_evaluator', 
                'chair', 'observer', 'legal_advisor', 'approver', 'auditor'
            ]);
            
            // Evaluation Scope
            $table->json('evaluation_scope')->nullable(); // which criteria they can evaluate
            $table->boolean('can_view_financial')->default(false);
            $table->boolean('can_view_technical')->default(true);
            $table->boolean('can_view_compliance')->default(true);
            
            // Committee Management
            $table->boolean('is_active')->default(true);
            $table->boolean('has_conflict_of_interest')->default(false);
            $table->text('conflict_declaration')->nullable();
            $table->timestamp('conflict_declared_at')->nullable();
            
            // Assignment Details
            $table->foreignId('assigned_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('assigned_at');
            $table->timestamp('accepted_at')->nullable();
            $table->text('assignment_notes')->nullable();
            
            $table->timestamps();
            
            $table->unique(['tender_id', 'user_id']);
            $table->index(['tender_id', 'role']);
            $table->index(['tender_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_evaluation_committees');
    }
}; 