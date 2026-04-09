<?php

namespace Botble\CarManager\Http\Controllers\Vendor;

use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Enums\WithdrawalFeeTypeEnum;
use Botble\CarManager\Enums\WithdrawalStatusEnum;
use Botble\CarManager\Events\WithdrawalRequested;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\VendorWithdrawalForm;
use Botble\CarManager\Http\Requests\Fronts\VendorEditWithdrawalRequest;
use Botble\CarManager\Http\Requests\Fronts\VendorWithdrawalRequest;
use Botble\CarManager\Models\Withdrawal;
use Botble\CarManager\Tables\Vendor\WithdrawalTable;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;

class WithdrawalController extends BaseController
{
    public function index(WithdrawalTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::car-manager.src.withdrawals'));

        return $table->renderTable();
    }

    public function create()
    {
        $user = auth('customer')->user();
        $fee = $this->calculateWithdrawalFee($user->balance);
        $minimumWithdrawal = CarManagerHelper::getMinimumWithdrawalAmount();

        // Calculate maximum withdrawal amount
        $feeType = CarManagerHelper::getSetting('withdrawal_fee_type', WithdrawalFeeTypeEnum::FIXED);
        $feeValue = CarManagerHelper::getSetting('fee_withdrawal', 0);

        if ($feeType === WithdrawalFeeTypeEnum::PERCENTAGE) {
            $maximum = $feeValue > 0 ? floor($user->balance / (1 + $feeValue / 100)) : $user->balance;
        } else {
            $maximum = $user->balance - $feeValue;
        }
        $maximum = max(0, $maximum);

        if ($maximum < $minimumWithdrawal || ! $user->bank_info) {
            return $this
                ->httpResponse()
                ->setError()
                ->setNextUrl(route('car-manager.vendor.withdrawals.index'))
                ->setMessage(trans('plugins/car-manager::car-manager.src.insufficient_balance'));
        }

        $this->pageTitle(trans('plugins/car-manager::car-manager.src.withdrawal_request'));

        return VendorWithdrawalForm::create()->renderForm();
    }

    public function store(VendorWithdrawalRequest $request)
    {
        $amount = $request->input('amount');
        $fee = $this->calculateWithdrawalFee($amount);
        $total = $amount + $fee;

        /**
         * @var Customer $vendor
         */
        $vendor = auth('customer')->user();

        // Double check if the total amount (including fee) exceeds the balance
        if ($total > $vendor->balance) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.withdrawal_exceeds_balance'));
        }

        try {
            DB::beginTransaction();

            /**
             * @var Withdrawal $withdrawal
             */
            $withdrawal = Withdrawal::query()->create([
                'fee' => $fee,
                'amount' => $amount,
                'customer_id' => $vendor->getKey(),
                'currency' => get_application_currency()->title,
                'bank_info' => $vendor->bank_info,
                'description' => $request->input('description'),
                'current_balance' => $vendor->balance,
                'payment_channel' => $vendor->payout_payment_method,
            ]);

            $vendor->balance -= $total;
            $vendor->save();

            event(new WithdrawalRequested($vendor, $withdrawal));

            DB::commit();
        } catch (Throwable|Exception $th) {
            DB::rollBack();

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($th->getMessage());
        }

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.vendor.withdrawals.index'))
            ->setNextUrl(route('car-manager.vendor.withdrawals.show', $withdrawal->getKey()))
            ->withCreatedSuccessMessage();
    }

    public function edit(int|string $id)
    {
        $withdrawal = Withdrawal::query()
            ->where('id', $id)
            ->where('customer_id', auth('customer')->id())
            ->where('status', WithdrawalStatusEnum::PENDING)
            ->firstOrFail();

        $this->pageTitle(trans('plugins/car-manager::car-manager.src.update_withdrawal_request', ['id' => $id]));

        return VendorWithdrawalForm::createFromModel($withdrawal)
            ->renderForm();
    }

    public function update(int|string $id, VendorEditWithdrawalRequest $request)
    {
        $withdrawal = Withdrawal::query()
            ->where('id', $id)
            ->where('customer_id', auth('customer')->id())
            ->where('status', WithdrawalStatusEnum::PENDING)
            ->firstOrFail();

        $withdrawal->description = $request->input('description');
        $withdrawal->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.vendor.withdrawals.index'))
            ->withUpdatedSuccessMessage();
    }

    public function show(int|string $id)
    {
        $withdrawal = Withdrawal::query()
            ->where('id', $id)
            ->where('customer_id', auth('customer')->id())
            ->firstOrFail();

        $this->pageTitle(trans('plugins/car-manager::car-manager.src.view_withdrawal_request', ['id' => $id]));

        return VendorWithdrawalForm::createFromModel($withdrawal)
            ->setUrl(route('car-manager.vendor.withdrawals.edit', $withdrawal->getKey()))
            ->renderForm();
    }

    protected function calculateWithdrawalFee(float $amount): float
    {
        $feeType = CarManagerHelper::getSetting('withdrawal_fee_type', WithdrawalFeeTypeEnum::FIXED);
        $feeValue = CarManagerHelper::getSetting('fee_withdrawal', 0);

        if ($feeType === WithdrawalFeeTypeEnum::PERCENTAGE) {
            return $amount * $feeValue / 100;
        }

        return $feeValue;
    }
}
