<?php

namespace Botble\CarManager\Http\Controllers\Vendor;

use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Enums\ModerationStatusEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\Vendor\CarForm;
use Botble\CarManager\Http\Requests\Vendor\CarRequest;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarTag;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Tables\Vendor\CarTable;
use Illuminate\Http\Request;

class CarController extends BaseController
{
    public function index(CarTable $carTable)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.car.name'));

        return $carTable->render('plugins/car-manager::themes.vendor-dashboard.table.base');
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.car.create'));

        return CarForm::create()
            ->renderForm();
    }

    public function store(CarRequest $request)
    {
        $carForm = CarForm::create()->setRequest($request);

        $carForm->saving(function (CarForm $form): void {
            $request = $form->getRequest();

            /**
             * @var Car $car
             */
            $car = $form->getModel();

            $car->fill(array_merge($this->processRequestData($request), [
                'author_id' => auth('customer')->id(),
                'author_type' => Customer::class,
            ]));

            if (! CarManagerHelper::isEnabledPostApproval()) {
                $car->moderation_status = ModerationStatusEnum::APPROVED;
            }

            $car->save();

            // Sync relationships
            $tags = $request->input('tags');
            $tags = $tags ? explode(',', $tags) : [];
            $tagIds = CarTag::query()->wherePublished()->whereIn('id', $tags)->pluck('id')->all();
            $car->tags()->sync($tagIds);

            $car->categories()->sync($request->input('categories', []));

            $colors = $request->input('colors');
            $colors = $colors ? explode(',', $colors) : [];
            $car->colors()->sync($colors);

            $car->amenities()->sync($request->input('amenities', []));

            $car->syncPriceRanges($request->validated('price_ranges', []));

            $form->fireModelEvents($car);

            EmailHandler::setModule(CAR_MANAGER_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'post_name' => $car->name,
                    'post_url' => route('car-manager.cars.edit', $car->getKey()),
                    'post_author' => $car->author->name,
                ])
                ->sendUsingTemplate('new-pending-car');
        });

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.vendor.cars.index'))
            ->setNextUrl(route('car-manager.vendor.cars.edit', $carForm->getModel()->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(Car $car)
    {
        abort_if($car->author_type != Customer::class || $car->author_id != auth('customer')->id(), 403);

        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $car->name]));

        return CarForm::createFromModel($car)
            ->renderForm();
    }

    public function update(Car $car, CarRequest $request)
    {
        abort_if($car->author_type != Customer::class || $car->author_id != auth('customer')->id(), 403);

        $carForm = CarForm::createFromModel($car)->setRequest($request);

        $carForm->saving(function (CarForm $form): void {
            $request = $form->getRequest();

            /**
             * @var Car $car
             */
            $car = $form->getModel();

            $car->fill($this->processRequestData($request));

            $car->save();

            // Sync relationships
            $tags = $request->input('tags');
            $tags = $tags ? explode(',', $tags) : [];
            $tagIds = CarTag::query()->wherePublished()->whereIn('id', $tags)->pluck('id')->all();
            $car->tags()->sync($tagIds);

            $car->categories()->sync($request->input('categories', []));

            $colors = $request->input('colors');
            $colors = $colors ? explode(',', $colors) : [];
            $car->colors()->sync($colors);

            $car->amenities()->sync($request->input('amenities', []));

            $car->syncPriceRanges($request->validated('price_ranges', []));

            $form->fireModelEvents($car);
        });

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.vendor.cars.index'))
            ->setNextUrl(route('car-manager.vendor.cars.edit', $car->id))
            ->withUpdatedSuccessMessage();
    }

    protected function processRequestData(Request $request): array
    {
        $shortcodeCompiler = shortcode()->getCompiler();

        $request->merge([
            'content' => $shortcodeCompiler->strip(
                $request->input('content'),
                $shortcodeCompiler->whitelistShortcodes()
            ),
        ]);

        $except = [
            'is_featured',
            'author_id',
            'author_type',
            'moderation_status',
        ];

        foreach ($except as $item) {
            $request->request->remove($item);
        }

        return $request->input();
    }

    public function destroy(Car $car): DeleteResourceAction
    {
        abort_if($car->author_type != Customer::class || $car->author_id != auth('customer')->id(), 403);

        return DeleteResourceAction::make($car);
    }
}
