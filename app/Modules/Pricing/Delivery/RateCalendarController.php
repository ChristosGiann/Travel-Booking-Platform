<?php

namespace App\Modules\Pricing\Delivery;

use App\Http\Requests\CalendarRangeRequest;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Pricing\Domain\RatePlan;
use App\Modules\Pricing\Domain\RatePlanStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RateCalendarController
{
    public function index(CalendarRangeRequest $request, Property $property, RoomType $roomType, RatePlan $ratePlan): AnonymousResourceCollection
    {
        $this->ensureEnabled($ratePlan);

        return RateDayResource::collection($ratePlan->rateDays()
            ->whereBetween('stay_date', [$request->validated('from'), $request->validated('to')])
            ->orderBy('stay_date')->get());
    }

    public function update(RateBatchRequest $request, Property $property, RoomType $roomType, RatePlan $ratePlan): AnonymousResourceCollection
    {
        $days = collect($request->validated('days'))->sortBy('stay_date');
        $updated = DB::transaction(function () use ($ratePlan, $days): array {
            $plan = RatePlan::query()->lockForUpdate()->findOrFail($ratePlan->id);
            $this->ensureEnabled($plan);
            $updated = [];

            foreach ($days as $index => $input) {
                try {
                    $updated[] = $plan->rateDays()->updateOrCreate(['stay_date' => $input['stay_date']], $input);
                } catch (QueryException $error) {
                    // The PostgreSQL constraint owns the supported currency list.
                    if ($error->getCode() === '23514' && str_contains($error->errorInfo[2] ?? '', '"rate_days_currency_check"')) {
                        throw ValidationException::withMessages([
                            "days.$index.currency" => 'The currency is not supported.',
                        ]);
                    }

                    throw $error;
                }
            }

            return $updated;
        });

        return RateDayResource::collection($updated);
    }

    private function ensureEnabled(RatePlan $ratePlan): void
    {
        abort_if($ratePlan->status === RatePlanStatus::Archived, 409, 'Nightly pricing is disabled for an archived rate plan.');
    }
}
