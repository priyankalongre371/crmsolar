<?php

namespace App\Http\Requests\Admin\User;

use App\Http\Requests\CoreRequest;
use App\Traits\StrongPasswordRules;

class StoreUser extends CoreRequest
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
        return [
            'name' => 'required:max:50',
            'email' => 'required|email:rfc,strict|unique:users,email,null,id,company_id,' . company()->id,
            'password' => $this->strongPasswordRules(),
            'slack_username' => 'nullable|unique:employee_details,slack_username,null,id,company_id,' . company()->id,
            'hourly_rate' => 'nullable|numeric',
            'joining_date' => 'required'
        ];
    }

}
