<script>
    'use strict';

    window.enums = window.enums || {};

    window.enums.coupon = {
        types: {!! json_encode(\Botble\CarManager\Enums\CouponTypeEnum::labels()) !!},
    }
</script>
