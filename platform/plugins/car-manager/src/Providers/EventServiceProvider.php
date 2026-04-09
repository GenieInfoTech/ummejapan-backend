<?php

namespace Botble\CarManager\Providers;

use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\RenderingAdminWidgetEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\CarManager\Events\BookingCreated;
use Botble\CarManager\Events\BookingStatusChanged;
use Botble\CarManager\Events\CarViewed;
use Botble\CarManager\Listeners\BookingCompletedListener;
use Botble\CarManager\Listeners\GenerateInvoiceListener;
use Botble\CarManager\Listeners\RegisterBookingReportsWidget;
use Botble\CarManager\Listeners\SaveCarFaqListener;
use Botble\CarManager\Listeners\SendBookingConfirmationEmailListener;
use Botble\CarManager\Listeners\SendStatusChangedNotificationListener;
use Botble\CarManager\Listeners\UpdateCarViewListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        RenderingAdminWidgetEvent::class => [
            RegisterBookingReportsWidget::class,
        ],
        BookingCreated::class => [
            GenerateInvoiceListener::class,
            SendBookingConfirmationEmailListener::class,
        ],
        CarViewed::class => [
            UpdateCarViewListener::class,
        ],
        CreatedContentEvent::class => [
            SaveCarFaqListener::class,
        ],
        UpdatedContentEvent::class => [
            SaveCarFaqListener::class,
        ],
        BookingStatusChanged::class => [
            SendStatusChangedNotificationListener::class,
            BookingCompletedListener::class,
        ],
    ];
}
