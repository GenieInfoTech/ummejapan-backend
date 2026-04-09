<?php

namespace Botble\CarManager\Providers;

use Botble\Api\Facades\ApiHelper;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Facades\EmailHandler;
use Botble\Base\Facades\PanelSectionManager;
use Botble\Base\Supports\Language;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\CarManager\Commands\SeedCurrenciesCommand;
use Botble\CarManager\Commands\UpdateExchangeRatesCommand;
use Botble\CarManager\Facades\CarListHelper;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Facades\Currency;
use Botble\CarManager\Forms\Fronts\Auth\ForgotPasswordForm;
use Botble\CarManager\Forms\Fronts\Auth\LoginForm;
use Botble\CarManager\Forms\Fronts\Auth\RegisterForm;
use Botble\CarManager\Forms\Fronts\Auth\ResetPasswordForm;
use Botble\CarManager\Forms\Fronts\MessageForm;
use Botble\CarManager\Http\Middleware\EnsureApiIsEnabled;
use Botble\CarManager\Http\Middleware\RedirectIfCustomer;
use Botble\CarManager\Http\Middleware\RedirectIfNotCustomer;
use Botble\CarManager\Http\Middleware\RedirectIfNotVendor;
use Botble\CarManager\Http\Requests\Fronts\Auth\ForgotPasswordRequest;
use Botble\CarManager\Http\Requests\Fronts\Auth\LoginRequest;
use Botble\CarManager\Http\Requests\Fronts\Auth\RegisterRequest;
use Botble\CarManager\Http\Requests\Fronts\Auth\ResetPasswordRequest;
use Botble\CarManager\Http\Requests\Fronts\MessageRequest;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarAmenity;
use Botble\CarManager\Models\CarCategory;
use Botble\CarManager\Models\CarColor;
use Botble\CarManager\Models\CarFuel;
use Botble\CarManager\Models\CarMaintenanceHistory;
use Botble\CarManager\Models\CarMake;
use Botble\CarManager\Models\CarTag;
use Botble\CarManager\Models\CarTransmission;
use Botble\CarManager\Models\CarType;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Models\Service;
use Botble\CarManager\Models\Tax;
use Botble\CarManager\PanelSections\SettingCarManagerPanelSection;
use Botble\CarManager\Repositories\Eloquent\CarCategoryRepository;
use Botble\CarManager\Repositories\Eloquent\CarRepository;
use Botble\CarManager\Repositories\Interfaces\CarCategoryInterface;
use Botble\CarManager\Repositories\Interfaces\CarInterface;
use Botble\LanguageAdvanced\Supports\LanguageAdvancedManager;
use Botble\Location\Facades\Location;
use Botble\Location\Models\City;
use Botble\Payment\Models\Payment;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Slug\Facades\SlugHelper;
use Botble\SocialLogin\Facades\SocialService;
use Botble\Theme\FormFrontManager;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Route;

class CarManagerServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        $this->app->bind(CarCategoryInterface::class, function () {
            return new CarCategoryRepository(new CarCategory());
        });
        $this->app->bind(CarInterface::class, function () {
            return new CarRepository(new Car());
        });

        $loader = AliasLoader::getInstance();
        $loader->alias('CarListHelper', CarListHelper::class);

        config([
            'auth.guards.customer' => [
                'driver' => 'session',
                'provider' => 'customers',
            ],
            'auth.providers.customers' => [
                'driver' => 'eloquent',
                'model' => Customer::class,
            ],
            'auth.passwords.customers' => [
                'provider' => 'customers',
                'table' => 'cr_customer_password_resets',
                'expire' => 60,
            ],
        ]);

        $loader = AliasLoader::getInstance();

        $loader->alias('CarManagerHelper', CarManagerHelper::class);
        $loader->alias('Currency', Currency::class);
    }

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/car-manager')
            ->loadAndPublishViews()
            ->loadAndPublishConfigurations(['permissions', 'email', 'car-manager', 'general'])
            ->loadAndPublishTranslations()
            ->publishAssets()
            ->loadHelpers()
            ->loadRoutes(['web', 'customer', 'fronts', 'vendor', 'base'])
            ->loadMigrations();

        if (class_exists('ApiHelper') && ApiHelper::enabled()) {
            $this->loadRoutes(['api']);
        }

        // Exclude guest wishlist cookie from encryption so JS can read/write it
        $this->app->resolving(EncryptCookies::class, function ($encryptCookies): void {
            $encryptCookies->disableFor('car_wishlist');
        });

        add_filter(IS_IN_ADMIN_FILTER, [$this, 'setInAdmin'], 128);

        if (is_plugin_active('location')) {
            City::resolveRelationUsing('cars', function ($model) {
                return $model->hasMany(Car::class, 'city_id');
            });
        }

        SlugHelper::registering(function (): void {
            SlugHelper::registerModule(Car::class, 'Cars');
            SlugHelper::setPrefix(Car::class, 'cars');

            SlugHelper::registerModule(CarTag::class, 'Car Tags');
            SlugHelper::setPrefix(CarTag::class, 'car-tags');

            SlugHelper::registerModule(Service::class, 'Services');
            SlugHelper::setPrefix(Service::class, 'services');

            SlugHelper::registerModule(CarCategory::class, 'Car Categories');
            SlugHelper::setPrefix(CarCategory::class, 'car-categories');

            SlugHelper::registerModule(CarMake::class, 'Car Makes');
            SlugHelper::setPrefix(CarMake::class, 'makes');

            SlugHelper::registerModule(CarType::class, 'Car Types');
            SlugHelper::setPrefix(CarType::class, 'car-types');
        });

        DashboardMenu::default()->beforeRetrieving(function (): void {
            $menu = DashboardMenu::make()
                ->registerItem([
                    'id' => 'cms-plugins-car-manager',
                    'priority' => 1,
                    'parent_id' => null,
                    'name' => 'plugins/car-manager::car-manager.name',
                    'icon' => 'ti ti-car',
                    'permissions' => ['car-manager.index'],
                ]);

            // Only show rental-related menu items when car rental is enabled
            if (CarManagerHelper::isRentalBookingEnabled()) {
                $menu
                    ->registerItem([
                        'id' => 'cms-plugins-car-manager-booking-reports',
                        'priority' => 5,
                        'parent_id' => 'cms-plugins-car-manager',
                        'name' => 'plugins/car-manager::booking.reports',
                        'icon' => 'ti ti-chart-bar',
                        'route' => 'car-manager.booking.reports.index',
                    ])
                    ->registerItem([
                        'id' => 'cms-plugins-car-manager-booking-calendar',
                        'priority' => 6,
                        'parent_id' => 'cms-plugins-car-manager',
                        'name' => 'plugins/car-manager::booking.calendar',
                        'icon' => 'ti ti-calendar-month',
                        'route' => 'car-manager.booking.calendar.index',
                    ])
                    ->registerItem([
                        'id' => 'cms-plugins-car-manager-car-availability-calendar',
                        'priority' => 7,
                        'parent_id' => 'cms-plugins-car-manager',
                        'name' => 'plugins/car-manager::car-manager.availability_calendar.name',
                        'icon' => 'ti ti-calendar-check',
                        'route' => 'car-manager.car-availability.calendar.index',
                    ])
                    ->registerItem([
                        'id' => 'cms-plugins-car-manager-bookings',
                        'priority' => 10,
                        'parent_id' => 'cms-plugins-car-manager',
                        'name' => 'plugins/car-manager::booking.name',
                        'icon' => 'ti ti-calendar-event',
                        'route' => 'car-manager.bookings.index',
                    ])
                    ->registerItem([
                        'id' => 'cms-plugins-car-manager-service',
                        'priority' => 15,
                        'parent_id' => 'cms-plugins-car-manager',
                        'name' => 'plugins/car-manager::car-manager.service.name',
                        'icon' => 'ti ti-apps',
                        'route' => 'car-manager.services.index',
                    ]);
            }

            $menu->registerItem([
                'id' => 'cms-plugins-car-manager-car',
                'priority' => 20,
                'parent_id' => 'cms-plugins-car-manager',
                'name' => 'plugins/car-manager::car-manager.car.name',
                'icon' => 'ti ti-car',
                'route' => 'car-manager.cars.index',
            ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-invoices',
                    'priority' => 30,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::invoice.name',
                    'icon' => 'ti ti-invoice',
                    'route' => 'car-manager.invoices.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-customers',
                    'priority' => 40,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::car-manager.customer.name',
                    'icon' => 'ti ti-users',
                    'route' => 'car-manager.customers.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-vendors',
                    'priority' => 41,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::car-manager.vendor.name',
                    'icon' => 'ti ti-building-store',
                    'route' => 'car-manager.vendors.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-reviews',
                    'priority' => 45,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::car-manager.review.name',
                    'icon' => 'ti ti-message',
                    'route' => 'car-manager.reviews.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-coupons',
                    'priority' => 50,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::car-manager.coupon.name',
                    'icon' => 'ti ti-ticket',
                    'route' => 'car-manager.coupons.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-taxes',
                    'priority' => 55,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::car-manager.tax.name',
                    'icon' => 'ti ti-percentage',
                    'route' => 'car-manager.taxes.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-withdrawals',
                    'priority' => 60,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => 'plugins/car-manager::withdrawal.name',
                    'icon' => 'ti ti-cash',
                    'route' => 'car-manager.withdrawal.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-attributes',
                    'priority' => 1,
                    'parent_id' => null,
                    'name' => 'plugins/car-manager::car-manager.attribute.name',
                    'icon' => 'ti ti-layout',
                    'permissions' => ['car-manager.attributes.index'],
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-makes',
                    'priority' => 10,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.make.name',
                    'icon' => 'ti ti-archive',
                    'route' => 'car-manager.car-makes.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-vehicle-type',
                    'priority' => 20,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.car_type.name',
                    'icon' => 'ti ti-car',
                    'route' => 'car-manager.car-types.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-transmission',
                    'priority' => 30,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.transmission.name',
                    'icon' => 'ti ti-adjustments-alt',
                    'route' => 'car-manager.car-transmissions.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-fuel-type',
                    'priority' => 40,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.fuel_type.name',
                    'icon' => 'ti ti-affiliate',
                    'route' => 'car-manager.car-fuels.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-car-color',
                    'priority' => 50,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.color.name',
                    'icon' => 'ti ti-pencil',
                    'route' => 'car-manager.car-colors.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-tag',
                    'priority' => 100,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.tag.name',
                    'icon' => 'ti ti-tag',
                    'route' => 'car-manager.car-tags.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-category',
                    'priority' => 200,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.category.name',
                    'icon' => 'ti ti-category',
                    'route' => 'car-manager.car-categories.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-amenity-category',
                    'priority' => 199,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-amenity-category.name',
                    'icon' => 'ti ti-category',
                    'route' => 'car-manager.car-amenity-categories.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-amenity',
                    'priority' => 200,
                    'parent_id' => 'cms-plugins-car-manager-attributes',
                    'name' => 'plugins/car-manager::car-manager.attribute.amenity.name',
                    'icon' => 'ti ti-cube-plus',
                    'route' => 'car-manager.car-amenities.index',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-messages',
                    'priority' => 1,
                    'parent_id' => null,
                    'name' => 'plugins/car-manager::message.name',
                    'icon' => 'ti ti-mail-check',
                    'route' => 'car-manager.message.index',
                ]);
        });

        DashboardMenu::for('vendor')->beforeRetrieving(function (): void {
            $vendorMenu = DashboardMenu::make()
                ->registerItem([
                    'id' => 'car-manager.vendor.dashboard',
                    'priority' => 1,
                    'name' => trans('plugins/car-manager::car-manager.src.dashboard'),
                    'url' => fn () => route('car-manager.vendor.dashboard'),
                    'icon' => 'ti ti-home',
                ])
                ->registerItem([
                    'id' => 'car-manager.vendor.cars',
                    'priority' => 10,
                    'name' => trans('plugins/car-manager::car-manager.src.cars'),
                    'url' => fn () => route('car-manager.vendor.cars.index'),
                    'icon' => 'ti ti-car',
                ]);

            // Only show rental-related menu items when car rental is enabled
            if (CarManagerHelper::isRentalBookingEnabled()) {
                $vendorMenu
                    ->registerItem([
                        'id' => 'car-manager.vendor.bookings',
                        'priority' => 20,
                        'name' => trans('plugins/car-manager::car-manager.src.bookings'),
                        'url' => fn () => route('car-manager.vendor.bookings.index'),
                        'icon' => 'ti ti-calendar-event',
                    ])
                    ->registerItem([
                        'id' => 'car-manager.vendor.car-availability-calendar',
                        'priority' => 22,
                        'name' => trans('plugins/car-manager::car-manager.src.availability_calendar'),
                        'url' => fn () => route('car-manager.vendor.car-availability.calendar'),
                        'icon' => 'ti ti-calendar-check',
                    ]);
            }

            $vendorMenu->registerItem([
                'id' => 'car-manager.vendor.withdrawals',
                'priority' => 25,
                'name' => trans('plugins/car-manager::car-manager.src.withdrawals'),
                'url' => fn () => route('car-manager.vendor.withdrawals.index'),
                'icon' => 'ti ti-cash',
            ])
                ->registerItem([
                    'id' => 'car-manager.vendor.revenues',
                    'priority' => 26,
                    'name' => trans('plugins/car-manager::car-manager.src.revenues'),
                    'url' => fn () => route('car-manager.vendor.revenues.index'),
                    'icon' => 'ti ti-wallet',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-messages',
                    'priority' => 30,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => trans('plugins/car-manager::car-manager.src.messages'),
                    'icon' => 'ti ti-mail-check',
                    'url' => fn () => route('car-manager.vendor.message.index'),
                ])
                ->registerItem([
                    'id' => 'car-manager.vendor.reviews',
                    'priority' => 35,
                    'name' => trans('plugins/car-manager::car-manager.src.reviews'),
                    'url' => fn () => route('car-manager.vendor.reviews.index'),
                    'icon' => 'ti ti-star',
                ])
                ->registerItem([
                    'id' => 'cms-plugins-car-manager-settings',
                    'priority' => 40,
                    'parent_id' => 'cms-plugins-car-manager',
                    'name' => trans('plugins/car-manager::car-manager.src.settings'),
                    'icon' => 'ti ti-settings',
                    'url' => fn () => route('car-manager.vendor.settings.index'),
                ]);
        });

        PanelSectionManager::default()->beforeRendering(function (): void {
            PanelSectionManager::register(SettingCarManagerPanelSection::class);
        });

        if (is_plugin_active('location')) {
            Location::registerModule(Car::class);
        }

        if (defined('LANGUAGE_MODULE_SCREEN_NAME') && defined('LANGUAGE_ADVANCED_MODULE_SCREEN_NAME')) {
            LanguageAdvancedManager::registerModule(CarTag::class, [
                'name',
                'description',
            ]);

            LanguageAdvancedManager::registerModule(CarCategory::class, [
                'name',
                'description',
            ]);

            LanguageAdvancedManager::registerModule(Tax::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(CarMake::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(Car::class, [
                'name',
                'description',
                'content',
            ]);

            if (config('plugins.car-manager.general.enable_faq_in_car_details', false)) {
                LanguageAdvancedManager::addTranslatableMetaBox('faq_schema_config_wrapper');

                LanguageAdvancedManager::registerModule(
                    Car::class,
                    array_merge(
                        LanguageAdvancedManager::getTranslatableColumns(Car::class),
                        ['faq_schema_config', 'faq_ids']
                    )
                );
            }

            LanguageAdvancedManager::registerModule(CarType::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(CarTransmission::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(CarFuel::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(CarColor::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(CarMaintenanceHistory::class, [
                'name',
            ]);

            LanguageAdvancedManager::registerModule(Service::class, [
                'name', 'content', 'description',
            ]);

            LanguageAdvancedManager::registerModule(CarAmenity::class, [
                'name',
            ]);
        }

        $this->app->register(HookServiceProvider::class);
        $this->app->register(AssetsServiceProvider::class);

        $this->app['events']->listen(RouteMatched::class, function (): void {
            $router = $this->app['router'];

            $router->aliasMiddleware('customer', RedirectIfNotCustomer::class);
            $router->aliasMiddleware('customer.guest', RedirectIfCustomer::class);
            $router->aliasMiddleware('vendor', RedirectIfNotVendor::class);
            $router->aliasMiddleware('api.enabled', EnsureApiIsEnabled::class);

            EmailHandler::addTemplateSettings(CAR_MANAGER_MODULE_SCREEN_NAME, config('plugins.car-manager.email', []));
        });

        $this->app->booted(function (): void {
            SeoHelper::registerModule([
                CarTag::class,
                CarCategory::class,
                Car::class,
                CarMake::class,
                Service::class,
            ]);

            if (is_plugin_active('payment')) {
                Payment::resolveRelationUsing('order', function ($model) {
                    return $model->belongsTo(Booking::class, 'order_id')->withDefault();
                });
            }

            if (
                defined('SOCIAL_LOGIN_MODULE_SCREEN_NAME') &&
                Route::has('customer.login') &&
                Route::has('public.index')
            ) {
                SocialService::registerModule([
                    'guard' => 'customer',
                    'model' => Customer::class,
                    'login_url' => route('customer.login'),
                    'redirect_url' => BaseHelper::getHomepageUrl(),
                ]);
            }

            FormFrontManager::register(LoginForm::class, LoginRequest::class);
            FormFrontManager::register(RegisterForm::class, RegisterRequest::class);
            FormFrontManager::register(ForgotPasswordForm::class, ForgotPasswordRequest::class);
            FormFrontManager::register(ResetPasswordForm::class, ResetPasswordRequest::class);
            FormFrontManager::register(MessageForm::class, MessageRequest::class);
        });

        $this->app->register(EventServiceProvider::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                UpdateExchangeRatesCommand::class,
                SeedCurrenciesCommand::class,
            ]);
        }
    }

    public function setInAdmin(bool $isInAdmin): bool
    {
        $segment = request()->segment(1);

        if ($segment && in_array($segment, Language::getLocaleKeys())) {
            $segment = request()->segment(2);
        }

        return $segment === config('plugins.car-manager.general.vendor_panel_dir', 'vendor') || $isInAdmin;
    }
}
