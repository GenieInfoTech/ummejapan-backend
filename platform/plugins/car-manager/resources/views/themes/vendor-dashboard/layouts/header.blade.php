{!! SeoHelper::render() !!}

@include(CarManagerHelper::viewPath('vendor-dashboard.layouts.header-meta'))

<link
    href="{{ asset('vendor/core/plugins/car-manager/fonts/linearicons/linearicons.css') }}?v={{ CarManagerHelper::getAssetVersion() }}"
    rel="stylesheet"
>
<link
    href="{{ asset('vendor/core/plugins/car-manager/css/dashboard.css') }}?v={{ CarManagerHelper::getAssetVersion() }}"
    rel="stylesheet"
>

@if (session('locale_direction', 'ltr') == 'rtl')
    <link href="{{ asset('vendor/core/core/base/css/core.rtl.css') }}" rel="stylesheet">

    <link
        href="{{ asset('vendor/core/plugins/car-manager/css/dashboard-rtl.css') }}?v={{ CarManagerHelper::getAssetVersion() }}"
        rel="stylesheet"
    >
@endif

@if (File::exists($styleIntegration = Theme::getStyleIntegrationPath()))
    {!! Html::style(Theme::asset()->url('css/style.integration.css?v=' . filectime($styleIntegration))) !!}
@endif
