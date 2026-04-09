<?php

namespace Botble\CarManager\Listeners;

use Botble\Base\Events\RenderingAdminWidgetEvent;
use Botble\CarManager\Widgets\BookingCard;
use Botble\CarManager\Widgets\BookingChart;
use Botble\CarManager\Widgets\CarCard;
use Botble\CarManager\Widgets\CustomerCard;
use Botble\CarManager\Widgets\CustomerChart;
use Botble\CarManager\Widgets\RecentBookingsTable;
use Botble\CarManager\Widgets\ReportGeneralHtml;
use Botble\CarManager\Widgets\ReportSummaryHtml;
use Botble\CarManager\Widgets\RevenueCard;

class RegisterBookingReportsWidget
{
    public function handle(RenderingAdminWidgetEvent $event): void
    {
        $event->widget->register([
            ReportSummaryHtml::class,
            RevenueCard::class,
            CarCard::class,
            CustomerCard::class,
            BookingCard::class,
            CustomerChart::class,
            BookingChart::class,
            ReportGeneralHtml::class,
            RecentBookingsTable::class,
        ], 'booking-reports');
    }
}
