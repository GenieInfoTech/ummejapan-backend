<?php

namespace Botble\CarManager\Http\Controllers\Fronts;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Facades\BookingHelper;
use Botble\CarManager\Services\CouponService;
use Closure;
use Illuminate\Http\Request;

class CouponController extends BaseController
{
    public function __construct(protected BaseHttpResponse $response)
    {
        $this->middleware(function (Request $request, Closure $next) {
            abort_unless($request->ajax(), 404);

            return $next($request);
        });
    }

    public function apply(Request $request, CouponService $couponService): BaseHttpResponse
    {
        $request->validate([
            'coupon_code' => ['required', 'string'],
        ]);

        $couponCode = $request->input('coupon_code');

        $coupon = $couponService->getCouponByCode($couponCode);

        if ($coupon === null) {
            return $this->response
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.coupon_invalid'));
        }

        BookingHelper::saveCheckoutData([
            'coupon_code' => $couponCode,
        ]);

        return $this->response
            ->setMessage(trans('plugins/car-manager::car-manager.src.coupon_applied', ['code' => $couponCode]));
    }

    public function remove(): BaseHttpResponse
    {
        $couponCode = BookingHelper::getCheckoutData('coupon_code');

        if (! $couponCode) {
            return $this->response
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.coupon_not_used'));
        }

        BookingHelper::saveCheckoutData([
            'coupon_code' => null,
            'coupon_amount' => 0,
        ]);

        return $this->response
            ->setMessage(trans('plugins/car-manager::car-manager.src.coupon_removed', ['code' => $couponCode]));
    }

    public function refresh(): BaseHttpResponse
    {
        return $this->response
            ->setData(view('plugins/car-manager::coupons.partials.form')->render());
    }
}
