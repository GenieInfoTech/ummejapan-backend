@php
    Theme::set('pageTitle', $carMake->name);
@endphp

{!! do_shortcode('[car-list enable_filter="yes" default_layout="grid"][/car-list]') !!}
