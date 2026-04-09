<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Models\CarMake;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\NameBulkChange;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\ImageColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CarMakeTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarMake::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('car-manager.car-makes.create'))
            ->addActions([
                EditAction::make()->route('car-manager.car-makes.edit'),
                DeleteAction::make()->route('car-manager.car-makes.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('name')->route('car-manager.car-makes.edit'),
                ImageColumn::make('logo')->title(trans('plugins/car-manager::car-manager.make.forms.logo')),
                Column::make('order')
                    ->title(trans('core/base::tables.order'))
                    ->width(100)
                    ->alignCenter(),
                StatusColumn::make('status'),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.car-makes.destroy'),
            ])
            ->addBulkChanges([
                NameBulkChange::make(),
                CreatedAtBulkChange::make(),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->select([
                    'id',
                    'name',
                    'logo',
                    'order',
                    'status',
                    'created_at',
                ]);
            });
    }
}
