<?php

namespace App\Modules\Identity\Delivery\Requests;

use App\Modules\Identity\Delivery\Rules\PasswordByteLength;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends ForgotPasswordRequest
{
    public function rules(): array
    {
        return [...parent::rules(),
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12), new PasswordByteLength],
        ];
    }
}
