<?php

namespace App\Modules\Pricing\Domain;

use Carbon\CarbonImmutable;
use Database\Factories\RateDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonImmutable $stay_date */
#[Fillable(['rate_plan_id', 'stay_date', 'price_amount_minor', 'currency', 'minimum_stay', 'closed_to_arrival', 'closed_to_departure'])]
#[UseFactory(RateDayFactory::class)]
class RateDay extends Model
{
    /** @use HasFactory<RateDayFactory> */
    use HasFactory;

    protected $attributes = ['minimum_stay' => 1, 'closed_to_arrival' => false, 'closed_to_departure' => false];

    protected function casts(): array
    {
        return [
            'stay_date' => 'immutable_date:Y-m-d',
            'price_amount_minor' => 'integer',
            'minimum_stay' => 'integer',
            'closed_to_arrival' => 'boolean',
            'closed_to_departure' => 'boolean',
        ];
    }

    /** @return BelongsTo<RatePlan, $this> */
    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class);
    }
}
