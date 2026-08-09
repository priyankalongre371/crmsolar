<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\CoreRequest;

class UpdateTicketDetailRequest extends CoreRequest
{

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
        $rules = [
            'subject' => 'required',
        ];

        // Only validate description if it's present
        if ($this->has('description')) {
            $rules['description'] = 'required';
        }

        $rules['service_category'] = 'nullable|in:complaint,maintenance,warranty,inspection,other';
        $rules['service_scheduled_date'] = 'nullable|date_format:"' . company()->date_format . '"';
        $rules['service_scheduled_time'] = 'nullable|date_format:' . company()->time_format;
        $rules['service_completed_date'] = 'nullable|date_format:"' . company()->date_format . '"';
        $rules['service_completed_time'] = 'nullable|date_format:' . company()->time_format;
        $rules['warranty_status'] = 'nullable|in:not_checked,in_warranty,out_of_warranty,not_applicable';
        $rules['spare_parts_note'] = 'nullable|string|max:2000';
        $rules['spare_parts'] = 'nullable|array';
        $rules['spare_parts.*.id'] = 'nullable|integer|exists:ticket_spare_parts,id';
        $rules['spare_parts.*.part_name'] = 'nullable|string|max:191';
        $rules['spare_parts.*.required_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.used_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.returned_qty'] = 'nullable|numeric|min:0|max:99999999.99';
        $rules['spare_parts.*.unit_cost'] = 'nullable|numeric|min:0|max:9999999999.99';
        $rules['spare_parts.*.status'] = 'nullable|in:required,issued,used,returned';
        $rules['spare_parts.*.notes'] = 'nullable|string|max:1000';
        $rules['service_resolution'] = 'nullable|string|max:4000';
        $rules['customer_feedback'] = 'nullable|string|max:4000';

        return $rules;
    }

}
