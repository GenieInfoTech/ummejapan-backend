@extends(BaseHelper::getAdminMasterLayoutTemplate())

@push('header')
    @include('plugins/car-manager::coupons.partials.trans')
    @include('plugins/car-manager::coupons.partials.enums')
@endpush

@section('content')
    <x-core::form>
        <coupon-component
            currency="{{ get_application_currency()->symbol }}"
        ></coupon-component>
    </x-core::form>
@stop

@push('footer')
    {!! $jsValidation !!}
@endpush
