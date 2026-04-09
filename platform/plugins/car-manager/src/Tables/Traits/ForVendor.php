<?php

namespace Botble\CarManager\Tables\Traits;

use Botble\CarManager\Facades\CarManagerHelper;

trait ForVendor
{
    public function booted(): void
    {
        $this
            ->setView(CarManagerHelper::viewPath('vendor-dashboard.table.base'))
            ->bulkChangeUrl(route('car-manager.vendor.table.bulk-change.save'))
            ->bulkChangeDataUrl(route('car-manager.vendor.table.bulk-change.data'))
            ->bulkActionDispatchUrl(route('car-manager.vendor.table.bulk-action.dispatch'))
            ->filterInputUrl(route('car-manager.vendor.table.filter.input'));
    }
}
