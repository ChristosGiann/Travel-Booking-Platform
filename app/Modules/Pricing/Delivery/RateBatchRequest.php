<?php

namespace App\Modules\Pricing\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class RateBatchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'days' => ['required', 'array', 'list', 'max:366'],
            'days.*' => ['required', 'array:stay_date,price_amount_minor,currency,minimum_stay,closed_to_arrival,closed_to_departure'],
            'days.*.stay_date' => ['required', 'date_format:Y-m-d', 'not_regex:/^0000-/', 'distinct:strict'],
            'days.*.price_amount_minor' => ['required', 'integer:strict', 'min:0'],
            'days.*.currency' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            'days.*.minimum_stay' => ['required', 'integer:strict', 'between:1,32767'],
            'days.*.closed_to_arrival' => ['required', 'boolean:strict'],
            'days.*.closed_to_departure' => ['required', 'boolean:strict'],
        ];
    }
}
