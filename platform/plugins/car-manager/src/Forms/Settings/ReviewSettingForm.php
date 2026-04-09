<?php

namespace Botble\CarManager\Forms\Settings;

use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\Settings\ReviewSettingRequest;
use Botble\Setting\Forms\SettingForm;

class ReviewSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->setSectionTitle(trans('plugins/car-manager::settings.review.title'))
            ->setSectionDescription(trans('plugins/car-manager::settings.review.description'))
            ->setFormOptions([
                'class' => 'main-setting-form',
            ])
            ->setValidatorClass(ReviewSettingRequest::class)
            ->add(
                'enabled_review',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(CarManagerHelper::isEnabledCarReviews())
                    ->label(trans('plugins/car-manager::settings.review.forms.enabled_review'))
            );
    }
}
