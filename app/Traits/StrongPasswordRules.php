<?php

namespace App\Traits;

trait StrongPasswordRules
{
    protected function strongPasswordRules(bool $required = true, bool $confirmed = false, ?int $max = 50): array
    {
        $rules = [
            $required ? 'required' : 'nullable',
            'string',
            'min:8',
            'regex:/[a-z]/',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
            'regex:/[\W_]/',
        ];

        if ($max) {
            $rules[] = 'max:' . $max;
        }

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
