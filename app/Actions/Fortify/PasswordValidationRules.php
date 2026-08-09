<?php

namespace App\Actions\Fortify;

use App\Traits\StrongPasswordRules;
use Laravel\Fortify\Rules\Password;

trait PasswordValidationRules
{
    use StrongPasswordRules;

    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array
     */

    protected function passwordRules()
    {
        return [
            'required',
            'string',
            (new Password)->length(8)->requireUppercase()->requireNumeric()->requireSpecialCharacter(),
            'regex:/[a-z]/',
            'confirmed',
        ];
    }

}
