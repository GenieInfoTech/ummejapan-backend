<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Widgets\AdminWidget;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Tables\Reports\RecentBookingTable;
use Illuminate\Http\Request;

class BookingReportController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.name'));
    }

    public function index(Request $request, AdminWidget $widget)
    {
        $this->pageTitle(trans('plugins/car-manager::booking.reports'));

        Assets::addScriptsDirectly([
            'vendor/core/plugins/car-manager/libraries/daterangepicker/daterangepicker.js',
            'vendor/core/plugins/car-manager/js/report.js',
        ])
            ->addStylesDirectly([
                'vendor/core/plugins/car-manager/libraries/daterangepicker/daterangepicker.css',
                'vendor/core/plugins/car-manager/css/report.css',
            ])
            ->addScripts(['moment']);

        Assets::usingVueJS();

        [$startDate, $endDate] = CarManagerHelper::getDateRangeInReport($request);

        if ($request->ajax()) {
            return $this
                ->httpResponse()->setData(view('plugins/car-manager::reports.ajax', compact('widget'))->render());
        }

        return view(
            'plugins/car-manager::reports.index',
            compact('startDate', 'endDate', 'widget')
        );
    }

    public function getRecentBookings(RecentBookingTable $table)
    {
        return $table->renderTable();
    }
}
