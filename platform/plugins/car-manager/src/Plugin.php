<?php

namespace Botble\CarManager;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Botble\Setting\Facades\Setting;
use Illuminate\Support\Facades\Schema;

class Plugin extends PluginOperationAbstract
{
    public static function remove(): void
    {
        // Translation tables (no FK dependencies on other plugin tables)
        Schema::dropIfExists('cr_car_amenities_translations');
        Schema::dropIfExists('cr_car_amenity_categories_translations');
        Schema::dropIfExists('cr_car_categories_translations');
        Schema::dropIfExists('cr_car_colors_translations');
        Schema::dropIfExists('cr_car_fuels_translations');
        Schema::dropIfExists('cr_car_maintenance_histories_translations');
        Schema::dropIfExists('cr_car_makes_translations');
        Schema::dropIfExists('cr_car_transmissions_translations');
        Schema::dropIfExists('cr_car_types_translations');
        Schema::dropIfExists('cr_cars_translations');
        Schema::dropIfExists('cr_services_translations');
        Schema::dropIfExists('cr_tags_translations');
        Schema::dropIfExists('cr_taxes_translations');

        // Pivot tables
        Schema::dropIfExists('cr_booking_cars');
        Schema::dropIfExists('cr_booking_service');
        Schema::dropIfExists('cr_cars_amenities');
        Schema::dropIfExists('cr_cars_categories');
        Schema::dropIfExists('cr_cars_colors');
        Schema::dropIfExists('cr_car_tag');

        // Child tables
        Schema::dropIfExists('cr_car_addresses');
        Schema::dropIfExists('cr_car_dates');
        Schema::dropIfExists('cr_car_favorites');
        Schema::dropIfExists('cr_car_price_ranges');
        Schema::dropIfExists('cr_car_reviews');
        Schema::dropIfExists('cr_car_views');
        Schema::dropIfExists('cr_invoice_items');
        Schema::dropIfExists('cr_category_commissions');
        Schema::dropIfExists('cr_customer_revenues');
        Schema::dropIfExists('cr_customer_withdrawals');
        Schema::dropIfExists('cr_messages');

        // Parent tables
        Schema::dropIfExists('cr_bookings');
        Schema::dropIfExists('cr_cars');
        Schema::dropIfExists('cr_invoices');
        Schema::dropIfExists('cr_coupons');
        Schema::dropIfExists('cr_services');
        Schema::dropIfExists('cr_taxes');
        Schema::dropIfExists('cr_car_amenities');
        Schema::dropIfExists('cr_car_amenity_categories');
        Schema::dropIfExists('cr_car_categories');
        Schema::dropIfExists('cr_car_colors');
        Schema::dropIfExists('cr_car_fuels');
        Schema::dropIfExists('cr_car_maintenance_histories');
        Schema::dropIfExists('cr_car_makes');
        Schema::dropIfExists('cr_car_transmissions');
        Schema::dropIfExists('cr_car_types');
        Schema::dropIfExists('cr_tags');
        Schema::dropIfExists('cr_currencies');
        Schema::dropIfExists('cr_customer_password_resets');
        Schema::dropIfExists('cr_customers');

        // Settings cleanup
        Setting::newQuery()->where('key', 'LIKE', 'car_manager_%')->orWhere('key', 'LIKE', 'car_rentals_%')->delete();
    }
}
