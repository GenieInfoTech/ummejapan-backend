<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Controllers\BaseController;

class BookingCalendarController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'));
    }

    public function index()
    {
        $this->pageTitle(trans('plugins/car-manager::booking.calendar'));

        Assets::addScriptsDirectly([
            'vendor/core/plugins/car-manager/libraries/full-calendar/index.global.min.js',
            'vendor/core/plugins/car-manager/js/booking-reports.js',
        ]);

        Assets::usingVueJS();

        return view('plugins/car-manager::bookings.calendar');
    }
}
