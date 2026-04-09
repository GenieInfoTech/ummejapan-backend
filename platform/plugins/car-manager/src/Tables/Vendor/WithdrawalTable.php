<?php

namespace Botble\CarManager\Tables\Vendor;

use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Models\Withdrawal;
use Botble\CarManager\Tables\Formatters\PriceFormatter;
use Botble\CarManager\Tables\Traits\ForVendor;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\StatusColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;

class WithdrawalTable extends TableAbstract
{
    use ForVendor;

    public function setup(): void
    {
        $this->model(Withdrawal::class);
    }

    public function buttons(): array
    {
        $customer = auth('customer')->user();
        $minimumWithdrawalAmount = CarManagerHelper::getMinimumWithdrawalAmount();

        if ($customer->balance >= $minimumWithdrawalAmount && $customer->bank_info) {
            return $this->addCreateButton(route('car-manager.vendor.withdrawals.create'));
        }

        return [];
    }

    public function ajax(): JsonResponse
    {
        $data = $this->table
            ->eloquent($this->query())
            ->formatColumn('fee', PriceFormatter::class)
            ->formatColumn('amount', PriceFormatter::class)
            ->addColumn('operations', function (Withdrawal $item) {
                return view('plugins/car-manager::withdrawals.tables.actions', compact('item'))->render();
            });

        return $this->toJson($data);
    }

    public function query(): Relation|Builder|QueryBuilder
    {
        $query = $this->getModel()->query()
            ->select([
                'id',
                'fee',
                'amount',
                'status',
                'currency',
                'created_at',
            ])
            ->where('customer_id', auth('customer')->id());

        return $this->applyScopes($query);
    }

    public function columns(): array
    {
        return [
            IdColumn::make(),
            Column::formatted('amount')->title(trans('plugins/car-manager::withdrawal.amount')),
            Column::formatted('fee')->title(trans('plugins/car-manager::withdrawal.fee')),
            CreatedAtColumn::make(),
            StatusColumn::make(),
            Column::make('operations')
                ->title(trans('core/base::tables.operations'))
                ->width(50)
                ->alignStart(),
        ];
    }
}
