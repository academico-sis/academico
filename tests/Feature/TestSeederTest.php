<?php

namespace Tests\Feature;

use App\Filament\Pages\InternalReport;
use App\Filament\Pages\LevelsAndRhythmsReport;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Level;
use App\Models\Period;
use App\Models\Result;
use App\Models\User;
use App\Models\Year;
use App\Services\Settings;
use Database\Seeders\TestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TestSeederTest extends TestCase
{
    use RefreshDatabase;

    /** Seeding takes a few seconds: the sample data is seeded once and checked from several angles */
    public function test_the_sample_data_is_complete_and_coherent(): void
    {
        $this->seed(TestSeeder::class);

        $this->assertSeveralSchoolYearsOfHistory();
        $this->assertCefrLevels();
        $this->assertCurrentAndNextPeriods();
        $this->assertDemoAccountsHaveData();
        $this->assertTeachersAreNeverBookedTwice();
        $this->assertReportsComparePeriodsAndLevels();
    }

    private function assertSeveralSchoolYearsOfHistory(): void
    {
        $this->assertGreaterThanOrEqual(4, Year::count());

        $pastPeriods = Period::where('end', '<', today())->get();
        $this->assertGreaterThanOrEqual(12, $pastPeriods->count());

        foreach ($pastPeriods as $period) {
            $courseIds = $period->courses()->internal()->pluck('id');
            $enrollments = Enrollment::whereIn('course_id', $courseIds);

            $this->assertGreaterThan(0, $courseIds->count(), $period->name);
            $this->assertGreaterThan(0, (clone $enrollments)->where('status_id', 2)->count(), $period->name);
            $this->assertGreaterThan(0, Result::whereIn('enrollment_id', (clone $enrollments)->pluck('id'))->count(), $period->name);
            $this->assertGreaterThan(0, Attendance::whereIn('event_id', Event::whereIn('course_id', $courseIds)->pluck('id'))->count(), $period->name);
        }

        // past enrollments are mostly paid, some were canceled
        $pastEnrollments = Enrollment::whereIn('course_id', Course::whereIn('period_id', $pastPeriods->modelKeys())->pluck('id'));
        $this->assertGreaterThan(0.8 * (clone $pastEnrollments)->count(), (clone $pastEnrollments)->where('status_id', 2)->count());
        $this->assertGreaterThan(0, (clone $pastEnrollments)->where('status_id', 3)->count());

        // the school grows from one year to the next
        $fallEnrollments = Period::where('name', 'like', 'Fall %')->where('end', '<', today())->orderBy('id')->get()
            ->map(fn (Period $period) => $period->real_enrollments()->count());
        $this->assertGreaterThan($fallEnrollments->first(), $fallEnrollments->last());
    }

    private function assertCefrLevels(): void
    {
        $this->assertSame(['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], Level::orderBy('id')->pluck('reference')->unique()->values()->all());
        $this->assertContains('B2.1', Level::pluck('name'));

        foreach (Course::internal()->with(['level', 'books'])->get() as $course) {
            $this->assertStringContainsString($course->level->name, $course->name);
            $this->assertStringEndsWith($course->level->reference, $course->books->first()->name);
        }
    }

    private function assertCurrentAndNextPeriods(): void
    {
        $settings = app(Settings::class);
        $current = Period::findOrFail($settings->get('current_period'));
        $this->assertTrue(today()->between($current->start, $current->end));
        $this->assertGreaterThan(0, $current->courses()->count());
        $this->assertGreaterThan(0, $current->real_enrollments()->count());

        $next = Period::findOrFail($settings->get('default_enrollment_period'));
        $this->assertTrue($next->start->isAfter($current->end));
        $this->assertGreaterThan(0, $next->enrollments()->where('status_id', 1)->count());
    }

    private function assertDemoAccountsHaveData(): void
    {
        $currentPeriodId = app(Settings::class)->get('current_period');

        $teacher = User::where('email', 'teacher@academico.test')->firstOrFail();
        $this->assertTrue(Course::where('teacher_id', $teacher->id)->where('period_id', $currentPeriodId)->exists());

        $student = User::where('email', 'student@academico.test')->firstOrFail();
        $periods = Enrollment::where('student_id', $student->id)->get()->pluck('course.period_id')->unique();
        $this->assertGreaterThanOrEqual(5, $periods->count());
    }

    private function assertTeachersAreNeverBookedTwice(): void
    {
        $overlaps = Event::query()->toBase()->whereNotNull('teacher_id')->orderBy('start')->get(['teacher_id', 'start', 'end'])
            ->groupBy(fn (object $event) => $event->teacher_id.'-'.substr($event->start, 0, 10))
            ->sum(fn ($events) => $events->values()->sliding(2)->filter(fn ($pair) => $pair->last()->start < $pair->first()->end)->count());

        $this->assertSame(0, $overlaps);
    }

    private function assertReportsComparePeriodsAndLevels(): void
    {
        $this->actingAs(User::where('email', 'contact@thomasdebay.com')->firstOrFail());

        $rows = collect(Livewire::test(InternalReport::class)->get('reportData'));
        $this->assertSame(Year::count(), $rows->where('isYearSummary', true)->count());
        $this->assertSame(Period::count(), $rows->where('isYearSummary', false)->count());

        $levels = collect(Livewire::test(LevelsAndRhythmsReport::class)->get('levelsData'))->pluck('level');
        $this->assertGreaterThanOrEqual(4, $levels->count());
        $this->assertTrue($levels->every(fn (string $level) => in_array($level, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function seedingDates(): array
    {
        return [
            'in Summer' => ['2027-07-20 10:00'],
            'between two terms' => ['2027-12-30 10:00'],
        ];
    }

    #[DataProvider('seedingDates')]
    public function test_the_sample_data_can_be_seeded_at_any_date(string $date): void
    {
        $this->travelTo($date);

        $this->seed(TestSeeder::class);

        $settings = app(Settings::class);
        $current = Period::findOrFail($settings->get('current_period'));
        $this->assertTrue(today()->between($current->start, $current->end));
        $this->assertTrue(Period::whereKey($settings->get('default_enrollment_period'))->where('start', '>', today())->exists());
        $this->assertTrue(User::where('email', 'student@academico.test')->exists());
    }
}
