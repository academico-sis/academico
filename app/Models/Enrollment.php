<?php

namespace App\Models;

use App\Events\EnrollmentCreated;
use App\Events\EnrollmentDeleting;
use App\Events\EnrollmentUpdated;
use App\Events\EnrollmentUpdating;
use App\Models\Interfaces\InvoiceableModel;
use App\Models\Skills\SkillEvaluation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Enrollment extends Model implements InvoiceableModel
{
    use HasFactory, LogsActivity;

    public const ENROLLMENT_STATUSES_TO_COUNT_IN_STATS = ['1', '2'];

    protected $guarded = ['id'];

    protected $appends = ['type', 'name', 'result_name', 'product_code', 'price', 'price_with_currency'];

    protected $with = ['student', 'course', 'childrenEnrollments'];

    protected $dispatchesEvents = [
        'deleting' => EnrollmentDeleting::class,
        'created' => EnrollmentCreated::class,
        'updating' => EnrollmentUpdating::class,
        'updated' => EnrollmentUpdated::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeReal($query)
    {
        return $query
            ->whereDoesntHave('childrenEnrollments')
            ->whereIn('status_id', ['1', '2'])
            ->get();
    }

    public function scopeNoresult($query)
    {
        return $query->doesntHave('result');
    }

    public function scopePeriod(Builder $query, int $periodId)
    {
        return $query->whereHas('course', function ($q) use ($periodId) {
            $q->where('period_id', $periodId);
        });
    }

    public function scopeCourse(Builder $query, int $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    public function markAsPaid()
    {
        $this->status_id = 2;
        $this->save();

        // also mark children as paid
        foreach ($this->childrenEnrollments as $child) {
            $child->status_id = 2;
            $child->save();
        }
    }

    public function isPaid()
    {
        return $this->status_id === 2;
    }

    /** Invoices are kept as issued: marking the enrollment as unpaid leaves its invoice lines */
    public function markAsUnpaid()
    {
        $this->status_id = 1;
        $this->save();

        // also mark children as unpaid
        foreach ($this->childrenEnrollments as $child) {
            $child->status_id = 1;
            $child->save();
        }
    }

    /**
     * Whether the enrollment can be invoiced at checkout: it is pending, it is not the enrollment in a module (the
     * parent course is invoiced), and it has no invoice that is not canceled, so that it is never invoiced twice.
     * Further payments are added to the invoice it already has.
     */
    public function canBeCheckedOut(): bool
    {
        return (int) $this->status_id === 1
            && $this->parent_id === null
            && $this->activeInvoices()->isEmpty();
    }

    /**
     * The invoices of the enrollment that are not canceled.
     *
     * @return Collection<int, Invoice>
     */
    public function activeInvoices(): Collection
    {
        return Invoice::query()
            ->whereIn('id', $this->invoiceDetails()->select('invoice_id'))
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->orderBy('id')
            ->get();
    }

    /**
     * The invoice that still has something to pay, where further payments of the enrollment are recorded.
     */
    public function openInvoice(): ?Invoice
    {
        return $this->activeInvoices()->first(fn (Invoice $invoice): bool => $invoice->status !== Invoice::STATUS_PAID);
    }

    /**
     * A pending or paid enrollment is paid when it has invoices that are not canceled, and all of them are paid.
     * Canceled, transferred and refunded enrollments keep their status.
     */
    public function refreshPaymentStatus(): void
    {
        if (! in_array((int) $this->status_id, [1, 2], true)) {
            return;
        }

        $invoices = $this->activeInvoices();
        $statusId = $invoices->isNotEmpty() && $invoices->every(fn (Invoice $invoice): bool => $invoice->status === Invoice::STATUS_PAID) ? 2 : 1;

        if ((int) $this->status_id !== $statusId) {
            $this->update(['status_id' => $statusId]);
        }
    }

    /**
     * Cancel the invoices of the enrollment, such as when the student is refunded or does not take the course.
     */
    public function cancelInvoices(): void
    {
        foreach ($this->activeInvoices() as $invoice) {
            $invoice->cancel();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function invoiceDetails(): MorphMany
    {
        return $this->morphMany(InvoiceDetail::class, 'product');
    }

    public function invoices()
    {
        return $this->invoiceDetails->map(fn (InvoiceDetail $invoiceDetail) => $invoiceDetail->invoice)->filter();
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function scholarships(): BelongsToMany
    {
        return $this->belongsToMany(Scholarship::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(Result::class)
            ->with('result_name')
            ->with('comments');
    }

    public function childrenEnrollments(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function enrollmentStatus(): BelongsTo
    {
        return $this->belongsTo(EnrollmentStatusType::class, 'status_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESORS
    |--------------------------------------------------------------------------
    */

    public function getResultNameAttribute()
    {
        return $this->result->result_name->name ?? '-';
    }

    public function skillEvaluations(): HasMany
    {
        return $this->hasMany(SkillEvaluation::class);
    }

    public function getStudentNameAttribute()
    {
        return $this->student->name ?? '';
    }

    public function getNameAttribute()
    {
        return __('Enrollment for').' '.$this->student_name;
    }

    public function getTypeAttribute(): string
    {
        return 'enrollment';
    }

    public function getStudentAgeAttribute()
    {
        return $this->student->student_age;
    }

    public function getStudentBirthdateAttribute()
    {
        return $this->student->birthdate;
    }

    public function getDateAttribute()
    {
        return Carbon::parse($this->created_at, 'UTC')->locale(App::getLocale())->isoFormat('LL');
    }

    public function getChildrenCountAttribute()
    {
        return self::where('parent_id', $this->id)->count();
    }

    public function getChildrenAttribute()
    {
        return self::where('parent_id', $this->id)->with('course')->get();
    }

    public function getStatusAttribute()
    {
        return $this->enrollmentStatus->name;
    }

    public function getProductCodeAttribute()
    {
        return $this->course->rhythm->product_code ?? ' ';
    }

    public function getAttendanceRatioAttribute()
    {
        $courseEventIds = $this->course->events->pluck('id');
        $attendances = $this->student->attendance()->with('event')->get()->whereIn('event_id', $courseEventIds);
        if ($attendances->count() > 0) {
            return round(100 * (($attendances->where('attendance_type_id', 1)->count() + $attendances->where('attendance_type_id', 2)->count() * 0.75) / $attendances->count()));
        }
    }

    public function getAbsenceCountAttribute()
    {
        $courseEventIds = $this->course->events->pluck('id');
        $attendances = $this->student->attendance()->with('event')->get()->whereIn('event_id', $courseEventIds);

        return $attendances->where('attendance_type_id', 3)->count() + $attendances->where('attendance_type_id', 4)->count();
    }

    public function getPrice($value)
    {
        if ($value !== null) {
            return $value / 100;
        }

        // we default to the course price or 0 (because some screens need a value here, it cannot be null)
        return $this->course->price ?? 0;
    }

    /**
     * Whether the settings allow deleting the enrollment for good. An invoiced enrollment is always kept, since
     * invoices are kept once issued: change its status instead.
     */
    public function canBeDeleted(): bool
    {
        return config('settings.enrollments_can_be_deleted') && ! $this->isInvoiced();
    }

    /** Whether the enrollment, or one of its module enrollments, is on an invoice */
    public function isInvoiced(): bool
    {
        return $this->invoiceDetails()->exists()
            || $this->childrenEnrollments()->whereHas('invoiceDetails')->exists();
    }

    public function getTotalPaidPriceAttribute()
    {
        $total = 0;
        foreach ($this->invoices() as $invoice) {
            $total += $invoice->paidTotal();
        }

        return $total;
    }

    public function totalPaidPrice()
    {
        $total = 0;
        foreach ($this->invoices() as $invoice) {
            $total += $invoice->paidTotal();
        }

        return $total;
    }

    public function getHasBookForCourseAttribute()
    {
        if ($this->course->books->count() > 0) {
            foreach ($this->course->books as $book) {
                // if the student doesn't have one of the course books
                if ($this->student->books->where('id', $book->id)->count() == 0) {
                    return false;
                }

                // if one book is expired
                if ($this->student && $this->student->books->where('id', $book->id)->filter(fn ($book) => $book->pivot->expiry_date == null || $book->pivot->expiry_date > Carbon::now())->count() == 0) {
                    return 'EXP';
                }
            }

            return 'OK';
        }
    }

    public function getBalanceAttribute()
    {
        if (! config('invoicing.invoices_contain_enrollments_only')) {
            abort(422, 'Configuration options forbid to access this value');
        }

        $balance = $this->total_price;
        foreach ($this->invoices() as $invoice) {
            $balance -= $invoice->paidTotal();
        }

        return $balance;
    }

    public function price(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->getPrice($value),
        );
    }

    public function totalPrice(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->getPrice($value),
            set: fn ($value) => $value * 100,
        );
    }

    public function getPriceWithCurrencyAttribute(): string
    {
        if (config('academico.currency_position') === 'before') {
            return config('academico.currency_symbol').' '.$this->total_price;
        }

        return $this->total_price.' '.config('academico.currency_symbol');
    }
}
