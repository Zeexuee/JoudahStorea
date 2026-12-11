@props(['product'])

@if($product->has_discount)
    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
        <span class="text-xs text-gray-400 line-through">
            {{ Number::currency($product->price, 'IDR') }}
        </span>
        <span class="font-semibold text-amber-700 text-sm md:text-base">
            {{ Number::currency($product->price_after_discount, 'IDR') }}
            @if($product->is_per_gram)
                <span class="font-normal text-gray-500 text-xs">/ {{ $product->unit_label }}</span>
            @endif
        </span>
    </div>
@else
    <p class="font-medium text-gray-900 text-sm md:text-base">
        {{ Number::currency($product->price, 'IDR') }}
        @if($product->is_per_gram)
            <span class="font-normal text-gray-500 text-xs">/ {{ $product->unit_label }}</span>
        @endif
    </p>
@endif
