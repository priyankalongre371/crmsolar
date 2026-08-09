<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\CoreRequest;
use App\Traits\CustomFieldsRequestTrait;

class StoreTicket extends CoreRequest
{
    use CustomFieldsRequestTrait;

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
        $rules['subject'] = 'required';
        $rules['description'] = [
            'required',
            function ($attribute, $value, $fail) {
                $comment = trim_editor($value);;

                if ($comment == '') {
                    $fail(__('validation.required'));
                }
            }
        ];
        $rules['priority'] = 'required';
        $rules['user_id'] = 'required_if:requester_type,employee';
        $rules['client_id'] = 'required_if:requester_type,client';
        $rules['group_id'] = 'required';
        $rules['project_id'] = 'nullable|exists:projects,id';
        $rules['service_category'] = 'nullable|in:complaint,maintenance,warranty,inspection,other';
        $rules['service_scheduled_date'] = 'nullable|date_format:"' . company()->date_format . '"';
        $rules['service_scheduled_time'] = 'nullable|date_format:' . company()->time_format;
        $rules['warranty_status'] = 'nullable|in:not_checked,in_warranty,out_of_warranty,not_applicable';
        $rules['spare_parts_note'] = 'nullable|string|max:2000';
        $rules['spare_parts'] = 'nullable|array';
        $rules['spare_parts.*.part_name'] = 'nullable|string|max:191';
        $rules['spare_parts.*.required_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.used_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.returned_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.unit_cost'] = 'nullable|numeric|min:0|max:9999999999.99';
        $rules['spare_parts.*.status'] = 'nullable|in:required,issued,used,returned';
        $rules['spare_parts.*.notes'] = 'nullable|string|max:1000';

        $rules = $this->customFieldRules($rules);

        return $rules;
    }

    public function attributes()
    {
        $attributes = [];

        $attributes = $this->customFieldsAttributes($attributes);

        return $attributes;
    }

    public function messages()
    {
        return [
            'user_id.required_if' => __('modules.tickets.requesterName') . ' ' . __('app.required'),
            'client_id.required_if' => __('modules.tickets.requesterName') . ' ' . __('app.required'),
        ];
    }

}
