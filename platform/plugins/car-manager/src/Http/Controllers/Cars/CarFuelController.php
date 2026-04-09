<?php

namespace Botble\CarManager\Http\Controllers\Cars;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\CarFuelForm;
use Botble\CarManager\Http\Requests\CarFuelRequest;
use Botble\CarManager\Models\CarFuel;
use Botble\CarManager\Tables\CarFuelTable;

class CarFuelController extends BaseController
{
    public function __construct()
    {
        $this->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.attribute.name'))
            ->add(trans('plugins/car-manager::car-manager.attribute.fuel_type.name'), route('car-manager.car-fuels.index'));
    }

    public function index(CarFuelTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.attribute.fuel_type.name'));

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.attribute.fuel_type.create'));

        return CarFuelForm::create()->renderForm();
    }

    public function store(CarFuelRequest $request)
    {
        $form = CarFuelForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.car-fuels.index'))
            ->setNextUrl(route('car-manager.car-fuels.edit', $form->getModel()->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(CarFuel $carFuel)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $carFuel->name]));

        return CarFuelForm::createFromModel($carFuel)->renderForm();
    }

    public function update(CarFuel $carFuel, CarFuelRequest $request)
    {
        CarFuelForm::createFromModel($carFuel)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.car-fuels.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(CarFuel $carFuel)
    {
        return DeleteResourceAction::make($carFuel);
    }
}
