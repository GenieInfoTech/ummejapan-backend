<div class="price-ranges-wrapper">
    <p class="text-muted mb-3">{{ trans('plugins/car-manager::car-manager.price_ranges.helper_text') }}</p>

    <table class="table table-striped" id="price-ranges-table">
        <thead>
            <tr>
                <th>{{ trans('plugins/car-manager::car-manager.price_ranges.min_days') }}</th>
                <th>{{ trans('plugins/car-manager::car-manager.price_ranges.max_days') }}</th>
                <th>{{ trans('plugins/car-manager::car-manager.price_ranges.price_per_day') }}</th>
                <th class="text-center" width="80"></th>
            </tr>
        </thead>
        <tbody id="price-ranges-body">
            @forelse($priceRanges as $index => $range)
                <tr class="price-range-row">
                    <td>
                        <input type="number" name="price_ranges[{{ $index }}][min_days]" value="{{ $range->min_days }}" class="form-control" min="1" required placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.min_days') }}">
                    </td>
                    <td>
                        <input type="number" name="price_ranges[{{ $index }}][max_days]" value="{{ $range->max_days }}" class="form-control" min="1" placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.max_days') }}">
                    </td>
                    <td>
                        <input type="number" name="price_ranges[{{ $index }}][price_per_day]" value="{{ $range->price_per_day }}" class="form-control" min="0" step="0.01" required placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.price_per_day') }}">
                    </td>
                    <td class="text-center" style="vertical-align: middle">
                        <button type="button" class="btn btn-danger btn-icon btn-sm btn-remove-price-range">
                            <x-core::icon name="ti ti-trash" />
                        </button>
                    </td>
                </tr>
            @empty
                <tr class="no-ranges-row">
                    <td colspan="4" class="text-center text-muted">{{ trans('plugins/car-manager::car-manager.price_ranges.no_ranges') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-add-price-range">
        <x-core::icon name="ti ti-plus" /> {{ trans('plugins/car-manager::car-manager.price_ranges.add_range') }}
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let rangeIndex = {{ count($priceRanges) }};

        document.getElementById('btn-add-price-range').addEventListener('click', function () {
            const noRangesRow = document.querySelector('.no-ranges-row');
            if (noRangesRow) noRangesRow.remove();

            const tbody = document.getElementById('price-ranges-body');
            const row = document.createElement('tr');
            row.className = 'price-range-row';
            row.innerHTML = `
                <td><input type="number" name="price_ranges[${rangeIndex}][min_days]" class="form-control" min="1" required placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.min_days') }}"></td>
                <td><input type="number" name="price_ranges[${rangeIndex}][max_days]" class="form-control" min="1" placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.max_days') }}"></td>
                <td><input type="number" name="price_ranges[${rangeIndex}][price_per_day]" class="form-control" min="0" step="0.01" required placeholder="{{ trans('plugins/car-manager::car-manager.price_ranges.placeholders.price_per_day') }}"></td>
                <td class="text-center" style="vertical-align: middle"><button type="button" class="btn btn-danger btn-icon btn-sm btn-remove-price-range"><x-core::icon name="ti ti-trash" /></button></td>
            `;
            tbody.appendChild(row);
            rangeIndex++;
        });

        document.getElementById('price-ranges-table').addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-remove-price-range');
            if (btn) {
                btn.closest('tr').remove();
                if (document.querySelectorAll('.price-range-row').length === 0) {
                    const tbody = document.getElementById('price-ranges-body');
                    const row = document.createElement('tr');
                    row.className = 'no-ranges-row';
                    row.innerHTML = '<td colspan="4" class="text-center text-muted">{{ trans('plugins/car-manager::car-manager.price_ranges.no_ranges') }}</td>';
                    tbody.appendChild(row);
                }
            }
        });
    });
</script>
