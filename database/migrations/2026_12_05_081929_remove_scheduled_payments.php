<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the scheduled payments (installments of an enrollment), which could no longer be created or
 * checked out, and their setting. The invoice lines that billed an installment are detached from it:
 * these invoices keep their lines, amounts and payments.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('invoice_details')
            ->where('product_type', 'App\\Models\\ScheduledPayment')
            ->update(['product_type' => null, 'product_id' => null]);

        Schema::dropIfExists('scheduled_payments');

        DB::table('settings')->where('key', 'invoicing.allow_scheduled_payments')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('scheduled_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('enrollment_id');
            $table->bigInteger('value');
            $table->date('date');
            $table->integer('status')->nullable();
            $table->timestamps();
        });
    }
};
