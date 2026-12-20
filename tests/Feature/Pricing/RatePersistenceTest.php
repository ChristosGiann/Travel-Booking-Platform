<?php

namespace Tests\Feature\Pricing;

use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Pricing\Domain\RateDay;
use App\Modules\Pricing\Domain\RatePlan;
use App\Modules\Pricing\Domain\RatePlanStatus;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RatePersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_rate_ownership_exact_minor_units_and_calendar_date_round_trip(): void
    {
        $room = RoomType::factory()->create();
        $plan = RatePlan::factory()->for($room)->create(['refundable' => true]);
        $day = RateDay::factory()->for($plan)->create([
            'stay_date' => '2027-03-28',
            'price_amount_minor' => 9007199254740993,
            'currency' => 'JPY',
            'minimum_stay' => 2,
            'closed_to_arrival' => true,
        ])->refresh();

        $this->assertSame(9007199254740993, $day->price_amount_minor);
        $this->assertSame('JPY', $day->currency);
        $this->assertSame('2027-03-28', $day->stay_date->toDateString());
        $this->assertSame(2, $day->minimum_stay);
        $this->assertTrue($day->closed_to_arrival);
        $this->assertFalse($day->closed_to_departure);
        $this->assertTrue($plan->refundable);
        $this->assertSame(RatePlanStatus::Draft, $plan->status);
        $this->assertTrue($day->ratePlan->is($plan));
        $this->assertTrue($plan->rateDays()->firstOrFail()->is($day));
        $this->assertTrue($plan->roomType->is($room));
        $this->assertTrue($room->ratePlans()->firstOrFail()->is($plan));
    }

    public function test_dates_are_unique_within_each_plan_and_zero_is_a_valid_price(): void
    {
        $first = RateDay::factory()->create(['stay_date' => '2027-01-01', 'price_amount_minor' => 0])->refresh();
        RateDay::factory()->create(['stay_date' => '2027-01-01']);
        RateDay::factory()->for($first->ratePlan)->create(['stay_date' => '2027-01-02']);
        $this->assertSame(0, $first->price_amount_minor);
        $this->assertDatabaseCount('rate_days', 3);
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        RateDay::factory()->for($first->ratePlan)->create(['stay_date' => '2027-01-01']);
    }

    #[DataProvider('invalidValues')]
    public function test_postgresql_rejects_invalid_values(string $table, string $field, mixed $value): void
    {
        $model = $table === 'rate_days' ? RateDay::factory()->create() : RatePlan::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        DB::table($table)->where('id', $model->id)->update([$field => $value]);
    }

    public static function invalidValues(): array
    {
        return [
            ['rate_days', 'price_amount_minor', -1],
            ['rate_days', 'minimum_stay', 0],
            ['rate_days', 'minimum_stay', -1],
            ['rate_days', 'currency', 'eur'],
            ['rate_days', 'currency', 'AAA'],
            ['rate_days', 'currency', 'XXX'],
            ['rate_plans', 'name', '   '],
            ['rate_plans', 'status', 'published'],
        ];
    }

    public function test_a_rate_plan_requires_a_real_room_type(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        RatePlan::factory()->create(['room_type_id' => 999999999]);
    }

    public function test_a_rate_day_requires_a_real_plan(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        RateDay::factory()->create(['rate_plan_id' => 999999999]);
    }

    public function test_a_plan_with_daily_rates_cannot_be_deleted(): void
    {
        $day = RateDay::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23001');
        $day->ratePlan->delete();
    }
}
