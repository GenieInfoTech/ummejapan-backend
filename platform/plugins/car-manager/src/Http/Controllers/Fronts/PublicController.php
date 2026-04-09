<?php

namespace Botble\CarManager\Http\Controllers\Fronts;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Enums\ModerationStatusEnum;
use Botble\CarManager\Enums\ServicePriceTypeEnum;
use Botble\CarManager\Events\BookingCreated;
use Botble\CarManager\Facades\BookingHelper;
use Botble\CarManager\Facades\CarListHelper;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\Fronts\CheckoutForm;
use Botble\CarManager\Http\Requests\Fronts\BookingRequest;
use Botble\CarManager\Http\Requests\Fronts\CheckoutRequest;
use Botble\CarManager\Http\Requests\Fronts\ReviewRequest;
use Botble\CarManager\Http\Resources\LocationResource;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Models\BookingCar;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarMake;
use Botble\CarManager\Models\CarReview;
use Botble\CarManager\Models\CarTag;
use Botble\CarManager\Models\CarType;
use Botble\CarManager\Models\Currency;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Models\Service;
use Botble\CarManager\Repositories\Interfaces\CarInterface;
use Botble\CarManager\Services\BookingService;
use Botble\CarManager\Services\CouponService;
use Botble\Location\Models\City;
use Botble\Location\Repositories\Interfaces\CityInterface;
use Botble\Location\Repositories\Interfaces\CountryInterface;
use Botble\Location\Repositories\Interfaces\StateInterface;
use Botble\Optimize\Facades\OptimizerHelper;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Services\Gateways\BankTransferPaymentService;
use Botble\Payment\Services\Gateways\CodPaymentService;
use Botble\Payment\Supports\PaymentHelper;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\SeoHelper\SeoOpenGraph;
use Botble\Slug\Facades\SlugHelper;
use Botble\Theme\Facades\Theme;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PublicController extends BaseController
{
    public function getCars(Request $request)
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.cars'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.cars'), route('public.cars'));

        $request->validate([
            'pickup_location' => ['nullable', 'exists:states,id'],
            'drop_off_location' => ['nullable', 'exists:states,id'],
            'rental_start_date' => ['nullable', 'string', 'date'],
            'rental_end_date' => ['nullable', 'string', 'date'],
        ]);

        $pickupLocation = $request->input('pickup_location');
        $dropOffLocation = $request->input('drop_off_location');

        $startDate = $request->filled('rental_start_date') ? CarManagerHelper::dateFromRequest($request->input('rental_start_date')) : null;
        $endDate = $request->filled('rental_end_date') ? CarManagerHelper::dateFromRequest($request->input('rental_end_date')) : null;

        $query = Car::query()->active();

        if ($startDate && $endDate) {
            $query->whereAvailableAt([
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);
        }

        if ($pickupLocation) {
            $query->where('state_id', $pickupLocation);
        }

        if ($dropOffLocation && ! get_car_manager_setting('disable_one_way_rental', false)) {
            $query->where('state_id', $dropOffLocation);
        }

        $cars = $query
            ->with(['fuel', 'transmission', 'type', 'make', 'author', 'currency', 'slugable'])
            ->withCount('reviews')
            ->withAvg('reviews', 'star')
            ->oldest('order')
            ->latest()
            ->paginate(CarManagerHelper::getCarsPerPage());

        return Theme::scope('car-manager.cars', compact('cars'), 'plugins/car-manager::themes.cars')->render();
    }

    public function getCar(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Car::class));

        abort_unless($slug, 404);

        $version = get_cms_version();

        Theme::asset()
            ->add('front-car-manager-css', 'vendor/core/plugins/car-manager/css/front-theme.css', version: $version);

        $car = $slug->reference;

        abort_unless($car, 404);

        $car
            ->loadMissing(['tags', 'make', 'amenities.category', 'city', 'state', 'country'])
            ->loadAvg('reviews', 'star')
            ->loadSum('reviews', 'star')
            ->loadCount('reviews');

        abort_if($car->status->getValue() !== CarStatusEnum::AVAILABLE, 404);

        $enabledPostApproval = CarManagerHelper::isEnabledPostApproval();

        if ($enabledPostApproval) {
            abort_if($car->moderation_status->getValue() !== ModerationStatusEnum::APPROVED, 404);
        }

        $reviews = CarReview::query()
            ->with('customer')
            ->where('car_id', $car->getKey())
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->paginate(CarManagerHelper::getCarsPerPage());

        SeoHelper::setTitle($car->name)->setDescription(Str::words($car->description ?? '', 120));

        $meta = new SeoOpenGraph();

        $meta->setDescription($car->description ?? '');
        $meta->setUrl($car->url);
        $meta->setTitle($car->name);
        $meta->setType('article');

        SeoHelper::setSeoOpenGraph($meta);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.cars'), route('public.cars'))
            ->add($car->name, $car->url);

        if (function_exists('admin_bar')) {
            admin_bar()->registerLink(trans('plugins/car-manager::car-manager.src.edit_this_car'), route('car-manager.cars.edit', $car->getKey()));
        }

        return Theme::scope('car-manager.car', compact('car', 'reviews'), 'plugins/car-manager::themes.car')->render();
    }

    public function getService(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Service::class));

        abort_unless($slug, 404);

        $service = $slug->reference;

        abort_if($service->status->getValue() !== BaseStatusEnum::PUBLISHED, 404);

        SeoHelper::setTitle($service->name)->setDescription(Str::words($service->description ?? '', 120));

        $meta = new SeoOpenGraph();

        $meta->setDescription($service->description ?? '');
        $meta->setUrl($service->url);
        $meta->setTitle($service->name);
        $meta->setType('article');

        SeoHelper::setSeoOpenGraph($meta);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.services'))
            ->add($service->name, $service->url);

        if (function_exists('admin_bar')) {
            admin_bar()->registerLink(trans('plugins/car-manager::car-manager.src.edit_this_car'), route('car-manager.services.edit', $service->getKey()));
        }

        return Theme::scope('car-manager.service', compact('service'), 'plugins/car-manager::themes.service')->render();
    }

    public function postBooking(BookingRequest $request)
    {
        if (! CarManagerHelper::isRentalBookingEnabled()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.booking_not_available'))
                ->withInput();
        }

        $car = Car::query()
            ->findOrFail($request->input('car_id'));

        if ($car->is_for_sale) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_for_sale_only'))
                ->withInput();
        }

        $token = md5(Str::random(40));

        session([
            $token => $request->except(['_token']),
            'checkout_token' => $token,
        ]);

        return $this
            ->httpResponse()
            ->setNextUrl(route('public.booking.form', $token));
    }

    public function getBooking(string $token)
    {
        if (! CarManagerHelper::isRentalBookingEnabled()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.booking_not_available'))
                ->withInput();
        }

        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.booking'));

        OptimizerHelper::disable();

        $sessionData = [];
        if (session()->has($token)) {
            $sessionData = session($token);
        }

        $carId = Arr::get($sessionData, 'car_id');

        if (! $carId) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        $car = Car::query()
            ->with(['tax', 'city', 'state', 'country'])
            ->whereKey($carId)
            ->first();

        if (! $car) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        if ($car->is_for_sale) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_for_sale_only'))
                ->withInput();
        }

        $startDate = ! empty($sessionData['rental_start_date']) ? CarManagerHelper::dateFromRequest($sessionData['rental_start_date']) : null;
        $endDate = ! empty($sessionData['rental_end_date']) ? CarManagerHelper::dateFromRequest($sessionData['rental_end_date']) : null;
        $startTime = Arr::get($sessionData, 'rental_start_time', '09:00');
        $endTime = Arr::get($sessionData, 'rental_end_time', '09:00');

        // Combine date and time
        if ($startDate && $startTime) {
            $startDate = Carbon::parse($startDate->toDateString() . ' ' . $startTime);
        }
        if ($endDate && $endTime) {
            $endDate = Carbon::parse($endDate->toDateString() . ' ' . $endTime);
        }

        if (! $car->isAvailableAt(['start_date' => $startDate, 'end_date' => $endDate])) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_dates', [
                        'start_date' => $startDate ? $startDate->toDateString() : 'N/A',
                        'end_date' => $endDate ? $endDate->toDateString() : 'N/A',
                    ]))
                ->withInput();
        }

        $rentalCarAmount = $car->getCarRentalPrice($startDate->toDateString(), $endDate->toDateString());

        $amount = $rentalCarAmount;

        $days = max(1, $startDate->diffInDays($endDate));

        $serviceAmount = 0;

        if ($serviceIds = Arr::get($sessionData, 'service_ids', [])) {
            $services = Service::query()->whereIn('id', $serviceIds)->get();

            foreach ($services as $service) {
                if ($service->price_type == ServicePriceTypeEnum::PER_DAY) {
                    $serviceAmount += $service->price * $days;
                } else {
                    $serviceAmount += $service->price;
                }
            }
        }

        $totalBeforeTax = $amount + $serviceAmount;

        // Calculate tax amount using the Car model method
        $taxAmount = $car->calculateTaxAmount($totalBeforeTax);

        // Get tax information for display
        $taxTitle = $car->getTaxInfo($taxAmount);

        $discountAmount = 0;

        if ($couponCode = Arr::get($sessionData, 'coupon_code')) {
            $couponService = new CouponService();
            $coupon = $couponService->getCouponByCode($couponCode);

            if ($coupon !== null) {
                $discountAmount = $couponService->getDiscountAmount(
                    $coupon->type->getValue(),
                    $coupon->value,
                    $amount + $serviceAmount
                );
            }
        }

        $totalAmount = $totalBeforeTax + $taxAmount - $discountAmount;

        $data = [
            'car' => $car,
            'amount' => $amount + $serviceAmount,
            'totalAmount' => $totalAmount,
            'taxTitle' => $taxTitle,
            'taxAmount' => $taxAmount,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'couponCode' => Arr::get($sessionData, 'coupon_code'),
            'couponAmount' => $discountAmount,
            'token' => $token,
            'rentalCarAmount' => $rentalCarAmount,
            'serviceIds' => $serviceIds,
            'services' => $services ?? [],
        ];

        return view(
            'plugins/car-manager::checkouts.index',
            [
                'checkoutForm' => CheckoutForm::createFromArray($data),
                ...$data,
            ],
        );
    }

    public function updateGetBooking(string $token)
    {
        $sessionData = [];
        if (session()->has($token)) {
            $sessionData = session($token);
        }

        $carId = Arr::get($sessionData, 'car_id');

        if (! $carId) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        $car = Car::query()
            ->with(['tax', 'city', 'state', 'country'])
            ->whereKey($carId)
            ->first();

        if (! $car) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        $startDate = ! empty($sessionData['rental_start_date']) ? CarManagerHelper::dateFromRequest($sessionData['rental_start_date']) : null;
        $endDate = ! empty($sessionData['rental_end_date']) ? CarManagerHelper::dateFromRequest($sessionData['rental_end_date']) : null;
        $startTime = Arr::get($sessionData, 'rental_start_time', '09:00');
        $endTime = Arr::get($sessionData, 'rental_end_time', '09:00');

        // Combine date and time
        if ($startDate && $startTime) {
            $startDate = Carbon::parse($startDate->toDateString() . ' ' . $startTime);
        }
        if ($endDate && $endTime) {
            $endDate = Carbon::parse($endDate->toDateString() . ' ' . $endTime);
        }

        if (! $car->isAvailableAt(['start_date' => $startDate, 'end_date' => $endDate])) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_dates', [
                        'start_date' => $startDate ? $startDate->toDateString() : 'N/A',
                        'end_date' => $endDate ? $endDate->toDateString() : 'N/A',
                    ]))
                ->withInput();
        }

        $rentalCarAmount = $car->getCarRentalPrice($startDate->toDateString(), $endDate->toDateString());

        $amount = $rentalCarAmount;

        $days = max(1, $startDate->diffInDays($endDate));

        $serviceAmount = 0;

        if ($serviceIds = Arr::get($sessionData, 'service_ids', [])) {
            $services = Service::query()->whereIn('id', $serviceIds)->get();

            foreach ($services as $service) {
                if ($service->price_type == ServicePriceTypeEnum::PER_DAY) {
                    $serviceAmount += $service->price * $days;
                } else {
                    $serviceAmount += $service->price;
                }
            }
        }

        $discountAmount = 0;

        if ($couponCode = Arr::get($sessionData, 'coupon_code')) {
            $couponService = new CouponService();

            $coupon = $couponService->getCouponByCode($couponCode);

            if ($coupon !== null) {
                $discountAmount = $couponService->getDiscountAmount(
                    $coupon->type->getValue(),
                    $coupon->value,
                    $amount + $serviceAmount
                );

                BookingHelper::saveCheckoutData([
                    'coupon_amount' => $discountAmount,
                ]);
            }
        }

        $totalBeforeTax = $amount + $serviceAmount;

        // Calculate tax amount using the Car model method
        $taxAmount = $car->calculateTaxAmount($totalBeforeTax);

        // Get tax information for display
        $taxTitle = $car->getTaxInfo($taxAmount);

        $totalAmount = $totalBeforeTax + $taxAmount - $discountAmount;

        $data = [
            'car' => $car,
            'amount' => $amount + $serviceAmount,
            'totalAmount' => $totalAmount,
            'taxTitle' => $taxTitle,
            'taxAmount' => $taxAmount,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'couponCode' => Arr::get($sessionData, 'coupon_code'),
            'couponAmount' => $discountAmount,
            'token' => $token,
            'services' => $services ?? [],
            'rentalCarAmount' => $rentalCarAmount,
        ];

        return $this
            ->httpResponse()
            ->setData(view('plugins/car-manager::checkouts.partials.booking-information', $data)->render());
    }

    public function postCheckout(CheckoutRequest $request)
    {
        $sessionData = BookingHelper::getCheckoutData();

        if (! $carId = Arr::get($sessionData, 'car_id')) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        $car = Car::query()
            ->with('tax')
            ->whereKey($carId)
            ->first();

        if (! $car) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_booking'))
                ->withInput();
        }

        $startDate = $sessionData['rental_start_date'] ? CarManagerHelper::dateFromRequest($sessionData['rental_start_date']) : null;
        $endDate = $sessionData['rental_end_date'] ? CarManagerHelper::dateFromRequest($sessionData['rental_end_date']) : null;
        $startTime = Arr::get($sessionData, 'rental_start_time', '09:00');
        $endTime = Arr::get($sessionData, 'rental_end_time', '09:00');

        $days = max(1, $startDate->diffInDays($endDate));

        $serviceAmount = 0;
        $services = collect();

        if ($serviceIds = Arr::get($sessionData, 'service_ids')) {
            $services = Service::query()->whereIn('id', $serviceIds)->get();

            foreach ($services as $service) {
                if ($service->price_type == ServicePriceTypeEnum::PER_DAY) {
                    $serviceAmount += $service->price * $days;
                } else {
                    $serviceAmount += $service->price;
                }
            }
        }

        if (! $car->isAvailableAt(['start_date' => $startDate, 'end_date' => $endDate])) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_available_dates', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()]))
                ->withInput();
        }

        if ($request->input('is_register') == 1) {
            $request->validate([
                'customer_email' => ['required', 'max:60', 'min:6', 'email', 'unique:cr_customers,email'],
            ]);

            $customer = Customer::query()->create([
                'name' => BaseHelper::clean($request->input('customer_name')),
                'email' => BaseHelper::clean($request->input('customer_email')),
                'phone' => BaseHelper::clean($request->input('customer_phone')),
                'password' => Hash::make($request->input('password')),
            ]);

            Auth::guard('customer')->loginUsingId($customer->getKey());
        }

        $discountAmount = 0;
        $coupon = null;

        $rentalCarAmount = $car->getCarRentalPrice($startDate->toDateString(), $endDate->toDateString());

        $amount = $rentalCarAmount + $serviceAmount;

        $taxAmount = $car->calculateTaxAmount($amount);

        if ($couponCode = Arr::get($sessionData, 'coupon_code')) {
            $couponService = new CouponService();

            $coupon = $couponService->getCouponByCode($couponCode);

            if ($coupon !== null) {
                $discountAmount = $couponService->getDiscountAmount(
                    $coupon->type->getValue(),
                    $coupon->value,
                    $amount
                );

                BookingHelper::saveCheckoutData([
                    'coupon_amount' => $discountAmount,
                ]);
            }
        }

        $totalAmount = ($amount + $taxAmount) - $discountAmount;

        $booking = new Booking($request->validated());

        $booking->sub_total = $amount;
        $booking->coupon_code = $couponCode;
        $booking->coupon_amount = $discountAmount;
        $booking->amount = $totalAmount;
        $booking->tax_amount = $taxAmount;
        $booking->currency_id = $request->input('currency_id', strtoupper(get_application_currency()->id));
        $booking->booking_number = Booking::generateUniqueBookingNumber();
        $booking->transaction_id = Str::upper(Str::random(32));
        $booking->vendor_id = $car->author_type == Customer::class && $car->author->is_vendor ? $car->author_id : null;

        if (Auth::guard('customer')->check()) {
            $booking->customer_id = Auth::guard('customer')->id();
        }

        $booking->save();

        if ($coupon !== null) {
            $coupon->increment('used');
        }

        session()->put('booking_transaction_id', $booking->transaction_id);

        // Combine date and time for rental start and end
        $rentalStartDateTime = Carbon::parse($startDate->toDateString() . ' ' . $startTime);
        $rentalEndDateTime = Carbon::parse($endDate->toDateString() . ' ' . $endTime);

        BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => $rentalStartDateTime,
            'rental_end_date' => $rentalEndDateTime,
            'price' => $rentalCarAmount,
            'pickup_city_id' => Arr::get($sessionData, 'pickup_city_id'),
            'return_city_id' => Arr::get($sessionData, 'return_city_id'),
            'currency_id' => $request->input('currency_id', strtoupper(get_application_currency()->id)),
        ]);

        $booking->services()->attach($services->pluck('id')->all());

        $request->merge([
            'order_id' => $booking->getKey(),
        ]);

        $data = [
            'error' => false,
            'message' => false,
            'amount' => $booking->amount,
            'currency' => strtoupper(get_application_currency()->title),
            'type' => $request->input('payment_method'),
            'charge_id' => null,
        ];

        if (is_plugin_active('payment')) {
            session()->put('selected_payment_method', $data['type']);

            $paymentData = apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request);

            switch ($request->input('payment_method')) {
                case PaymentMethodEnum::COD:
                    $codPaymentService = app(CodPaymentService::class);
                    $data['charge_id'] = $codPaymentService->execute($paymentData);
                    $data['message'] = trans('plugins/payment::payment.payment_pending');

                    break;

                case PaymentMethodEnum::BANK_TRANSFER:
                    $bankTransferPaymentService = app(BankTransferPaymentService::class);
                    $data['charge_id'] = $bankTransferPaymentService->execute($paymentData);
                    $data['message'] = trans('plugins/payment::payment.payment_pending');

                    break;

                default:
                    $data = apply_filters(PAYMENT_FILTER_AFTER_POST_CHECKOUT, $data, $request);

                    break;
            }

            if ($checkoutUrl = Arr::get($data, 'checkoutUrl')) {
                return $this
                    ->httpResponse()
                    ->setError($data['error'])
                    ->setNextUrl($checkoutUrl)
                    ->setData(['checkoutUrl' => $checkoutUrl])
                    ->withInput()
                    ->setMessage($data['message']);
            }

            if ($data['error'] || ! $data['charge_id']) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setNextUrl(PaymentHelper::getCancelURL())
                    ->withInput()
                    ->setMessage($data['message'] ?: trans('plugins/car-manager::car-manager.src.checkout_error'));
            }

            $bookingService = new BookingService();

            $bookingService->processBooking($booking->getKey(), $data['charge_id']);

            BookingCreated::dispatch($booking);

            $redirectUrl = PaymentHelper::getRedirectURL();
        } else {
            BookingCreated::dispatch($booking);

            $redirectUrl = route('public.booking.information', $booking->transaction_id);
        }

        if ($token = $request->input('token')) {
            session()->forget($token);
            session()->forget('checkout_token');
        }

        return $this
            ->httpResponse()
            ->setNextUrl($redirectUrl)
            ->setMessage(trans('plugins/car-manager::car-manager.src.booking_success'));
    }

    public function getCheckoutSuccess(string $transactionId)
    {
        $booking = Booking::query()
            ->where('transaction_id', $transactionId)
            ->with(['car.car', 'car.pickupCity.state', 'car.pickupCity.country', 'car.returnCity.state', 'car.returnCity.country', 'services', 'payment', 'currency'])
            ->latest('id')
            ->first();

        abort_unless($booking, 404);

        if (is_plugin_active('payment') && (float) $booking->amount && ! $booking->payment_id) {
            return $this
                ->httpResponse()
                ->setError()
                ->setNextUrl(PaymentHelper::getCancelURL())
                ->setMessage(trans('plugins/car-manager::car-manager.src.payment_failed'));
        }

        return view('plugins/car-manager::checkouts.thank-you', compact('booking'));
    }

    public function estimateBooking(Request $request)
    {
        $request->validate([
            'car_id' => ['required', 'exists:cr_cars,id'],
            'rental_start_date' => ['required', 'string', 'date'],
            'rental_start_time' => ['nullable', 'string', 'date_format:H:i'],
            'rental_end_date' => ['required', 'string', 'date'],
            'rental_end_time' => ['nullable', 'string', 'date_format:H:i'],
            'service_ids' => ['nullable', 'array'],
        ]);

        $car = Car::query()
            ->whereKey($request->input('car_id'))
            ->first();

        $startDate = $request->input('rental_start_date') ? CarManagerHelper::dateFromRequest($request->input('rental_start_date')) : null;
        $endDate = $request->input('rental_end_date') ? CarManagerHelper::dateFromRequest($request->input('rental_end_date')) : null;

        $rentalCarAmount = $car->getCarRentalPrice($startDate->toDateString(), $endDate->toDateString());

        $amount = $rentalCarAmount;

        $days = max(1, $startDate->diffInDays($endDate));

        $serviceAmount = 0;

        if ($serviceIds = $request->input('service_ids', [])) {
            $services = Service::query()->whereIn('id', $serviceIds)->get();

            foreach ($services as $service) {
                $servicePrice = $service->price;

                if ($service->currency_id && $service->currency_id != $car->currency_id) {
                    $servicePriceInDefault = $service->price;
                    if ($service->currency_id) {
                        $serviceCurrency = Currency::query()->find($service->currency_id);
                        if ($serviceCurrency && ! $serviceCurrency->is_default && $serviceCurrency->exchange_rate > 0) {
                            $servicePriceInDefault = $service->price / $serviceCurrency->exchange_rate;
                        }
                    }

                    $servicePrice = $servicePriceInDefault;
                    if ($car->currency_id) {
                        $carCurrency = Currency::query()->find($car->currency_id);
                        if ($carCurrency && ! $carCurrency->is_default && $carCurrency->exchange_rate > 0) {
                            $servicePrice = $servicePriceInDefault * $carCurrency->exchange_rate;
                        }
                    }
                }

                if ($service->price_type == ServicePriceTypeEnum::PER_DAY) {
                    $serviceAmount += $servicePrice * $days;
                } else {
                    $serviceAmount += $servicePrice;
                }
            }
        }

        $totalBeforeTax = $amount + $serviceAmount;

        $taxAmount = $car->calculateTaxAmount($totalBeforeTax);

        $taxInfo = $car->getTaxInfo($taxAmount);

        $totalAmount = $totalBeforeTax + $taxAmount;

        $data = [
            'subtotal' => $amount + $serviceAmount,
            'total' => $totalAmount,
            'tax' => $taxAmount,
            'taxInfo' => $taxInfo,
            'discount' => 0,
            'currencyId' => $car->currency_id,
        ];

        return $this
            ->httpResponse()
            ->setData(view('plugins/car-manager::cars.partials.booking-form-estimate', [...$data])->render());
    }

    public function postCarReviews(ReviewRequest $request)
    {
        abort_unless(CarManagerHelper::isEnabledCarReviews(), 404);

        $customer = Auth::guard('customer')->user();

        if (! $customer) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.please_login_review'));
        }

        $car = Car::query()
            ->whereKey($request->input('car_id'))
            ->first();

        if (! $car) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.car_not_found_exclaim'));
        }

        $isExistReview = CarReview::query()
            ->where('car_id', $car->getKey())
            ->where('customer_id', $customer->getKey())
            ->exists();

        if ($isExistReview) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.already_reviewed'));
        }

        CarReview::query()->create([
            ...$request->validated(),
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'status' => BaseStatusEnum::PUBLISHED,
        ]);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::car-manager.src.review_added'));
    }

    public function ajaxGetCars(Request $request)
    {
        $requestQuery = CarListHelper::getCarFilters($request->input());

        $with = [
            'slugable',
            'transmission',
            'fuel',
            'city',
            'state',
            'country',
            'make',
        ];

        $sortBy = $requestQuery['sort_by'] ?? 'recently_added';

        $perPage = $requestQuery['per_page'] ?? Arr::first(CarListHelper::getPerPageParams());

        $currentPage = $requestQuery['page'] ?? 1;

        $cars = app(CarInterface::class)->getCars(
            $requestQuery,
            [
                'with' => $with,
                'order_by' => $sortBy,
                'paginate' => [
                    'per_page' => $perPage ?: 10,
                    'current_paged' => $currentPage ?: 1,
                ],
            ],
        );

        $additional['total'] = $cars->total();

        if ($additional['total']) {
            $message = trans('plugins/car-manager::car-manager.src.total_items_found', [
                'total' => $cars->total(),
            ]);
        } else {
            $message = trans('plugins/car-manager::car-manager.src.no_results_found');
        }

        $additional['message'] = $message;

        $carsView = Theme::getThemeNamespace('views.car-manager.car-list.partials.car-items');

        if (! view()->exists($carsView)) {
            $carsView = 'plugins/car-manager::themes.includes.car-items';
        }

        $filtersData['cars'] = $cars;

        $filtersView = Theme::getThemeNamespace('views.car-manager.car-list.partials.filters');

        if (view()->exists($filtersView)) {
            $additional['filters_html'] = view(
                $filtersView,
                $filtersData
            )->render();
        }

        $viewData = [
            'cars' => $cars,
            'defaultLayout' => $request->input('layout', 'grid'),
            'layoutCol' => $request->input('layout_col', 3),
            'enableFilter' => $request->input('filter', 'no'),
            'cardStyle' => $request->input('card_style', theme_option('car_card_style', 'style-1')),
            'perPages' => CarListHelper::getPerPageParams(),
        ];

        return $this
            ->httpResponse()
            ->setData(view($carsView, $viewData)->render())
            ->setAdditional($additional)
            ->setMessage($message);
    }

    public function switchCurrency(Request $request, ?string $title = null)
    {
        if (empty($title)) {
            $title = $request->input('currency');
        }

        if (! $title) {
            return $this->httpResponse();
        }

        $currency = Currency::query()->where('title', $title)->first();

        if ($currency) {
            cms_currency()->setApplicationCurrency($currency);
        }

        $url = URL::previous();

        if (! $url || $url === URL::current()) {
            return $this
                ->httpResponse()
                ->setNextUrl(BaseHelper::getHomepageUrl());
        }

        if (Str::contains($url, ['min_price', 'max_price'])) {
            $url = preg_replace('/&min_price=[0-9]+/', '', $url);
            $url = preg_replace('/&max_price=[0-9]+/', '', $url);
        }

        return $this
            ->httpResponse()
            ->setNextUrl($url);
    }

    public function ajaxGetLocation(
        Request $request,
        BaseHttpResponse $response
    ) {
        if (! is_plugin_active('location')) {
            return $response->setData([[], 'total' => 0]);
        }

        $cityRepository = app()->make(CityInterface::class);
        $stateRepository = app()->make(StateInterface::class);
        $countryRepository = app()->make(CountryInterface::class);

        $request->validate([
            'k' => ['nullable', 'string'],
            'type' => ['required', 'string', 'in:state,city'],
        ]);

        $keyword = BaseHelper::stringify($request->query('k'));
        $limit = (int) theme_option('limit_results_on_car_location_filter', 10) ?: 1000;
        if ($request->input('type', 'state') === 'state') {
            $locations = $stateRepository->filters($keyword, $limit);

            $carsLocationAvailable = $stateRepository->getModel()::query()
                ->wherePublished()
                ->whereExists(function ($query): void {
                    $query->select('id')
                        ->from('cr_cars')
                        ->whereColumn('state_id', 'states.id');
                })
                ->pluck('id')
                ->all();
        } else {
            $locations = $cityRepository->filters($keyword, $limit);
            $locations->loadMissing('state');

            $carsLocationAvailable = $cityRepository->getModel()::query()
                ->whereExists(function ($query): void {
                    $query->select('id')
                        ->from('cr_cars')
                        ->whereColumn('city_id', 'cities.id');
                })
                ->wherePublished()
                ->pluck('id')
                ->all();
        }

        $countryIds = $countryRepository->getModel()::query()
            ->wherePublished()
            ->whereExists(function ($query): void {
                $query->select('id')
                    ->from('cr_cars')
                    ->whereColumn('country_id', 'countries.id')
                    ->whereNull('city_id')
                    ->whereNull('state_id');
            })
            ->where('name', 'like', '%' . $keyword . '%')
            ->pluck('id')
            ->all();

        $locations = $locations->whereIn('id', array_values(array_unique($carsLocationAvailable)));

        $locations = $locations->merge($countryRepository->getByWhereIn('id', $countryIds))->sort();

        return $response->setData([LocationResource::collection($locations), 'total' => $locations->count()]);
    }

    public function redirectToExternalBooking(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Car::class));

        abort_unless($slug, 404);

        $car = $slug->reference;

        abort_unless($car, 404);
        abort_unless(get_car_manager_setting('enable_off_site_booking', true), 404);
        abort_unless($car->hasExternalBookingUrl(), 404);

        return redirect()->away($car->external_booking_url);
    }

    public function getMake(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(CarMake::class));

        abort_unless($slug, 404);

        $carMake = $slug->reference;

        abort_if($carMake->status->getValue() !== BaseStatusEnum::PUBLISHED, 404);

        SeoHelper::setTitle($carMake->name);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.cars'), route('public.cars'))
            ->add($carMake->name, $carMake->url);

        // Merge car_makes filter into request so car-list shortcode picks it up
        request()->merge(['car_makes' => [$carMake->getKey()]]);

        return Theme::scope('car-manager.car-make', compact('carMake'), 'plugins/car-manager::themes.car-make')->render();
    }

    public function getType(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(CarType::class));

        abort_unless($slug, 404);

        $carType = $slug->reference;

        abort_if($carType->status->getValue() !== BaseStatusEnum::PUBLISHED, 404);

        SeoHelper::setTitle($carType->name);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.cars'), route('public.cars'))
            ->add($carType->name, $carType->url);

        // Merge car_type filter into request so car-list shortcode picks it up
        request()->merge(['car_types' => [$carType->getKey()]]);

        return Theme::scope('car-manager.car-type', compact('carType'), 'plugins/car-manager::themes.car-type')->render();
    }

    public function getTag(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(CarTag::class));

        abort_unless($slug, 404);

        $carTag = $slug->reference;

        abort_if($carTag->status->getValue() !== BaseStatusEnum::PUBLISHED, 404);

        SeoHelper::setTitle($carTag->name);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.home'), route('public.index'))
            ->add(trans('plugins/car-manager::car-manager.src.cars'), route('public.cars'))
            ->add($carTag->name, $carTag->url);

        // Merge tag filter into request so car-list shortcode picks it up
        request()->merge(['tags' => [$carTag->getKey()]]);

        return Theme::scope('car-manager.car-tag', compact('carTag'), 'plugins/car-manager::themes.car-tag')->render();
    }

    public function ajaxGetCarsMake(Request $request)
    {
        $requestQuery = CarListHelper::getCarFilters($request->input());

        $with = [
            'slugable',
            'transmission',
            'fuel',
            'city',
            'state',
            'country',
            'make',
        ];

        $sortBy = $requestQuery['sort_by'] ?? 'recently_added';

        $cars = app(CarInterface::class)->getCars(
            $requestQuery,
            [
                'with' => $with,
                'order_by' => $sortBy,
                'paginate' => [
                    'per_page' => $requestQuery['per_page'] ?? Arr::first(CarListHelper::getPerPageParams()),
                    'current_paged' => $requestQuery['page'] ?? 1,
                ],
            ],
        );

        $additional['total'] = $cars->total();

        if ($additional['total']) {
            $message = trans('plugins/car-manager::car-manager.src.total_items_found', [
                'total' => $cars->total(),
            ]);
        } else {
            $message = trans('plugins/car-manager::car-manager.src.no_results_found');
        }

        $additional['message'] = $message;

        $carsView = Theme::getThemeNamespace('views.car-manager.car-make');

        if (! view()->exists($carsView)) {
            $carsView = 'plugins/car-manager::themes.includes.car-items';
        }

        $carMakeIds = $request->input('car_makes', []);
        $carMakeId = is_array($carMakeIds) ? (int) Arr::first($carMakeIds) : (int) $carMakeIds;
        $carMake = CarMake::query()->findOrFail($carMakeId);

        return $this
            ->httpResponse()
            ->setData(view($carsView, compact('cars', 'carMake'))->render())
            ->setAdditional($additional)
            ->setMessage($message);
    }

    public function ajaxGetCombinedLocations(Request $request, StateRepository $stateRepository, CityRepository $cityRepository)
    {
        $keyword = BaseHelper::stringify($request->query('k'));
        $limit = (int) theme_option('limit_results_on_car_location_filter', 10) ?: 1000;

        // Get location plugin data (states/cities)
        $locations = collect();
        if (is_plugin_active('location')) {
            if ($request->input('type', 'state') === 'state') {
                $locations = $stateRepository->filters($keyword, $limit);
            } else {
                $locations = $cityRepository->filters($keyword, $limit);
                $locations->loadMissing('state');
            }
        }

        // Get booking locations data (using cities instead of addresses)
        $bookingLocations = collect();
        if (CarManagerHelper::isEnabledFilterCarsBy('addresses')) {
            $bookingLocations = City::query()
                ->wherePublished()
                ->withCount(['cars' => function ($query): void {
                    $query->active();
                }])
                ->when($keyword, function ($query) use ($keyword): void {
                    $query->where('name', 'LIKE', '%' . $keyword . '%');
                })
                ->latest('cars_count')
                ->latest()
                ->limit($limit)
                ->get();
        }

        return response()->json([
            'error' => false,
            'data' => [$locations],
            'booking_locations' => $bookingLocations,
            'total' => $locations->count() + $bookingLocations->count(),
        ]);
    }
}
