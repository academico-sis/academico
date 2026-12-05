<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An invoice, kept once issued: its lines, number and client do not change, and it is canceled rather than deleted.
 *
 * Its status follows its payments: unpaid, partially paid or paid. A canceled invoice keeps its number and its
 * payments, but no longer counts as owed, and its status no longer changes.
 */
class Invoice extends Model
{
    use HasFactory, LogsActivity;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIALLY_PAID = 'partially_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => self::STATUS_UNPAID,
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_UNPAID => __('Unpaid'),
            self::STATUS_PARTIALLY_PAID => __('Partially paid'),
            self::STATUS_PAID => __('Paid'),
            self::STATUS_CANCELLED => __('Canceled'),
        ];
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_PAID => 'success',
            self::STATUS_PARTIALLY_PAID => 'warning',
            self::STATUS_UNPAID => 'danger',
            default => 'gray',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? (string) $this->status;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function invoiceDetails(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class)->orderByRaw("CASE WHEN product_type like '%Enrollment' THEN 10 WHEN product_type like '%Fee' THEN 5 ELSE 0 END desc");
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidTotal(): float
    {
        return $this->paidInCents() / 100;
    }

    /**
     * The lines of the invoice that bill an enrollment.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class)->where('product_type', Enrollment::class);
    }

    /**
     * The enrollments billed by the invoice.
     *
     * @return Collection<int, Enrollment>
     */
    public function billedEnrollments(): Collection
    {
        return $this->enrollments()->get()
            ->map(fn (InvoiceDetail $invoiceDetail): ?Model => $invoiceDetail->product)
            ->filter(fn (?Model $product): bool => $product instanceof Enrollment)
            ->values();
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function invoiceType(): BelongsTo
    {
        return $this->belongsTo(InvoiceType::class);
    }

    /**
     * Give the invoice its number and reference, once, when it is issued. With automatic numbering, invoices are
     * numbered from 1 for each invoice type and each year of their date; the rows read are locked until the end of
     * the transaction, so that two invoices issued at the same time cannot get the same number. With manual
     * numbering, the reference is the receipt number.
     */
    public function setNumber(): void
    {
        if (config('invoicing.invoice_numbering') === 'manual') {
            $this->update(['reference' => $this->receipt_number]);

            return;
        }

        $date = $this->date ?? Carbon::parse($this->created_at);

        $lastNumber = self::query()
            ->where('invoice_type_id', $this->invoice_type_id)
            ->whereYear('date', $date->year)
            ->whereKeyNot($this->id)
            ->lockForUpdate()
            ->max('invoice_number');

        $number = ((int) $lastNumber) + 1;

        $this->update([
            'invoice_number' => $number,
            'reference' => $this->invoiceType?->name.$date->format('y').'-'.$number,
        ]);
    }

    /**
     * The reference given when the invoice was issued, such as FA26-7, or the receipt number with manual numbering.
     */
    public function getInvoiceReferenceAttribute(): ?string
    {
        return $this->reference;
    }

    /** What the client pays, tax included */
    public function totalPrice(): float
    {
        return $this->totalInCents() / 100;
    }

    /**
     * What the client pays, tax included, in cents. Amounts are added up in cents: adding up decimal amounts leaves
     * rounding errors, such as a balance of 0.00 that is not zero.
     */
    public function totalInCents(): int
    {
        return (int) $this->invoiceDetails->sum(fn (InvoiceDetail $invoiceDetail): int => $invoiceDetail->totalInCents());
    }

    /** The total before tax, in cents */
    public function subtotalInCents(): int
    {
        return (int) $this->invoiceDetails->sum(fn (InvoiceDetail $invoiceDetail): int => $invoiceDetail->subtotalInCents());
    }

    public function hasTaxes(): bool
    {
        return $this->invoiceDetails->contains(fn (InvoiceDetail $invoiceDetail): bool => $invoiceDetail->hasTax());
    }

    /**
     * The taxes of the invoice, added up for each tax name and rate, in cents.
     *
     * @return list<array{name: string, rate: float, amount: int}>
     */
    public function taxBreakdown(): array
    {
        return $this->invoiceDetails
            ->filter(fn (InvoiceDetail $invoiceDetail): bool => $invoiceDetail->hasTax())
            ->groupBy(fn (InvoiceDetail $invoiceDetail): string => $invoiceDetail->tax_name.'|'.(float) $invoiceDetail->tax_rate)
            ->map(fn ($invoiceDetails): array => [
                'name' => (string) ($invoiceDetails->first()->tax_name ?? __('Tax')),
                'rate' => (float) $invoiceDetails->first()->tax_rate,
                'amount' => (int) $invoiceDetails->sum(fn (InvoiceDetail $invoiceDetail): int => $invoiceDetail->taxInCents()),
            ])
            ->values()
            ->all();
    }

    public function paidInCents(): int
    {
        return (int) $this->payments->sum(fn (Payment $payment): int => $payment->valueInCents());
    }

    /**
     * What remains to be paid, read from the database rather than from the loaded relations. A payment being edited
     * is left out, so that its new amount can be checked against the balance.
     */
    public function remainingInCents(?Payment $ignoredPayment = null): int
    {
        $total = (int) $this->invoiceDetails()->get()->sum(fn (InvoiceDetail $invoiceDetail): int => $invoiceDetail->totalInCents());

        $paid = (int) $this->payments()
            ->when($ignoredPayment?->exists, fn ($query) => $query->whereKeyNot($ignoredPayment->id))
            ->sum('value');

        return $total - $paid;
    }

    public function getBalanceAttribute(): float
    {
        return ($this->totalInCents() - $this->paidInCents()) / 100;
    }

    /**
     * Compute the status of the invoice from its lines and payments, then the payment status of the enrollments it
     * bills. An invoice is paid when its payments cover its total, which is also the case of an invoice of 0.
     * A canceled invoice is left as it is.
     */
    public function refreshStatus(): void
    {
        // this instance may be an old copy, such as the invoice loaded by a payment when it was created
        $this->refresh()->load(['invoiceDetails', 'payments']);

        if ($this->isCancelled()) {
            return;
        }

        $total = $this->totalInCents();
        $paid = $this->paidInCents();

        $status = match (true) {
            $paid >= $total => self::STATUS_PAID,
            $paid > 0 => self::STATUS_PARTIALLY_PAID,
            default => self::STATUS_UNPAID,
        };

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }

        foreach ($this->billedEnrollments() as $enrollment) {
            $enrollment->refreshPaymentStatus();
        }
    }

    /**
     * Cancel the invoice. It keeps its number and its payments. The enrollments it bills keep their status, unless
     * a new status is given for them.
     */
    public function cancel(?int $enrollmentStatusId = null): void
    {
        if ($this->isCancelled()) {
            return;
        }

        DB::transaction(function () use ($enrollmentStatusId): void {
            $this->update(['status' => self::STATUS_CANCELLED]);

            if ($enrollmentStatusId !== null) {
                foreach ($this->billedEnrollments() as $enrollment) {
                    $enrollment->update(['status_id' => $enrollmentStatusId]);
                }
            }
        });
    }
}
