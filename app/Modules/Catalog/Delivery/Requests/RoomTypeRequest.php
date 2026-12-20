<?php

namespace App\Modules\Catalog\Delivery\Requests;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RoomTypeRequest extends FormRequest
{
    public function rules(): array
    {
        $roomType = $this->route('roomType');
        $slug = Rule::unique('room_types')->where('property_id', $this->route('property')->id);
        if ($roomType instanceof RoomType) {
            $slug->ignore($roomType);
        }
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:255'],
            'slug' => [...$required, 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
            'description' => ['nullable', 'string', 'max:10000'],
            'base_occupancy' => [...$required, 'integer', 'between:1,2147483647'],
            'max_occupancy' => [...$required, 'integer', 'between:1,2147483647'],
            'max_adults' => [...$required, 'integer', 'between:1,2147483647'],
            'max_children' => [...$required, 'integer', 'between:0,2147483647'],
            'total_inventory' => ['sometimes', 'required', 'integer', 'between:0,2147483647'],
            'status' => ['sometimes', 'required', Rule::enum(CatalogStatus::class)],
            'property_id' => ['missing'],
            'id' => ['missing'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $roomType = $this->route('roomType');
            $base = $this->input('base_occupancy', $roomType?->base_occupancy);
            $total = $this->input('max_occupancy', $roomType?->max_occupancy);
            $adults = $this->input('max_adults', $roomType?->max_adults);
            $children = $this->input('max_children', $roomType?->max_children);
            if ($base > $total) {
                $validator->errors()->add('base_occupancy', 'Base occupancy cannot exceed maximum occupancy.');
            }
            if ($adults === null && $children === null) {
                return;
            }
            if ($adults === null || $children === null || $adults > $total || $children > $total || $adults + $children < $total) {
                $validator->errors()->add('max_occupancy', 'Adult and child limits must both be set, each within maximum occupancy and together able to reach it.');
            }
        }];
    }
}
