@php
    Theme::set('pageTitle', $carTag->name);
@endphp

{!! do_shortcode('[car-list enable_filter="yes" default_layout="grid"][/car-list]') !!}
