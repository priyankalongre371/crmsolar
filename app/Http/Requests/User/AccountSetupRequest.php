<?php

namespace App\Http\Requests\User;

use App\Traits\StrongPasswordRules;
use Illuminate\Foundation\Http\FormRequest;

class AccountSetupRequest extends FormRequest
{
    use StrongPasswordRules;
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $global = global_setting();

        $rules = [
            'company_name' => 'required',
            'full_name' => 'required',
            'email' => 'required|email:rfc,strict',
            'password' => $this->strongPasswordRules(),
        ];

        if ($global && $global->sign_up_terms == 'yes') {
            $rules['terms_and_conditions'] = 'required';
        }

        return $rules;
    }

}
