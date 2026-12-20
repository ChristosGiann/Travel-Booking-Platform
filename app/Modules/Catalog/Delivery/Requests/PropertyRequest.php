<?php

namespace App\Modules\Catalog\Delivery\Requests;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyRequest extends FormRequest
{
    public function rules(): array
    {
        $unique = Rule::unique('properties', 'slug');
        if ($this->route('property') instanceof Property) {
            $unique->ignore($this->route('property'));
        }
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:255'],
            'slug' => [...$required, 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $unique],
            'description' => ['nullable', 'string', 'max:10000'],
            'address' => [...$required, 'string', 'max:255'],
            'city' => [...$required, 'string', 'max:255'],
            'country_code' => [...$required, 'string', 'regex:/\A[A-Z]{2}\z/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'status' => ['sometimes', 'required', Rule::enum(CatalogStatus::class)],
            'timezone' => ['sometimes', 'required', 'timezone', 'max:64'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $property = $this->route('property');
            $latitude = $this->exists('latitude') ? $this->input('latitude') : $property?->latitude;
            $longitude = $this->exists('longitude') ? $this->input('longitude') : $property?->longitude;
            if (($latitude === null) !== ($longitude === null)) {
                $validator->errors()->add('latitude', 'Latitude and longitude must both be provided or both be empty.');
            }
        }];
    }
}
