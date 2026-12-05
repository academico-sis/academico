<?php

namespace Tests\Feature;

use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Enrollments\RelationManagers\ScholarshipsRelationManager;
use App\Filament\Resources\Scholarships\Pages\ManageScholarships;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Models\Course;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\PermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A scholarship can have a number of places per period. Pending and paid enrollments of the period take a place;
 * giving the scholarship beyond its places is allowed, with a warning.
 */
class ScholarshipPlacesTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('enrollment_status_types')->insert([
            ['id' => 1, 'name' => json_encode(['fr' => 'Pending'])],
            ['id' => 2, 'name' => json_encode(['fr' => 'Paid'])],
            ['id' => 3, 'name' => json_encode(['fr' => 'Cancelled'])],
        ]);
        $this->seed(PermissionsSeeder::class);

        $this->period = Period::factory()->create();
        app(Settings::class)->set(['current_period' => $this->period->id]);

        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    private function enrollment(int $statusId = 1, ?Period $period = null): Enrollment
    {
        return Enrollment::factory()->create([
            'course_id' => Course::factory()->create(['period_id' => ($period ?? $this->period)->id])->id,
            'status_id' => $statusId,
        ]);
    }

    public function test_pending_and_paid_enrollments_of_the_period_take_a_place(): void
    {
        $scholarship = Scholarship::factory()->create(['places' => 2]);
        $scholarship->enrollments()->attach([
            $this->enrollment(1)->id,
            $this->enrollment(2)->id,
            $this->enrollment(3)->id,
            $this->enrollment(1, Period::factory()->create())->id,
        ]);

        $this->assertSame(2, $scholarship->enrollmentsInPeriod($this->period->id));
        $this->assertFalse($scholarship->isOverbookedInPeriod($this->period->id));

        $scholarship->enrollments()->attach($this->enrollment()->id);
        $this->assertTrue($scholarship->isOverbookedInPeriod($this->period->id));
        $this->assertFalse(Scholarship::factory()->create(['places' => null])->isOverbookedInPeriod($this->period->id));
    }

    public function test_giving_a_scholarship_beyond_its_places_warns_but_is_allowed(): void
    {
        $scholarship = Scholarship::factory()->create(['places' => 1]);
        $first = $this->enrollment();
        $second = $this->enrollment();

        Livewire::test(ScholarshipsRelationManager::class, ['ownerRecord' => $first, 'pageClass' => ViewEnrollment::class])
            ->callAction(TestAction::make('attach')->table(), data: ['recordId' => $scholarship->id])
            ->assertNotNotified(__('All the places of this scholarship are taken'));

        Livewire::test(ScholarshipsRelationManager::class, ['ownerRecord' => $second, 'pageClass' => ViewEnrollment::class])
            ->callAction(TestAction::make('attach')->table(), data: ['recordId' => $scholarship->id])
            ->assertNotified(__('All the places of this scholarship are taken'));

        $this->assertTrue($second->scholarships()->whereKey($scholarship->id)->exists());
    }

    public function test_the_first_scholarship_can_be_created_with_places_and_a_discount(): void
    {
        $discount = Discount::factory()->create();

        $this->assertTrue(ScholarshipResource::canAccess());

        Livewire::test(ManageScholarships::class)
            ->callAction('create', data: ['name' => 'Merit', 'places' => 10, 'discount_id' => $discount->id])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('scholarships', ['name' => 'Merit', 'places' => 10, 'discount_id' => $discount->id]);
    }
}
