<?php

namespace Botble\CarManager\PanelSections;

use Botble\Base\PanelSections\PanelSection;
use Botble\Base\PanelSections\PanelSectionItem;

class SettingCarManagerPanelSection extends PanelSection
{
    public function setup(): void
    {
        $this
            ->setId('settings.car_manager')
            ->setTitle(trans('plugins/car-manager::settings.name'))
            ->withPriority(1000)
            ->withItems([
                PanelSectionItem::make('settings.car_manager.general_settings')
                    ->setTitle(trans('plugins/car-manager::settings.general.title'))
                    ->withIcon('ti ti-settings')
                    ->withDescription(trans('plugins/car-manager::settings.general.description'))
                    ->withPriority(10)
                    ->withRoute('car-manager.settings.general'),
                PanelSectionItem::make('settings.car_manager.car_filter_settings')
                    ->setTitle(trans('plugins/car-manager::settings.car_filter.title'))
                    ->withIcon('ti ti-search')
                    ->withDescription(trans('plugins/car-manager::settings.car_filter.description'))
                    ->withPriority(20)
                    ->withRoute('car-manager.settings.car-filters'),
                PanelSectionItem::make('settings.car_manager.review_settings')
                    ->setTitle(trans('plugins/car-manager::settings.review.title'))
                    ->withIcon('ti ti-settings')
                    ->withDescription(trans('plugins/car-manager::settings.review.description'))
                    ->withPriority(30)
                    ->withRoute('car-manager.settings.reviews'),
                PanelSectionItem::make('settings.car_manager.currency_settings')
                    ->setTitle(trans('plugins/car-manager::settings.currency.title'))
                    ->withIcon('ti ti-coin')
                    ->withDescription(trans('plugins/car-manager::settings.currency.description'))
                    ->withPriority(40)
                    ->withRoute('car-manager.settings.currencies'),
                PanelSectionItem::make('settings.car_manager.invoice_settings')
                    ->setTitle(trans('plugins/car-manager::settings.invoice.title'))
                    ->withIcon('ti ti-file-invoice')
                    ->withDescription(trans('plugins/car-manager::settings.invoice.description'))
                    ->withPriority(50)
                    ->withRoute('car-manager.settings.invoices'),
                PanelSectionItem::make('settings.car_manager.invoice_template_settings')
                    ->setTitle(trans('plugins/car-manager::settings.invoice_template.title'))
                    ->withIcon('ti ti-file-invoice')
                    ->withDescription(trans('plugins/car-manager::settings.invoice_template.description'))
                    ->withPriority(60)
                    ->withRoute('car-manager.settings.invoice-template'),
                PanelSectionItem::make('car-manager.settings.customer_settings')
                    ->setTitle(trans('plugins/car-manager::settings.customer.title'))
                    ->withIcon('ti ti-users')
                    ->withDescription(trans('plugins/car-manager::settings.customer.description'))
                    ->withPriority(70)
                    ->withRoute('car-manager.settings.customers'),
                PanelSectionItem::make('car-manager.settings.tax_settings')
                    ->setTitle(trans('plugins/car-manager::settings.tax.name'))
                    ->withIcon('ti ti-receipt-tax')
                    ->withDescription(trans('plugins/car-manager::settings.tax.description'))
                    ->withPriority(180)
                    ->withRoute('car-manager.settings.taxes'),
            ]);
    }
}
