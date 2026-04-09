<?php

namespace Botble\CarManager\Tables;

use Botble\CarManager\Models\CarReview;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\StatusColumn;
use Illuminate\Database\Eloquent\Builder;

class CarReviewTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(CarReview::class)
            ->addActions([
                EditAction::make()->route('car-manager.reviews.edit'),
                DeleteAction::make()->route('car-manager.reviews.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                Column::make('car.name')
                    ->title(trans('plugins/car-manager::car-manager.review.forms.car')),
                Column::make('customer.name')
                    ->title(trans('plugins/car-manager::car-manager.review.forms.customer')),
                FormattedColumn::make('star')
                    ->title(trans('plugins/car-manager::car-manager.review.forms.star'))
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();

                        if (! $item->star) {
                            return '-';
                        }

                        return view('plugins/car-manager::reviews.partials.rating', ['star' => $item->star])->render();
                    }),
                Column::make('content')
                    ->title(trans('plugins/car-manager::car-manager.review.forms.content')),
                StatusColumn::make(),
                CreatedAtColumn::make(),
            ])
            ->addBulkActions([
                DeleteBulkAction::make()->permission('car-manager.car-tags.destroy'),
            ])
            ->queryUsing(function (Builder $query): void {
                $query->select([
                    'cr_car_reviews.id',
                    'cr_car_reviews.star',
                    'cr_car_reviews.customer_id',
                    'cr_car_reviews.car_id',
                    'cr_car_reviews.content',
                    'cr_car_reviews.status',
                    'cr_car_reviews.created_at',
                ])->with(['car', 'customer']);
            });
    }
}
