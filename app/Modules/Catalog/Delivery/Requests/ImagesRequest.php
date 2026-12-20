<?php

namespace App\Modules\Catalog\Delivery\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImagesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'images' => ['present', 'array', 'list', 'max:20'],
            'images.*' => ['required', 'array:reference,alt_text'],
            'images.*.reference' => ['required', 'string', 'max:120', 'distinct', 'regex:/\A[a-z0-9][a-z0-9_-]*[.](jpg|jpeg|png|webp|avif)\z/'],
            'images.*.alt_text' => ['required', 'string', 'max:240'],
        ];
    }
}
