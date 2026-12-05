<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives invoices a status (unpaid, partially paid, paid or canceled) and a reference fixed when they are issued.
 *
 * The status of existing invoices is computed from their lines and payments, in cents. Their reference is the one
 * the panel showed until now, so that it no longer changes when the numbering setting or the invoice type changes.
 * The statuses of enrollments are left as they are.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('status')->default('unpaid')->after('invoice_type_id');
            $table->string('reference')->nullable()->after('invoice_number');
        });

        $storedNumbering = DB::table('settings')->where('key', 'invoicing.invoice_numbering')->value('value');
        $numbering = $storedNumbering !== null ? json_decode($storedNumbering, true) : config('invoicing.invoice_numbering');
        $invoiceTypeNames = DB::table('invoice_types')->pluck('name', 'id');

        DB::table('invoices')->orderBy('id')->chunkById(500, function ($invoices) use ($numbering, $invoiceTypeNames): void {
            $invoiceIds = $invoices->pluck('id');

            $totals = DB::table('invoice_details')
                ->whereIn('invoice_id', $invoiceIds)
                ->whereNull('deleted_at')
                ->get(['invoice_id', 'price', 'quantity'])
                ->groupBy('invoice_id')
                ->map(fn ($lines): int => $lines->sum(fn ($line): int => (int) round($line->price * $line->quantity)));

            $paidTotals = DB::table('payments')
                ->whereIn('invoice_id', $invoiceIds)
                ->groupBy('invoice_id')
                ->selectRaw('invoice_id, SUM(value) as paid')
                ->pluck('paid', 'invoice_id');

            foreach ($invoices as $invoice) {
                $total = (int) ($totals[$invoice->id] ?? 0);
                $paid = (int) ($paidTotals[$invoice->id] ?? 0);

                $typeName = $invoiceTypeNames[$invoice->invoice_type_id] ?? null;
                $reference = $numbering === 'manual'
                    ? $invoice->receipt_number
                    : ($typeName !== null && $invoice->invoice_number !== null && $invoice->created_at !== null
                        ? $typeName.Carbon::parse($invoice->created_at)->format('y').'-'.$invoice->invoice_number
                        : null);

                DB::table('invoices')->where('id', $invoice->id)->update([
                    'status' => match (true) {
                        $paid >= $total => 'paid',
                        $paid > 0 => 'partially_paid',
                        default => 'unpaid',
                    },
                    'reference' => $reference,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['status', 'reference']);
        });
    }
};
