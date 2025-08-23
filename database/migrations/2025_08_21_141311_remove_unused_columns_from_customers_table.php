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
            // Remove unused columns
            $table->dropColumn([
                'work',
                'workAddress',
                'phone2',
                'category',
                'dob',
                'region_id',
                'district_id',
                'sex',
                'relation',
                'company_address',
                'business_description'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Add back the removed columns
            $table->string('work')->nullable()->after('description');
            $table->string('workAddress')->nullable()->after('work');
            $table->string('phone2')->nullable()->after('email');
            $table->enum('category', ['Individual', 'Business'])->nullable()->after('phone2');
            $table->date('dob')->nullable()->after('category');
            $table->unsignedBigInteger('region_id')->nullable()->after('dob');
            $table->unsignedBigInteger('district_id')->nullable()->after('region_id');
            $table->enum('sex', ['Male', 'Female'])->nullable()->after('district_id');
            $table->string('relation')->nullable()->after('sex');
            $table->text('company_address')->nullable()->after('vat_number');
            $table->text('business_description')->nullable()->after('company_address');
            
            // Add foreign key constraints back
            $table->foreign('region_id')->references('id')->on('regions')->onDelete('set null');
            $table->foreign('district_id')->references('id')->on('districts')->onDelete('set null');
        });
    }
};
