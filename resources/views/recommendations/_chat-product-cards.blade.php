@if($message->productCards?->isNotEmpty())
    <div class="chat-product-cards" role="list" aria-label="{{ $message->product_cards_are_alternatives ? 'Closest active catalog alternatives' : 'Active catalog matches' }}">
        @foreach($message->productCards as $product)
            <article class="chat-product-card" role="listitem">
                @if($message->product_cards_are_alternatives)
                    <span class="chat-product-card-label">Closest alternative · not an exact match</span>
                @endif
                <a class="chat-product-card-image" href="{{ route('catalog.show', $product) }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $product->image_url }}" alt="" data-image-fallback="{{ asset('images/furniture/default.svg') }}">
                </a>
                <div class="chat-product-card-content">
                    <span class="chat-product-category">{{ $product->category }}</span>
                    <h3>{{ $product->name }}</h3>
                    <strong class="chat-product-price">PHP {{ number_format((float) $product->price, 2) }}</strong>
                    <p>{{ $product->wood_type ?: 'Wood not specified' }} · {{ $product->varnish_finish ?: 'Finish not specified' }}</p>
                    <small>{{ number_format((float) $product->width_cm, 1) }} × {{ number_format((float) $product->depth_cm, 1) }} × {{ number_format((float) $product->height_cm, 1) }} cm{{ $product->dimensions_estimated ? ' · estimated dimensions' : '' }}</small>
                    <div class="chat-product-card-actions">
                        <a class="chat-product-details" href="{{ route('catalog.show', $product) }}">View details</a>
                        <a class="chat-product-reserve" href="{{ route('catalog.show', ['furnitureProduct' => $product, 'reserve' => 1]) }}">Request reservation</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
