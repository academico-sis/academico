<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the coupons, which could be defined in the settings but were never used by the checkout.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('coupons');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->decimal('value', 8, 2);
            $table->timestamps();
        });
    }
};
