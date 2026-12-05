<?php

namespace App\Models;

use App\Traits\PriceTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A line of an invoice. It keeps what was billed when the invoice was issued: name, price before tax, quantity,
 * and the name and rate of its tax.
 */
class InvoiceDetail extends Model
{
    use HasFactory, LogsActivity;
    use PriceTrait;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $appends = ['price_with_currency'];

    /** Adding, changing or removing a line changes what remains to be paid on the invoice */
    protected static function booted(): void
    {
        static::saved(fn (InvoiceDetail $invoiceDetail) => $invoiceDetail->invoice?->refreshStatus());
        static::deleted(fn (InvoiceDetail $invoiceDetail) => $invoiceDetail->invoice?->refreshStatus());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get the parent invoiceable model
     */
    public function product(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The price of the line times its quantity, in cents. Prices are given before tax: when the line has no tax,
     * this is also what the client pays.
     */
    public function subtotalInCents(): int
    {
        return (int) round((float) $this->getAttributes()['price'] * (float) $this->quantity);
    }

    /** The tax of the line, in cents, rounded on each line */
    public function taxInCents(): int
    {
        return (int) round($this->subtotalInCents() * (float) $this->tax_rate / 100);
    }

    /** What the client pays for the line, tax included, in cents */
    public function totalInCents(): int
    {
        return $this->subtotalInCents() + $this->taxInCents();
    }

    public function hasTax(): bool
    {
        return (float) $this->tax_rate != 0.0;
    }
}
