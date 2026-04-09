<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Models\Customer;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\Actions\ViewAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\NameBulkChange;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\EmailColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CustomerTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(Customer::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('car-manager.customers.create'))
            ->addActions([
                ViewAction::make()
                    ->route('car-manager.customers.view')
                    ->permission('car-manager.customers.edit'),
                EditAction::make()->route('car-manager.customers.edit'),
                DeleteAction::make()->route('car-manager.customers.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('name')->route('car-manager.customers.edit'),
                EmailColumn::make(),
                FormattedColumn::make('phone')->withEmptyState(),
                FormattedColumn::make('is_vendor')
                    ->title(trans('plugins/car-manager::car-manager.customer.is_vendor'))
                    ->width(100)
                    ->alignCenter()
                    ->renderUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        if ($item->is_vendor) {
                            return '<span class="badge bg-indigo text-indigo-fg">' . trans('plugins/car-manager::car-manager.customer.is_vendor') . '</span>';
                        }

                        return '<span class="badge">' . trans('plugins/car-manager::car-manager.customer.not_vendor') . '</span>';
                    }),
                StatusColumn::make(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.customers.destroy'),
            ])
            ->addBulkChanges([
                NameBulkChange::make(),
                CreatedAtBulkChange::make(),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->select([
                    'id',
                    'name',
                    'avatar',
                    'email',
                    'phone',
                    'status',
                    'created_at',
                    'is_verified',
                    'is_vendor',
                ]);
            });
    }
}
