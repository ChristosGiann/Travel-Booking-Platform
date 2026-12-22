<?php

namespace App\Modules\Pricing\Delivery;

use App\Modules\Pricing\Domain\RatePlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RatePlanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('PATCH') ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::enum(RatePlanStatus::class)],
            'refundable' => ['sometimes', 'required', 'boolean:strict'],
            'id' => ['missing'],
            'room_type_id' => ['missing'],
            'property_id' => ['missing'],
        ];
    }
}
