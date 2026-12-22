<?php

namespace Tests\Feature\Pricing;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use App\Modules\Pricing\Domain\RateDay;
use App\Modules\Pricing\Domain\RatePlan;
use App\Modules\Pricing\Domain\RatePlanStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_nightly_rates_are_scoped_exact_and_safe_to_retry(): void
    {
        $plan = RatePlan::factory()->create();
        $other = RatePlan::factory()->create();
        $manager = User::factory()->create(['role' => Role::Manager]);
        $plan->roomType->property->managers()->attach($manager);
        $path = $this->path($plan);
        $range = '?from=2027-01-01&to=2027-01-08';
        $row = $this->row(['price_amount_minor' => 9007199254740993]);
        $batch = ['days' => [$row]];

        $this->getJson($path.$range)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson($path, $batch)->assertForbidden();
        $this->actingAs($manager)->getJson($this->path($other).$range)->assertNotFound();
        $this->putJson($this->path($other), $batch)->assertNotFound();
        $swapped = str_replace("/rate-plans/{$plan->id}/", "/rate-plans/{$other->id}/", $path);
        $this->putJson($swapped, $batch)->assertNotFound();
        $this->putJson($path, $batch)->assertOk();
        $this->putJson($path, $batch)->assertOk();
        $this->assertDatabaseCount('rate_days', 1);
        $this->getJson($path.$range)->assertOk()->assertExactJson(['data' => [[...$row, 'price_amount_minor' => '9007199254740993']]]);
        $this->getJson($path.'?from=2027-01-08&to=2027-01-08')->assertOk()->assertExactJson(['data' => []]);
        $plan->update(['status' => RatePlanStatus::Archived]);
        $this->getJson($path.$range)->assertConflict();
        $this->putJson($path, ['days' => [$this->row()]])->assertConflict();
        $this->assertDatabaseHas('rate_days', ['rate_plan_id' => $plan->id, 'price_amount_minor' => 9007199254740993]);
    }

    public function test_one_invalid_currency_rolls_back_an_earlier_rate_change(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $rate = RateDay::factory()->create(['stay_date' => '2027-01-01', 'price_amount_minor' => 100]);
        $path = $this->path($rate->ratePlan);
        $first = $this->row();
        $second = $this->row(['stay_date' => '2027-01-02', 'currency' => 'AAA']);
        $this->putJson($path, ['days' => [$first, $second]])->assertUnprocessable()
            ->assertJsonValidationErrors('days.1.currency');
        $this->assertDatabaseCount('rate_days', 1);
        $this->assertSame(100, $rate->refresh()->price_amount_minor);

        foreach ([
            ['price_amount_minor' => 12.5], ['price_amount_minor' => '100'],
            ['price_amount_minor' => -1], ['minimum_stay' => 0],
            ['stay_date' => '2027-02-29'], ['closed_to_departure' => 'false'],
            ['rate_plan_id' => $rate->rate_plan_id],
        ] as $invalid) {
            $this->putJson($path, ['days' => [[...$first, ...$invalid]]])->assertUnprocessable();
        }
        $this->putJson($path, ['days' => [$first, $first]])->assertUnprocessable();
        $this->getJson($path.'?from=2027-02-01&to=2027-01-01')->assertUnprocessable();
        $this->assertDatabaseHas('rate_days', ['id' => $rate->id, 'price_amount_minor' => 100]);
    }

    private function row(array $overrides = []): array
    {
        return [...[
            'stay_date' => '2027-01-01', 'price_amount_minor' => 12500, 'currency' => 'EUR',
            'minimum_stay' => 2, 'closed_to_arrival' => false, 'closed_to_departure' => true,
        ], ...$overrides];
    }

    private function path(RatePlan $plan): string
    {
        $room = $plan->roomType;

        return "/api/manager/properties/{$room->property->slug}/room-types/{$room->slug}/rate-plans/{$plan->id}/rates";
    }
}
