<?php

namespace Botble\CarManager\Tables;

use Botble\Base\Facades\Html;
use Botble\CarManager\Models\Customer;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\Actions\ViewAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\NameBulkChange;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\EmailColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Illuminate\Database\Eloquent\Builder;

class VendorTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(Customer::class)
            ->addActions([
                ViewAction::make()
                    ->route('car-manager.vendors.view')
                    ->permission('car-manager.vendors.view'),
                EditAction::make()->route('car-manager.vendors.edit'),
                DeleteAction::make()->route('car-manager.vendors.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make('name')
                    ->route('car-manager.vendors.edit')
                    ->renderUsing(function (NameColumn $column) {
                        $item = $column->getItem();

                        $name = Html::link(route('car-manager.vendors.edit', $item->id), $item->name);

                        if ($item->is_verified) {
                            $name .= ' <span class="badge bg-blue text-blue-fg ms-1">' . trans('plugins/car-manager::car-manager.vendor.verified') . '</span>';
                        }

                        return $name;
                    }),
                EmailColumn::make(),
                Column::make('phone'),
                FormattedColumn::make('total_cars')
                    ->title(trans('plugins/car-manager::car-manager.vendor.total_cars'))
                    ->width(100)
                    ->orderable(false)
                    ->searchable(false)
                    ->alignCenter()
                    ->renderUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();

                        return $item->cars()->count();
                    }),
                FormattedColumn::make('total_bookings')
                    ->title(trans('plugins/car-manager::car-manager.vendor.total_bookings'))
                    ->width(100)
                    ->alignCenter()
                    ->orderable(false)
                    ->searchable(false)
                    ->renderUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();

                        return $item->vendorBookings()->count();
                    }),
                StatusColumn::make(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.vendors.destroy'),
            ])
            ->addBulkChanges([
                NameBulkChange::make(),
                CreatedAtBulkChange::make(),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->where('is_vendor', true)
                    ->select([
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
