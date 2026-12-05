<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scholarships can have a number of places per period, and a discount that the checkout adds to the cart.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->unsignedSmallInteger('places')->nullable()->after('name');
            $table->unsignedInteger('discount_id')->nullable()->after('places');
            $table->foreign('discount_id')->references('id')->on('discounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropForeign(['discount_id']);
            $table->dropColumn(['places', 'discount_id']);
        });
    }
};
