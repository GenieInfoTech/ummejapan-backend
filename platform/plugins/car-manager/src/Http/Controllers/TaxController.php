<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\TaxForm;
use Botble\CarManager\Http\Requests\TaxRequest;
use Botble\CarManager\Models\Tax;
use Botble\CarManager\Tables\TaxTable;

class TaxController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'))
            ->add(trans('plugins/car-manager::car-manager.tax.name'), route('car-manager.taxes.index'));
    }

    public function index(TaxTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.tax.name'));

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.tax.create'));

        return TaxForm::create()->renderForm();
    }

    public function store(TaxRequest $request)
    {
        $form = TaxForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.taxes.index'))
            ->setNextUrl(route('car-manager.taxes.edit', $form->getModel()->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(Tax $tax)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $tax->name]));

        return TaxForm::createFromModel($tax)->renderForm();
    }

    public function update(Tax $tax, TaxRequest $request)
    {
        TaxForm::createFromModel($tax)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.taxes.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(Tax $tax): DeleteResourceAction
    {
        return DeleteResourceAction::make($tax);
    }
}
