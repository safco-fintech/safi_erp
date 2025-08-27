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
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'credit_limit')) {
                $table->decimal('credit_limit', 15, 2)->nullable()->after('has_cash_deposit');
            }
            if (!Schema::hasColumn('customers', 'company_name')) {
                $table->string('company_name')->nullable()->after('credit_limit');
            }
            if (!Schema::hasColumn('customers', 'company_registration_number')) {
                $table->string('company_registration_number')->nullable()->after('company_name');
            }
            if (!Schema::hasColumn('customers', 'tin_number')) {
                $table->string('tin_number')->nullable()->after('company_registration_number');
            }
            if (!Schema::hasColumn('customers', 'vat_number')) {
                $table->string('vat_number')->nullable()->after('tin_number');
            }
            if (!Schema::hasColumn('customers', 'company_address')) {
                $table->text('company_address')->nullable()->after('vat_number');
            }
            if (!Schema::hasColumn('customers', 'business_description')) {
                $table->text('business_description')->nullable()->after('company_address');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'credit_limit',
                'company_name',
                'company_registration_number',
                'tin_number',
                'vat_number',
                'company_address',
                'business_description'
            ]);
        });
    }
};
