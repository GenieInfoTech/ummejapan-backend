<?php

namespace Botble\CarManager\Http\Controllers\Fronts;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Models\Car;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Illuminate\Http\Request;

class CompareController extends BaseController
{
    public function index(Request $request)
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.compare_vehicles'));

        $carIds = collect(json_decode($request->cookie('car_compare_ids', '[]'), true))
            ->filter()
            ->take(4);

        $cars = Car::query()
            ->where('status', CarStatusEnum::AVAILABLE)
            ->whereIn('id', $carIds)
            ->with(['make', 'type', 'transmission', 'fuel', 'city', 'state', 'country', 'colors'])
            ->get();

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.compare_vehicles'));

        return Theme::scope('car-manager.compare', compact('cars'))->render();
    }

    public function toggle(Request $request): BaseHttpResponse
    {
        $carId = $request->input('car_id');
        $car = Car::query()->where('status', CarStatusEnum::AVAILABLE)->find($carId);

        if (! $car) {
            return $this->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_found'));
        }

        $compareIds = collect(json_decode($request->cookie('car_compare_ids', '[]'), true))->filter();

        if ($compareIds->contains($carId)) {
            $compareIds = $compareIds->reject(fn ($id) => $id == $carId)->values();
            $message = trans('plugins/car-manager::car-manager.src.removed_from_compare');
            $isCompared = false;
        } else {
            if ($compareIds->count() >= 4) {
                return $this->httpResponse()
                    ->setError()
                    ->setMessage(trans('plugins/car-manager::car-manager.src.compare_max_vehicles'));
            }

            $compareIds->push($carId);
            $message = trans('plugins/car-manager::car-manager.src.added_to_compare');
            $isCompared = true;
        }

        cookie()->queue('car_compare_ids', $compareIds->values()->toJson(), 60 * 24 * 30);

        return $this->httpResponse()
            ->setMessage($message)
            ->setData([
                'is_compared' => $isCompared,
                'count' => $compareIds->count(),
            ]);
    }
}
