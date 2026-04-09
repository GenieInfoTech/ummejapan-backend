<?php

namespace Botble\CarManager\Http\Controllers\Vendor;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Models\CarReview;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Tables\Vendor\ReviewTable;

class ReviewController extends BaseController
{
    public function index(ReviewTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.src.reviews'));

        Assets::addStylesDirectly('vendor/core/plugins/car-manager/css/review.css');

        $vendorId = auth('customer')->id();

        $table
            ->setVendorId($vendorId)
            ->setView('core/table::table');

        return $table->render(CarManagerHelper::viewPath('vendor-dashboard.table.base'));
    }

    public function destroy(CarReview $review)
    {
        $vendorId = auth('customer')->id();
        $car = $review->car;

        if (! $car || $car->author_type !== Customer::class || $car->author_id !== $vendorId) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.review_no_permission'));
        }

        $review->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('core/base::notices.delete_success_message'));
    }
}
