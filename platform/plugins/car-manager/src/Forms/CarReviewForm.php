<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Http\Requests\CarReviewRequest;
use Botble\CarManager\Models\CarReview;

class CarReviewForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarReview::class)
            ->setValidatorClass(CarReviewRequest::class)
            ->withCustomFields()
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(BaseStatusEnum::labels()))
            ->setBreakFieldPoint('status')
            ->addMetaBoxes([
                'information' => [
                    'title' => trans('plugins/car-manager::car-manager.review.name'),
                    'content' => view('plugins/car-manager::reviews.index', ['review' => $this->getModel()])->render(),
                    'attributes' => [
                        'style' => 'margin-top: 0',
                    ],
                ],
            ]);
    }
}
