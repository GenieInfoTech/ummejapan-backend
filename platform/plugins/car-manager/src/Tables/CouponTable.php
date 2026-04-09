<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Enums\CouponTypeEnum;
use Botble\CarManager\Models\Coupon;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\Columns\DateTimeColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CouponTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(Coupon::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('car-manager.coupons.create'))
            ->addColumns([
                IdColumn::make(),
                FormattedColumn::make('code')
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();

                        return sprintf('<b>%s</b>', $item->code);
                    })
                    ->copyable(),
                FormattedColumn::make('value')
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        /**
                         * @var CouponTypeEnum $type
                         */
                        $type = $item->type;

                        return $type->formatValue($item->value);
                    }),
                DateTimeColumn::make('expires_at')
                    ->dateFormat('Y-m-d H:s'),
                FormattedColumn::make('limit')
                    ->getValueUsing(fn (FormattedColumn $column) => $column->getItem()->limit ?: '∞'),
                FormattedColumn::make('used')
                    ->getValueUsing(fn (FormattedColumn $column) => number_format($column->getItem()->used)),
            ])
            ->addActions([
                EditAction::make()->route('car-manager.coupons.edit'),
                DeleteAction::make()->route('car-manager.coupons.destroy'),
            ])->queryUsing(function (Builder $query): void {
                $query->select([
                    'id',
                    'code',
                    'value',
                    'type',
                    'expires_at',
                    'limit',
                    'used',
                ]);
            });
    }
}
