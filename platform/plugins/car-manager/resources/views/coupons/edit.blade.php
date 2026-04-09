@extends(BaseHelper::getAdminMasterLayoutTemplate())

@push('header')
    @include('plugins/car-manager::coupons.partials.trans')
    @include('plugins/car-manager::coupons.partials.enums')

    {!! JsValidator::formRequest(\Botble\CarManager\Http\Requests\CouponRequest::class) !!}
@endpush

@section('content')
    <x-core::form>
        <coupon-component
            currency="{{ get_application_currency()->symbol }}"
            :coupon="{{ $coupon }}"
        ></coupon-component>
    </x-core::form>
@stop
