<script>
    'use strict';

    window.trans = window.trans || {};

    window.trans.coupon = {
        create_coupon_code: '{{ trans('plugins/car-manager::coupon.create_coupon_code') }}',
        enter_coupon_code: '{{ trans('plugins/car-manager::coupon.enter_coupon_code') }}',
        generate_coupon_code: '{{ trans('plugins/car-manager::coupon.generate_coupon_code') }}',
        coupon_type: '{{ trans('plugins/car-manager::coupon.coupon_type') }}',
        percentage_coupon: '{{ trans('plugins/car-manager::coupon.percentage_coupon') }}',
        value: '{{ trans('plugins/car-manager::coupon.value') }}',
        value_placeholder: '{{ trans('plugins/car-manager::coupon.value_placeholder') }}',
        unlimited_coupon: '{{ trans('plugins/car-manager::coupon.unlimited_coupon') }}',
        enter_number: '{{ trans('plugins/car-manager::coupon.enter_number') }}',
        time: '{{ trans('plugins/car-manager::coupon.time') }}',
        expires_date: '{{ trans('plugins/car-manager::coupon.expires_date') }}',
        expires_time: '{{ trans('plugins/car-manager::coupon.expires_time') }}',
        never_expired: '{{ trans('plugins/car-manager::coupon.never_expired') }}',
        save: '{{ trans('plugins/car-manager::coupon.save') }}',
        name: '{{ trans('plugins/car-manager::coupon.name') }}',
    }

    $(document).ready(function() {
        $(document).on('click', 'body', function(e) {
            let container = $('.box-search-advance');

            if (!container.is(e.target) && container.has(e.target).length === 0) {
                container.find('.panel').addClass('hidden');
            }
        });
    });
</script>
