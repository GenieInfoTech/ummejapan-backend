<?php

namespace Botble\CarManager\Http\Requests\Fronts;

use Botble\CarManager\Enums\WithdrawalFeeTypeEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\Support\Http\Requests\Request;

class VendorWithdrawalRequest extends Request
{
    public function rules(): array
    {
        $balance = auth('customer')->user()->balance;
        $fee = CarManagerHelper::getSetting('fee_withdrawal', 0);
        $feeType = CarManagerHelper::getSetting('withdrawal_fee_type', WithdrawalFeeTypeEnum::FIXED);
        $minimumWithdrawal = CarManagerHelper::getMinimumWithdrawalAmount();

        $rules = [
            'amount' => [
                'required',
                'numeric',
                'min:' . $minimumWithdrawal,
            ],
            'description' => [
                'nullable',
                'max:400',
            ],
        ];

        if ($feeType === WithdrawalFeeTypeEnum::PERCENTAGE) {
            $rules['amount'][] = 'max:' . ($fee > 0 ? floor($balance / (1 + $fee / 100)) : $balance);
        } else {
            $rules['amount'][] = 'max:' . ($balance - $fee);
        }

        return $rules;
    }

    public function messages(): array
    {
        $minimumWithdrawal = CarManagerHelper::getMinimumWithdrawalAmount();

        return [
            'amount.min' => trans('plugins/car-manager::withdrawal.forms.amount_min', [
                'min' => format_price($minimumWithdrawal),
            ]),
        ];
    }
}
