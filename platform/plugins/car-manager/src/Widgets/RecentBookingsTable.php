<?php

namespace Botble\CarManager\Widgets;

use Botble\Base\Widgets\Table;
use Botble\CarManager\Tables\Reports\RecentBookingTable as BaseRecentBookingTable;

class RecentBookingsTable extends Table
{
    protected string $table = BaseRecentBookingTable::class;

    protected string $route = 'car-manager.booking.reports.recent-bookings';

    public function getLabel(): string
    {
        return trans('plugins/car-manager::booking-reports.recent_bookings');
    }
}
