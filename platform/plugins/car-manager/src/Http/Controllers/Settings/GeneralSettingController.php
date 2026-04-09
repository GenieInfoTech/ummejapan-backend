<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Forms\Settings\GeneralSettingForm;
use Botble\CarManager\Http\Requests\Settings\GeneralSettingRequest;
use Botble\CarManager\Models\CarCategory;
use Botble\Setting\Supports\SettingStore;

class GeneralSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::settings.general.title'));

        return GeneralSettingForm::create()->renderForm();
    }

    public function update(GeneralSettingRequest $request, BaseHttpResponse $response, SettingStore $settingStore)
    {
        $data = $request->validated();

        // Handle commission settings
        if ($request->input('enable_commission_fee_for_each_category')) {
            CarCategory::handleCommissionEachCategory($request->input('commission_by_category', []));
        }

        return $this->performUpdate($data);
    }
}
