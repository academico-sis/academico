<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A scholarship identifies the enrollments it is given to. It may have a number of places for each period, and a
 * discount: the reduction itself is a discount line, added to the cart at checkout.
 */
class Scholarship extends Model
{
    use HasFactory, LogsActivity;
    use SoftDeletes;

    protected $table = 'scholarships';

    protected $guarded = ['id'];

    protected $casts = [
        'places' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    public function enrollments(): BelongsToMany
    {
        return $this->belongsToMany(Enrollment::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    /**
     * The enrollments that take a place of the scholarship in the period: pending and paid enrollments in a course
     * of the period.
     */
    public function enrollmentsInPeriod(int $periodId): int
    {
        return $this->enrollments()
            ->whereIn('status_id', Enrollment::ENROLLMENT_STATUSES_TO_COUNT_IN_STATS)
            ->whereHas('course', fn ($query) => $query->where('period_id', $periodId))
            ->count();
    }

    /** Whether the scholarship has more enrollments than places in the period. A scholarship without places has no limit. */
    public function isOverbookedInPeriod(int $periodId): bool
    {
        return $this->places !== null && $this->enrollmentsInPeriod($periodId) > $this->places;
    }
}
