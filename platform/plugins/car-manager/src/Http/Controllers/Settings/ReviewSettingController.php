<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Forms\Settings\ReviewSettingForm;
use Botble\CarManager\Http\Requests\Settings\ReviewSettingRequest;

class ReviewSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::settings.review.title'));

        return ReviewSettingForm::create()->renderForm();
    }

    public function update(ReviewSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
