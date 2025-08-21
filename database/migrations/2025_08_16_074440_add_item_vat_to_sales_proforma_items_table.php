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
        Schema::table('sales_proforma_items', function (Blueprint $table) {
            $table->decimal('item_vat_rate', 5, 2)->default(0)->after('vat_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_proforma_items', function (Blueprint $table) {
            $table->dropColumn('item_vat_rate');
        });
    }
};
