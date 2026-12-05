<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Taxes become a rate on each invoice line, with the name of the tax, instead of separate lines computed once at
 * checkout. The rate of existing lines is set to 0: it was never applied, and their taxes, if any, are separate
 * lines, so their totals do not change. The final price of lines, a copy of their price that nothing read, is
 * dropped.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoice_details', function (Blueprint $table) {
            $table->string('tax_name')->nullable()->after('tax_rate');
        });

        DB::table('invoice_details')->where('tax_rate', '!=', 0)->update(['tax_rate' => 0]);

        Schema::table('invoice_details', function (Blueprint $table) {
            $table->dropColumn('final_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_details', function (Blueprint $table) {
            $table->bigInteger('final_price')->nullable()->after('tax_rate');
            $table->dropColumn('tax_name');
        });
    }
};
