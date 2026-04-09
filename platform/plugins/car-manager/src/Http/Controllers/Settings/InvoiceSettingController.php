<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Forms\Settings\InvoiceSettingForm;
use Botble\CarManager\Http\Requests\Settings\InvoiceSettingRequest;

class InvoiceSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::settings.invoice.title'));

        return InvoiceSettingForm::create()->renderForm();
    }

    public function update(InvoiceSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
