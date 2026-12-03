<?php

namespace Tests\Feature;

use App\Filament\Pages\ExternalReport;
use App\Models\Course;
use App\Models\Partner;
use App\Models\Period;
use App\Models\User;
use App\Models\Year;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExternalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['settings.external_courses_enabled' => true]);

        $this->seed(PermissionsSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    public function test_the_year_total_counts_each_partner_of_the_year_once(): void
    {
        $year = Year::factory()->create(['name' => '2025-2026']);
        $fall = Period::factory()->create(['name' => 'Fall', 'year_id' => $year->id, 'order' => 1]);
        $spring = Period::factory()->create(['name' => 'Spring', 'year_id' => $year->id, 'order' => 2]);
        [$firstPartner, $secondPartner] = Partner::factory()->count(2)->create();

        Course::factory()->create(['period_id' => $fall->id, 'partner_id' => $firstPartner->id]);
        Course::factory()->create(['period_id' => $fall->id, 'partner_id' => $firstPartner->id]);
        Course::factory()->create(['period_id' => $fall->id, 'partner_id' => $secondPartner->id]);
        Course::factory()->create(['period_id' => $spring->id, 'partner_id' => $firstPartner->id]);

        $rows = collect(Livewire::test(ExternalReport::class)->get('reportData'))->keyBy('name');

        $this->assertSame(2, $rows['Fall']['partnerships']);
        $this->assertSame(1, $rows['Spring']['partnerships']);
        $this->assertSame(2, $rows['2025-2026 '.__('Total')]['partnerships']);
    }

    public function test_the_year_total_only_counts_the_partners_of_the_displayed_periods(): void
    {
        $year = Year::factory()->create(['name' => '2025-2026']);
        $fall = Period::factory()->create(['name' => 'Fall', 'year_id' => $year->id, 'order' => 1]);
        $spring = Period::factory()->create(['name' => 'Spring', 'year_id' => $year->id, 'order' => 2]);
        [$firstPartner, $secondPartner] = Partner::factory()->count(2)->create();

        Course::factory()->create(['period_id' => $fall->id, 'partner_id' => $firstPartner->id]);
        Course::factory()->create(['period_id' => $spring->id, 'partner_id' => $secondPartner->id]);

        $rows = collect(Livewire::test(ExternalReport::class)->set('startFromPeriodId', $spring->id)->get('reportData'))
            ->keyBy('name');

        $this->assertArrayNotHasKey('Fall', $rows);
        $this->assertSame(1, $rows['2025-2026 '.__('Total')]['partnerships']);
    }
}
