<?php

namespace App\Modules\Inventory\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class InventoryBatchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'days' => ['required', 'array', 'list', 'max:366'],
            'days.*' => ['required', 'array:stay_date,total_quantity,closed'],
            'days.*.stay_date' => ['required', 'date_format:Y-m-d', 'not_regex:/^0000-/', 'distinct:strict'],
            'days.*.total_quantity' => ['required', 'integer:strict', 'between:0,2147483647'],
            'days.*.closed' => ['required', 'boolean:strict'],
        ];
    }
}
