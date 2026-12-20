<?php

namespace App\Modules\Catalog\Delivery\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AmenitiesRequest extends FormRequest
{
    public function rules(): array
    {
        return ['amenity_ids' => ['present', 'array', 'list', 'max:50'], 'amenity_ids.*' => ['required', 'integer', 'distinct', 'exists:amenities,id']];
    }
}
