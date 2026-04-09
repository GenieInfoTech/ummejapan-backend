<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Forms\Settings\TaxSettingForm;
use Botble\CarManager\Http\Requests\Settings\TaxSettingRequest;
use Botble\CarManager\Tables\TaxTable;
use Illuminate\Http\Request;

class TaxSettingController extends SettingController
{
    public function edit(Request $request, TaxTable $taxTable)
    {
        if ($request->expectsJson()) {
            return $taxTable->renderTable();
        }

        $this->pageTitle(trans('plugins/car-manager::settings.tax.name'));

        $form = TaxSettingForm::create();

        return view('plugins/car-manager::settings.tax', compact('taxTable', 'form'));
    }

    public function update(TaxSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
