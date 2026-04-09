<div class="form-rating-stars">
    @for ($i = 5; $i >= 1; $i--)
        <input
            class="btn-check"
            id="rating-star-{{ $i }}"
            name="star"
            type="radio"
            value="{{ $i }}"
        >
        <label for="rating-star-{{ $i }}" title="{{ $i }} stars">
            {{-- Outline star (default) --}}
            <svg class="star-outline" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17.75l-6.172 3.245l1.179 -6.873l-5 -4.867l6.9 -1l3.086 -6.253l3.086 6.253l6.9 1l-5 4.867l1.179 6.873z"/></svg>
            {{-- Filled star (selected/hover) --}}
            <svg class="star-filled" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M8.243 7.34l-6.38 .925a.5.5 0 0 0 -.278 .854l4.617 4.5l-1.09 6.355a.5.5 0 0 0 .726 .527l5.7 -2.997l5.7 2.997a.5.5 0 0 0 .726 -.527l-1.09 -6.355l4.617 -4.5a.5.5 0 0 0 -.278 -.854l-6.38 -.925l-2.852 -5.78a.5.5 0 0 0 -.896 0l-2.852 5.78z"/></svg>
        </label>
    @endfor
</div>
