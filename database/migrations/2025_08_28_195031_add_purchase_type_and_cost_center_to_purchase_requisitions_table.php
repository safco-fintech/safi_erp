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
            $table->string('purchase_type')->default('direct')->after('priority');
            $table->string('cost_center')->nullable()->after('department_id');
            $table->index(['purchase_type', 'status']);
            $table->index(['cost_center']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->dropIndex(['purchase_type', 'status']);
            $table->dropIndex(['cost_center']);
            $table->dropColumn(['purchase_type', 'cost_center']);
        });
    }
};
