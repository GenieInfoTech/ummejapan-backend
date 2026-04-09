<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Models\CarTag;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CarTagTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarTag::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('car-manager.car-tags.create'))
            ->addActions([
                EditAction::make()->route('car-manager.car-tags.edit'),
                DeleteAction::make()->route('car-manager.car-tags.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()->route('car-manager.car-tags.edit'),
                StatusColumn::make(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.car-tags.destroy'),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->select([
                    'id',
                    'name',
                    'status',
                    'created_at',
                ]);
            });
    }
}
