<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Models\CarFuel;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CarFuelTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarFuel::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('car-manager.car-fuels.create'))
            ->addActions([
                EditAction::make()->route('car-manager.car-fuels.edit'),
                DeleteAction::make()->route('car-manager.car-fuels.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()->route('car-manager.car-fuels.edit'),
                Column::make('order')
                    ->title(trans('core/base::tables.order'))
                    ->width(100)
                    ->alignCenter(),
                StatusColumn::make(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.car-fuels.destroy'),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->select([
                    'id',
                    'name',
                    'order',
                    'status',
                    'created_at',
                ]);
            });
    }
}
