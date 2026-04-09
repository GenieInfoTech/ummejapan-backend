<?php

namespace Botble\CarManager\Http\Controllers\Cars;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\CarReviewForm;
use Botble\CarManager\Models\CarReview;
use Botble\CarManager\Tables\CarReviewTable;

class CarReviewController extends BaseController
{
    public function __construct()
    {
        $this->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'))
            ->add(trans('plugins/car-manager::car-manager.review.name'), route('car-manager.reviews.index'));
    }

    public function index(CarReviewTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.review.name'));

        Assets::addStylesDirectly('vendor/core/plugins/car-manager/css/review.css');

        return $table->renderTable();
    }

    public function edit(CarReview $review)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $review->getKey()]));

        Assets::addStylesDirectly('vendor/core/plugins/car-manager/css/review.css');

        return CarReviewForm::createFromModel($review)->renderForm();
    }

    public function update(CarReview $review)
    {
        CarReviewForm::createFromModel($review)->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.reviews.index'))
            ->setNextUrl(route('car-manager.reviews.edit', $review->getKey()))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(CarReview $review)
    {
        return DeleteResourceAction::make($review);
    }
}
