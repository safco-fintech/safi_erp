<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            // Drop the existing enum column
            $table->dropColumn('status');
        });

        Schema::table('purchase_requisitions', function (Blueprint $table) {
            // Recreate with all required status values
            $table->enum('status', [
                'draft', 
                'pending_approval', 
                'approved', 
                'fully_approved',
                'pending_tender_creation',
                'pending_rfq_creation',
                'rejected', 
                'cancelled'
            ])->default('draft')->after('currency');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            // Drop the updated enum column
            $table->dropColumn('status');
        });

        Schema::table('purchase_requisitions', function (Blueprint $table) {
            // Restore original enum values
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'cancelled'])->default('draft')->after('currency');
        });
    }
};
