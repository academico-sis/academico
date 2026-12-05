<?php

namespace App\Models;

use App\Traits\ValueTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\App;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Payment extends Model
{
    use HasFactory, LogsActivity;
    use ValueTrait;

    protected $guarded = ['id'];

    protected $appends = ['date_for_humans', 'value_with_currency'];

    /** Each payment changes what remains to be paid on its invoice */
    protected static function booted(): void
    {
        static::saved(fn (Payment $payment) => $payment->invoice?->refreshStatus());
        static::deleted(fn (Payment $payment) => $payment->invoice?->refreshStatus());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    public function valueInCents(): int
    {
        return (int) round((float) $this->getAttributes()['value']);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function paymentmethod(): BelongsTo
    {
        return $this->belongsTo(Paymentmethod::class, 'payment_method', 'code')->withDefault();
    }

    public function getEnrollmentNameAttribute(): string
    {
        if ($this->invoice && $this->invoice->enrollments()->exists()) {
            return $this->invoice->enrollments->first()->student_name; // TODO fix this, an invoice can theoretically contain several enrollments
        }

        return '';
    }

    public function getDateForHumansAttribute()
    {
        if ($this->date) {
            return Carbon::parse($this->date, 'UTC')->locale(App::getLocale())->isoFormat('LL');
        }

        return Carbon::parse($this->created_at, 'UTC')->locale(App::getLocale())->isoFormat('LL');
    }

    public function getMonthAttribute()
    {
        return Carbon::parse($this->date)->locale(App::getLocale())->isoFormat('MMMM Y');
    }
}
