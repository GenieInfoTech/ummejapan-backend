<div class="list-reviews">
    @foreach($reviews as $review)
        <div class="item-review">
            <div class="head-review">
                @if($customer = $review->customer)
                    <div class="author-review">
                        {{ RvMedia::image($customer->avatar_url, $customer->name, 'thumb') }}

                        <div class="author-info">
                            <p class="text-lg-bold">
                                {{ $customer->name }}
                                {!! $customer->badge !!}
                            </p>
                            <p class="text-sm-medium neutral-500">{{ Theme::formatDate($review->created_at) }}</p>
                        </div>
                    </div>
                @endif

                <div class="rate-review">
                    @include(CarManagerHelper::viewPath('reviews.includes.rating-star'), ['avg' => $review->star])
                </div>
            </div>
            <div class="content-review">
                <p class="text-sm-medium neutral-800">{!! BaseHelper::clean($review->content) !!}</p>
            </div>
        </div>
    @endforeach

</div>
