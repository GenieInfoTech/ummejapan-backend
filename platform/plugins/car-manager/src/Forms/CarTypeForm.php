<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Forms\FieldOptions\CoreIconFieldOption;
use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\SortOrderFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\CoreIconField;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Http\Requests\CarTypeRequest;
use Botble\CarManager\Models\CarType;

class CarTypeForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarType::class)
            ->setValidatorClass(CarTypeRequest::class)
            ->add(
                'name',
                TextField::class,
                NameFieldOption::make()
                    ->required()
                    ->maxLength(120)
            )
            ->add('image', MediaImageField::class)
            ->add('icon', CoreIconField::class, CoreIconFieldOption::make())
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(BaseStatusEnum::labels()))
            ->add('order', NumberField::class, SortOrderFieldOption::make())
            ->setBreakFieldPoint('status');
    }
}
