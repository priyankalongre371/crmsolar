<?php

namespace App\Http\Requests\User;

use App\Http\Requests\CoreRequest;
use App\Traits\StrongPasswordRules;

class UpdateProfile extends CoreRequest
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
        $setting = companyOrGlobalSetting();
        $rules = [
            'name' => 'required|max:50',
            'password' => $this->strongPasswordRules(false),
            'image' => 'image|max:2048',
            'mobile' => 'nullable|numeric',
            'date_of_birth' => 'nullable|date_format:"' . $setting->date_format . '"|before_or_equal:'.now($setting->timezone)->format($setting->date_format),
            'twitter_id' => 'nullable|unique:user_auths,twitter_id,' . $this->route('profile'),
        ];

        if (user()->email != $this->email) {
            $rules['email'] = [
                'required',
                'email:rfc,strict',
                'unique:user_auths,email,' . user()->user_auth_id . ',id',
            ];
        }

        return $rules;
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'image.image' => 'Profile picture should be an image',
        ];
    }

}
