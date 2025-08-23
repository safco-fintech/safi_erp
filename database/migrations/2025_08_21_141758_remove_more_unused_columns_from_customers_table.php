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
            // Drop foreign key constraint first
            $table->dropForeign(['registrar']);
            
            // Remove additional unused columns
            $table->dropColumn([
                'registrar',
                'idType',
                'idNumber',
                'dateRegistered',
                'photo',
                'document'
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
            $table->unsignedBigInteger('registrar')->nullable()->after('email');
            $table->string('idType')->nullable()->after('registrar');
            $table->string('idNumber')->nullable()->after('idType');
            $table->date('dateRegistered')->nullable()->after('idNumber');
            $table->string('photo')->nullable()->after('dateRegistered');
            $table->string('document')->nullable()->after('photo');
        });
    }
};
