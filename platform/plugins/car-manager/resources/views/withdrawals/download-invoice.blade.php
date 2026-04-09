<x-core::button
    tag="a"
    href="{{ route('car-manager.withdrawal.invoice', $withdrawal->getKey()) }}?type=print"
    target="_blank"
    icon="ti ti-printer"
>
    {{ trans('plugins/car-manager::withdrawal.print_invoice') }}
</x-core::button>
<x-core::button
    tag="a"
    :href="route('car-manager.withdrawal.invoice', $withdrawal->getKey())"
    target="_blank"
    icon="ti ti-download"
>
    {{ trans('plugins/car-manager::withdrawal.download_invoice') }}
</x-core::button>
