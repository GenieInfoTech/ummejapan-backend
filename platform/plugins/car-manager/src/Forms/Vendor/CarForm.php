<?php

namespace Botble\CarManager\Forms\Vendor;

use Botble\Base\Forms\FieldOptions\ContentFieldOption;
use Botble\Base\Forms\FormFieldOptions;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\CarForm as BaseCarForm;
use Botble\CarManager\Forms\Fields\CustomEditorField;
use Botble\CarManager\Forms\Fields\MultipleUploadField;
use Botble\CarManager\Http\Requests\CarRequest;

class CarForm extends BaseCarForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->template('plugins/car-manager::themes.vendor-dashboard.cars.form')
            ->hasFiles()
            ->setValidatorClass(CarRequest::class)
            ->remove('is_featured')
            ->remove('moderation_status')
            ->remove('content')
            ->remove('images[]')
            ->remove('author_id')
            ->addAfter(
                'description',
                'content',
                CustomEditorField::class,
                ContentFieldOption::make()
                    ->required()
                    ->colspan(2)
            )
            ->addAfter(
                'content',
                'images',
                MultipleUploadField::class,
                FormFieldOptions::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.vendor_images', [
                        'max' => CarManagerHelper::maxPostImagesUploadByVendor(),
                    ]))
                    ->colspan(2)
            );
    }
}
