<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\CustomerForm;
use Botble\CarManager\Http\Requests\UpdateCustomerRequest;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Tables\VendorTable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'))
            ->add(trans('plugins/car-manager::car-manager.vendor.name'), route('car-manager.vendors.index'));
    }

    public function index(VendorTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.vendor.name'));

        return $table->renderTable();
    }

    public function edit(Customer $vendor)
    {
        abort_unless($vendor->is_vendor, 404);

        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $vendor->name]));

        $vendor->password = null;

        return CustomerForm::createFromModel($vendor)
            ->setValidatorClass(UpdateCustomerRequest::class)
            ->renderForm();
    }

    public function update(Customer $vendor, UpdateCustomerRequest $request)
    {
        abort_unless($vendor->is_vendor, 404);

        CustomerForm::createFromModel($vendor)->saving(function (CustomerForm $form) use ($request): void {
            $model = $form->getModel();
            $model->update($request->validated());
        });

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.vendors.index'))
            ->withUpdatedSuccessMessage();
    }

    public function view(Customer $vendor)
    {
        abort_unless($vendor->is_vendor, 404);

        $this->pageTitle(trans('plugins/car-manager::car-manager.vendor.view', ['name' => $vendor->name]));

        Assets::addScriptsDirectly('vendor/core/plugins/car-manager/js/vendor-view.js');

        return view('plugins/car-manager::vendors.view', compact('vendor'));
    }

    public function destroy(Customer $vendor)
    {
        abort_unless($vendor->is_vendor, 404);

        return DeleteResourceAction::make($vendor);
    }

    public function verify(Customer $vendor, Request $request)
    {
        abort_unless($vendor->is_vendor, 404);

        if ($vendor->is_verified) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.vendor.already_verified'));
        }

        $vendor->is_verified = true;
        $vendor->verified_at = Carbon::now();
        $vendor->verified_by = Auth::id();
        $vendor->verification_note = $request->input('verification_note');
        $vendor->save();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::car-manager.vendor.verified_successfully'));
    }

    public function unverify(Customer $vendor, Request $request)
    {
        abort_unless($vendor->is_vendor, 404);

        if (! $vendor->is_verified) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.vendor.not_verified_yet'));
        }

        $vendor->is_verified = false;
        $vendor->verified_at = null;
        $vendor->verified_by = null;
        $vendor->verification_note = $request->input('verification_note');
        $vendor->save();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::car-manager.vendor.unverified_successfully'));
    }
}
