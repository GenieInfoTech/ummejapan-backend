<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Enums\WithdrawalStatusEnum;
use Botble\CarManager\Models\Withdrawal;
use Botble\CarManager\Services\GeneratePayoutInvoiceService;
use Illuminate\Http\Request;

class WithdrawalInvoiceController extends BaseController
{
    public function __invoke(
        Withdrawal $withdrawal,
        Request $request,
        GeneratePayoutInvoiceService $generateWithdrawalInvoiceService
    ) {
        abort_if($withdrawal->status != WithdrawalStatusEnum::COMPLETED, 404);

        $generateWithdrawalInvoiceService->withdrawal($withdrawal->loadMissing('customer'));

        if ($request->input('type') === 'print') {
            return $generateWithdrawalInvoiceService->stream();
        }

        return $generateWithdrawalInvoiceService->download();
    }
}
