<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Forms\Settings\CustomerSettingForm;
use Botble\CarManager\Http\Requests\Settings\CustomerSettingRequest;

class CustomerSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::settings.customer.title'));

        return CustomerSettingForm::create()->renderForm();
    }

    public function update(CustomerSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
