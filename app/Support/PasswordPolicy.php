<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    public static function rules(): array
    {
        return ['string', 'max:72', Password::min(12), function ($attribute, $value, $fail) {
            if (strlen((string) $value) > 72) {
                $fail('The password must not exceed 72 bytes.');
            }
        }];
    }
}
