<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Enums\CustomerStatusEnum;
use Botble\CarManager\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VendorBlockedController extends BaseController
{
    public function store(int|string $id, Request $request)
    {
        $customer = Customer::query()
            ->where('status', CustomerStatusEnum::ACTIVATED)
            ->where('is_vendor', true)
            ->findOrFail($id);

        $request->validate([
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $customer->block_reason = $request->input('reason');
        $customer->status = CustomerStatusEnum::LOCKED;
        $customer->save();

        $customer->cars()
            ->where('status', CarStatusEnum::AVAILABLE)
            ->update(['status' => CarStatusEnum::BLOCKED]);

        EmailHandler::setModule(CAR_MANAGER_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'block_reason' => $customer->block_reason,
                'block_date' => Carbon::now()->translatedFormat('M d, Y'),
                'vendor_name' => $customer->name,
                'vendor_email' => $customer->email,
            ])
            ->sendUsingTemplate('vendor-account-blocked', $customer->email);

        return $this
            ->httpResponse()
            ->setNextUrl(route('car-manager.vendors.view', $customer->getKey()))
            ->setMessage(trans('plugins/car-manager::vendor.control.blocked_success'));
    }

    public function destroy(int|string $id)
    {
        $customer = Customer::query()
            ->where('status', CustomerStatusEnum::LOCKED)
            ->where('is_vendor', true)
            ->findOrFail($id);

        $customer->block_reason = null;
        $customer->status = CustomerStatusEnum::ACTIVATED;
        $customer->save();

        $customer->cars()
            ->where('status', CarStatusEnum::BLOCKED)
            ->update(['status' => CarStatusEnum::AVAILABLE]);

        EmailHandler::setModule(CAR_MANAGER_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'vendor_name' => $customer->name,
                'vendor_email' => $customer->email,
                'unblock_date' => Carbon::now()->translatedFormat('M d, Y'),
            ])
            ->sendUsingTemplate('vendor-account-unblocked', $customer->email);

        return $this
            ->httpResponse()
            ->setNextUrl(route('car-manager.vendors.view', $customer->getKey()))
            ->setMessage(trans('plugins/car-manager::vendor.control.unblocked_success'));
    }
}
