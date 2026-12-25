<?php

namespace Tests\Feature\Inventory;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Inventory\Application\Availability;
use App\Modules\Inventory\Application\Stay;
use App\Modules\Inventory\Application\StayFailure;
use App\Modules\Inventory\Domain\InventoryDay;
use App\Modules\Pricing\Application\Sellability;
use App\Modules\Pricing\Domain\RateDay;
use App\Modules\Pricing\Domain\RatePlan;
use App\Modules\Pricing\Domain\RatePlanStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StayEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private RoomType $room;

    private RatePlan $plan;

    private Stay $stay;

    protected function setUp(): void
    {
        parent::setUp();
        $property = Property::factory()->create(['status' => CatalogStatus::Active, 'timezone' => 'Europe/Athens']);
        $this->room = RoomType::factory()->for($property)->create(['status' => CatalogStatus::Active, 'max_adults' => 2, 'max_children' => 2]);
        $this->plan = RatePlan::factory()->for($this->room)->create(['status' => RatePlanStatus::Active]);
        $this->stay = new Stay($this->room->id, '2027-03-27', '2027-03-30', 2, 2, 1);
        foreach (['2027-03-27', '2027-03-28', '2027-03-29'] as $date) {
            InventoryDay::factory()->for($this->room)->create(['stay_date' => $date, 'total_quantity' => 6]);
            RateDay::factory()->for($this->plan)->create(['stay_date' => $date, 'price_amount_minor' => 0]);
        }
    }

    public function test_stay_uses_only_occupied_dates_and_reads_the_bottleneck_from_postgresql(): void
    {
        $this->room->inventoryDays()->where('stay_date', '2027-03-28')->update(['held_quantity' => 1, 'booked_quantity' => 3]);
        $this->plan->rateDays()->where('stay_date', '2027-03-28')->update(['closed_to_arrival' => true, 'closed_to_departure' => true]);
        DB::enableQueryLog();
        $result = app(Sellability::class)->evaluate($this->stay, $this->plan->id);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertTrue($result->passed());
        $this->assertSame(2, $result->availableQuantity);
        foreach ($queries as $query) {
            $this->assertStringStartsWith('select', strtolower($query['query']));
        }
        $this->room->inventoryDays()->where('stay_date', '2027-03-28')->update(['booked_quantity' => 4]);
        $this->assertFailure(StayFailure::Insufficient);
        $this->room->inventoryDays()->where('stay_date', '2027-03-28')->update(['booked_quantity' => 5]);
        $this->assertFailure(StayFailure::Insufficient);
        $this->room->inventoryDays()->where('stay_date', '2027-03-28')->update(['closed' => true]);
        $this->assertFailure(StayFailure::Closed);
        $this->room->inventoryDays()->where('stay_date', '2027-03-28')->delete();
        $this->assertFailure(StayFailure::MissingInventory);
    }

    public function test_rates_cover_each_night_and_enforce_boundary_restrictions(): void
    {
        $this->plan->rateDays()->where('stay_date', '2027-03-27')->update(['closed_to_arrival' => true]);
        $this->assertFailure(StayFailure::Arrival);
        $this->plan->rateDays()->update(['closed_to_arrival' => false]);
        $this->plan->rateDays()->where('stay_date', '2027-03-29')->update(['closed_to_departure' => true]);
        $this->assertFailure(StayFailure::Departure);
        $this->plan->rateDays()->update(['closed_to_departure' => false]);
        $this->plan->rateDays()->where('stay_date', '2027-03-28')->update(['minimum_stay' => 4]);
        $this->assertFailure(StayFailure::MinimumStay);
        $this->plan->rateDays()->where('stay_date', '2027-03-28')->delete();
        $this->assertFailure(StayFailure::MissingRate);
        $oneNight = new Stay($this->room->id, '2027-03-27', '2027-03-28', 1, 1);
        $this->assertTrue(app(Sellability::class)->evaluate($oneNight, $this->plan->id)->passed());
        $this->plan->rateDays()->where('stay_date', '2027-03-27')->update(['closed_to_departure' => true]);
        $this->assertSame(StayFailure::Departure, app(Sellability::class)->evaluate($oneNight, $this->plan->id)->failure);
    }

    public function test_ownership_publication_and_occupancy_are_required(): void
    {
        $other = RatePlan::factory()->create(['status' => RatePlanStatus::Active]);
        $this->assertSame(StayFailure::InvalidPlan, app(Sellability::class)->evaluate($this->stay, $other->id)->failure);
        $this->plan->update(['status' => RatePlanStatus::Archived]);
        $this->assertFailure(StayFailure::InvalidPlan);
        foreach ([[3, 0], [1, 3], [2, 2]] as [$adults, $children]) {
            $stay = new Stay($this->room->id, '2027-03-27', '2027-03-30', 1, $adults, $children);
            $this->assertSame(StayFailure::Occupancy, app(Availability::class)->evaluate($stay)->failure);
        }
        $this->room->property->update(['status' => CatalogStatus::Draft]);
        $this->assertFailure(StayFailure::InactiveRoom);
    }

    public function test_invalid_dates_and_nonpositive_requests_are_rejected(): void
    {
        foreach ([
            ['2027-03-27', '2027-03-27', 1, 1, 0],
            ['2027-03-28', '2027-03-27', 1, 1, 0],
            ['2027-02-29', '2027-03-27', 1, 1, 0],
            ['2027-03-27', '2027-03-28', 0, 1, 0],
            ['2027-03-27', '2027-03-28', 1, 0, 0],
            ['2027-03-27', '2027-03-28', 1, 1, -1],
            ['2027-03-27', '2029-03-27', 1, 1, 0],
        ] as $values) {
            $this->assertSame(StayFailure::InvalidInput, app(Availability::class)->evaluate(new Stay($this->room->id, ...$values))->failure);
        }
    }

    private function assertFailure(StayFailure $failure): void
    {
        $result = app(Sellability::class)->evaluate($this->stay, $this->plan->id);
        $this->assertSame($failure, $result->failure);
        $this->assertNull($result->availableQuantity);
    }
}
