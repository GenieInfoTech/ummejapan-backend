<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\ServiceForm;
use Botble\CarManager\Http\Requests\ServiceRequest;
use Botble\CarManager\Models\Service;
use Botble\CarManager\Tables\ServiceTable;

class ServiceController extends BaseController
{
    public function __construct()
    {
        $this->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'))
            ->add(trans('plugins/car-manager::car-manager.service.name'), route('car-manager.services.index'));
    }

    public function index(ServiceTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.service.name'));

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.service.create'));

        return ServiceForm::create()->renderForm();
    }

    public function store(ServiceRequest $request)
    {
        $form = ServiceForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.services.index'))
            ->setNextUrl(route('car-manager.services.edit', $form->getModel()->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(Service $service)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $service->name]));

        return ServiceForm::createFromModel($service)->renderForm();
    }

    public function update(Service $service, ServiceRequest $request)
    {
        ServiceForm::createFromModel($service)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.services.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(Service $service)
    {
        return DeleteResourceAction::make($service);
    }
}
