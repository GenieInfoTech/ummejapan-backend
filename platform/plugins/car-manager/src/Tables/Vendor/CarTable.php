<?php

namespace Botble\CarManager\Tables\Vendor;

use Botble\Base\Facades\Html;
use Botble\CarManager\Enums\CarPurposeEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Tables\CarTable as BaseCarTable;
use Botble\CarManager\Tables\Traits\ForVendor;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class CarTable extends BaseCarTable
{
    use ForVendor;

    public function setup(): void
    {
        parent::setup();

        $this
            ->removeColumns()
            ->removeAllActions()
            ->removeHeaderActions()
            ->addHeaderAction(
                CreateHeaderAction::make()
                    ->route('car-manager.vendor.cars.create')
            )
            ->addActions([
                EditAction::make()->route('car-manager.vendor.cars.edit'),
                DeleteAction::make()->route('car-manager.vendor.cars.destroy'),
            ])
            ->addColumns(function () {
                $columns = [
                    IdColumn::make(),
                    NameColumn::make()->route('car-manager.vendor.cars.edit'),
                    FormattedColumn::make('license_plate')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.license_plate'))
                        ->withEmptyState(),
                    FormattedColumn::make('make')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.make'))
                        ->getValueUsing(function (FormattedColumn $column) {
                            return $column->getItem()->make?->name;
                        })
                        ->withEmptyState()
                        ->orderable(false)
                        ->searchable(false),
                    FormattedColumn::make('year')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.year'))
                        ->withEmptyState(),
                    FormattedColumn::make('car_purpose')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.car_purpose'))
                        ->renderUsing(function (FormattedColumn $column) {
                            $purpose = $column->getItem()->car_purpose;

                            return (new CarPurposeEnum())->make($purpose)->toHtml();
                        })
                        ->orderable(false)
                        ->searchable(false),
                    FormattedColumn::make('rental_rate')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.rental_rate'))
                        ->renderUsing(function (FormattedColumn $column) {
                            $car = $column->getItem();

                            return Html::tag('strong', format_price_in_default_currency($car->rental_rate, $car->currency_id));
                        }),
                    StatusColumn::make('status'),
                    CreatedAtColumn::make(),
                ];

                if (CarManagerHelper::isEnabledPostApproval()) {
                    $columns[] = FormattedColumn::make('moderation_status')
                        ->title(trans('plugins/car-manager::car-manager.car.forms.moderation_status'))
                        ->width(150)
                        ->renderUsing(function (FormattedColumn $column) {
                            return $column->getItem()->moderation_status->toHtml();
                        });
                }

                return $columns;
            })
            ->queryUsing(function (Builder $query): void {
                $query
                    ->select([
                        'id',
                        'license_plate',
                        'make_id',
                        'name',
                        'year',
                        'mileage',
                        'rental_rate',
                        'sale_price',
                        'currency_id',
                        'status',
                        'moderation_status',
                        'reject_reason',
                        'insurance_info',
                        'vin',
                        'created_at',
                        'is_for_sale',
                    ])
                    ->with('make')
                    ->where('author_type', Customer::class)
                    ->where('author_id', auth('customer')->id());
            });
    }

    public function bulkActions(): array
    {
        return [];
    }

    public function getBulkChanges(): array
    {
        return [];
    }

    public function hasBulkActions(): bool
    {
        return false;
    }
}
