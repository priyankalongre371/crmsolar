<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class LeadImport implements ToArray
{

    protected array $processedData = [];

    public static function fields(): array
    {
        return array(
            array('id' => 'name', 'name' => __('modules.lead.clientName'), 'required' => 'Yes'),
            array('id' => 'email', 'name' => __('modules.lead.clientEmail'), 'required' => 'Yes'),
            array('id' => 'note', 'name' => __('app.note'), 'required' => 'No'),
            array('id' => 'company_name', 'name' => __('modules.lead.companyName'), 'required' => 'No'),
            array('id' => 'company_website', 'name' => __('modules.lead.website'), 'required' => 'No'),
            array('id' => 'mobile', 'name' => __('modules.lead.mobile'), 'required' => 'No'),
            array('id' => 'company_phone', 'name' => __('modules.client.officePhoneNumber'), 'required' => 'No'),
            array('id' => 'country', 'name' => __('app.country'), 'required' => 'No'),
            array('id' => 'state', 'name' => __('modules.stripeCustomerAddress.state'), 'required' => 'No'),
            array('id' => 'city', 'name' => __('modules.stripeCustomerAddress.city'), 'required' => 'No'),
            array('id' => 'postal_code', 'name' => __('modules.stripeCustomerAddress.postalCode'), 'required' => 'No'),
            array('id' => 'address', 'name' => __('app.address'), 'required' => 'No'),
            array('id' => 'source', 'name' => __('modules.lead.leadSource'), 'required' => 'No'),
            array('id' => 'status', 'name' => __('app.status'), 'required' => 'No'),
            array('id' => 'owner_email', 'name' => __('app.owner') . ' (' . __('app.email') . ')', 'required' => 'No'),
            array('id' => 'monthly_bill_amount', 'name' => __('app.monthlyBillAmount'), 'required' => 'No'),
            array('id' => 'sanctioned_load_kw', 'name' => __('app.sanctionedLoadKw'), 'required' => 'No'),
            array('id' => 'required_capacity_kw', 'name' => __('app.requiredCapacityKw'), 'required' => 'No'),
            array('id' => 'property_type', 'name' => __('app.propertyType') . ' (residential/commercial/industrial/institutional/other)', 'required' => 'No'),
            array('id' => 'roof_type', 'name' => __('app.roofType') . ' (rcc/tin_shed/asbestos/tile_concrete/ground_mounted/other)', 'required' => 'No'),
            array('id' => 'site_survey_status', 'name' => __('app.siteSurveyStatus') . ' (pending/scheduled/completed/not_required)', 'required' => 'No'),
            array('id' => 'electricity_account_no', 'name' => __('app.electricityAccountNo'), 'required' => 'No'),
            array('id' => 'discom', 'name' => __('app.discom'), 'required' => 'No'),
            array('id' => 'solar_requirement_notes', 'name' => __('app.solarNotes'), 'required' => 'No'),
            array('id' => 'created_at', 'name' => __('app.createdOn'), 'required' => 'No'),
        );
    }

    public function array(array $array): array
    {
        $this->processedData = $array;
        return $array;
    }

    public function getProcessedData(): array
    {
        return $this->processedData;
    }

}
