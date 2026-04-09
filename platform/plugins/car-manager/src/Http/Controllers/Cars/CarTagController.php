<?php

namespace Botble\CarManager\Http\Controllers\Cars;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\CarTagForm;
use Botble\CarManager\Http\Requests\CarTagRequest;
use Botble\CarManager\Models\CarTag;
use Botble\CarManager\Tables\CarTagTable;

class CarTagController extends BaseController
{
    public function __construct()
    {
        $this->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.attribute.name'))
            ->add(trans('plugins/car-manager::car-manager.attribute.tag.name'), route('car-manager.car-tags.index'));
    }

    public function index(CarTagTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.attribute.tag.name'));

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.attribute.tag.create'));

        return CarTagForm::create()->renderForm();
    }

    public function store(CarTagRequest $request)
    {
        $form = CarTagForm::create();
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.car-tags.index'))
            ->setNextUrl(route('car-manager.car-tags.edit', $form->getModel()->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(CarTag $carTag)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $carTag->name]));

        return CarTagForm::createFromModel($carTag)->renderForm();
    }

    public function update(CarTag $carTag, CarTagRequest $request)
    {
        CarTagForm::createFromModel($carTag)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.car-tags.index'))
            ->setNextUrl(route('car-manager.car-tags.edit', $carTag->getKey()))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(CarTag $carTag)
    {
        return DeleteResourceAction::make($carTag);
    }
}
