<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Forms\Settings\CarFilterSettingForm;
use Botble\CarManager\Http\Requests\Settings\CarFilterSettingRequest;

class CarFilterSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::settings.car_filter.title'));

        return CarFilterSettingForm::create()->renderForm();
    }

    public function update(CarFilterSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
