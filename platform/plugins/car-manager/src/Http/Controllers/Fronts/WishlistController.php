<?php

namespace Botble\CarManager\Http\Controllers\Fronts;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\Customer;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends BaseController
{
    public function index(Request $request)
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.saved_cars'));

        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        if ($customer) {
            $cars = $customer->favoriteCars()
                ->with(['make', 'type', 'transmission', 'fuel', 'city', 'state', 'country'])
                ->active()
                ->paginate(12);
        } else {
            // Guest: read wishlist from cookie
            $wishlistIds = $this->getGuestWishlistIds($request);

            $cars = Car::query()
                ->active()
                ->when(! empty($wishlistIds), fn ($q) => $q->whereIn('id', $wishlistIds))
                ->when(empty($wishlistIds), fn ($q) => $q->whereRaw('1 = 0'))
                ->with(['make', 'type', 'transmission', 'fuel', 'city', 'state', 'country'])
                ->paginate(12);
        }

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.saved_cars'));

        return Theme::scope('car-manager.wishlist', compact('cars'))->render();
    }

    public function toggle(Request $request): BaseHttpResponse
    {
        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        if (! $customer) {
            return $this->httpResponse()
                ->setError()
                ->setCode(401)
                ->setMessage(trans('plugins/car-manager::car-manager.src.please_login_wishlist'));
        }

        $carId = $request->input('car_id');
        $car = Car::query()->active()->find($carId);

        if (! $car) {
            return $this->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_found'));
        }

        $exists = $customer->favoriteCars()->where('car_id', $carId)->exists();

        if ($exists) {
            $customer->favoriteCars()->detach($carId);

            return $this->httpResponse()
                ->setMessage(trans('plugins/car-manager::car-manager.src.removed_from_wishlist'))
                ->setData([
                    'is_favorite' => false,
                    'count' => $customer->favoriteCars()->count(),
                ]);
        }

        $customer->favoriteCars()->attach($carId);

        return $this->httpResponse()
            ->setMessage(trans('plugins/car-manager::car-manager.src.added_to_wishlist'))
            ->setData([
                'is_favorite' => true,
                'count' => $customer->favoriteCars()->count(),
            ]);
    }

    protected function getGuestWishlistIds(Request $request): array
    {
        $cookie = $request->cookie('car_wishlist', '');

        return array_filter(explode(',', (string) $cookie));
    }
}
