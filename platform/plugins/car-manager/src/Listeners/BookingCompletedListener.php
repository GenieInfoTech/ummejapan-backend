<?php

namespace Botble\CarManager\Listeners;

use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\CarManager\Enums\RevenueTypeEnum;
use Botble\CarManager\Events\BookingStatusChanged;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Models\Revenue;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingCompletedListener
{
    public function handle(BookingStatusChanged $event): void
    {
        if ($event->booking->status != BookingStatusEnum::COMPLETED) {
            return;
        }

        $booking = $event->booking;
        $booking->loadMissing(['car', 'car.car']);

        if (! $booking->vendor_id) {
            return;
        }

        $vendor = Customer::query()->find($booking->vendor_id);

        if (! $vendor) {
            return;
        }

        try {
            $car = $booking->car->car;

            $bookingAmountWithoutTax = $booking->amount - $booking->tax_amount;

            if (! CarManagerHelper::isCommissionCategoryFeeBasedEnabled()) {
                $commissionFee = CarManagerHelper::calculateCommissionFee($bookingAmountWithoutTax);
            } else {
                $commissionFee = CarManagerHelper::calculateCarCommissionFee($bookingAmountWithoutTax, $car->id);
            }

            $vendorEarnings = $bookingAmountWithoutTax - $commissionFee;

            DB::beginTransaction();

            Revenue::query()->create([
                'customer_id' => $vendor->id,
                'booking_id' => $booking->id,
                'sub_amount' => $bookingAmountWithoutTax,
                'fee' => $commissionFee,
                'amount' => $vendorEarnings,
                'current_balance' => $vendor->balance + $vendorEarnings,
                'currency' => get_application_currency()->title,
                'description' => trans('plugins/car-manager::revenue.forms.description_for_completed_booking', [
                    'booking' => $booking->booking_number,
                    'car' => $car->name,
                ]),
                'type' => RevenueTypeEnum::BOOKING_COMPLETED,
            ]);

            $vendor->balance += $vendorEarnings;
            $vendor->save();

            DB::commit();
        } catch (Exception $exception) {
            DB::rollBack();
            Log::error('BookingCompletedListener: ' . $exception->getMessage());
        }
    }
}
