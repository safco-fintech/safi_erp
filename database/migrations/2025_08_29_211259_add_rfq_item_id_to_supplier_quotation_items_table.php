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
        Schema::table('supplier_quotation_items', function (Blueprint $table) {
            $table->foreignId('rfq_item_id')->nullable()->after('supplier_quotation_id')->constrained('request_for_quotation_items')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_quotation_items', function (Blueprint $table) {
            $table->dropForeign(['rfq_item_id']);
            $table->dropColumn('rfq_item_id');
        });
    }
};
