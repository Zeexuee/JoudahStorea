@props([
    'category',
    'variant' => 'portrait',
    'centered' => false,
])

@if($category && $category->products->isNotEmpty())
    @php
        $isSquare = $variant === 'square';
        $cardWidthClass = $isSquare ? 'w-72' : 'w-56 text-center';
        $aspectClass = $isSquare ? 'aspect-square mb-6' : 'aspect-[3/4] mb-4 rounded-lg';
    @endphp

    <div class="mb-28 md:mb-36 slider-container relative group">
        @if($centered)
            <div class="text-center mb-12 px-4">
                <h3 class="text-3xl font-serif text-gray-900 mb-2">{{ $category->name }}</h3>
                @if($category->description)
                    <p class="text-gray-500 font-light max-w-2xl mx-auto mb-4">{{ $category->description }}</p>
                @endif
                <a href="{{ route('category.show', $category->slug) }}"
                    class="inline-block text-xs uppercase tracking-widest border-b border-gray-900 pb-1 hover:text-amber-600 hover:border-amber-600 transition">
                    Lihat Semua {{ $category->name }}
                </a>
            </div>
        @else
            <div class="border-t border-gray-100 pt-10 mb-12 flex flex-wrap justify-between items-end gap-4 px-2">
                <div>
                    <h3 class="text-2xl md:text-3xl font-serif text-gray-900">{{ $category->name }}</h3>
                    @if($category->description)
                        <p class="text-gray-500 font-light text-sm mt-2 max-w-xl">{{ $category->description }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-5">
                    <span class="hidden sm:inline text-sm text-gray-400">Swipe to Explore</span>
                    <a href="{{ route('category.show', $category->slug) }}"
                        class="text-xs uppercase tracking-widest border-b border-gray-900 pb-1 hover:text-amber-600 hover:border-amber-600 transition">
                        Lihat Semua
                    </a>
                </div>
            </div>
        @endif

        <button type="button" class="slider-btn prev-btn" aria-label="Produk sebelumnya">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>
        <button type="button" class="slider-btn next-btn" aria-label="Produk berikutnya">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>

        <div class="slider-scroll flex overflow-x-auto gap-6 md:gap-8 pb-8 scrollbar-hide px-4 md:px-2">
            @foreach($category->products as $product)
                <div class="shrink-0 {{ $cardWidthClass }} group/card cursor-pointer">
                    <a href="{{ route('product.detail', $product->slug) }}" class="block">
                        <div class="relative {{ $aspectClass }} bg-gray-50 overflow-hidden">
                            @if($product->has_discount)
                                <div class="absolute top-3 left-3 z-10 bg-amber-600 text-white text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 shadow-sm">
                                    -{{ $product->discount_percent }}%
                                </div>
                            @endif

                            @if($product->main_image_url)
                                <img src="{{ $product->main_image_url }}"
                                    alt="{{ $product->name }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover object-center transform group-hover/card:scale-105 transition duration-500">
                            @else
                                <div class="w-full h-full bg-[#faf9f6] border border-gray-200/80 flex flex-col items-center justify-center text-center p-4">
                                    <span class="text-[10px] uppercase tracking-[0.2em] text-gray-400 mb-1.5">{{ $category->name }}</span>
                                    <span class="font-serif text-base text-gray-700 leading-snug">{{ $product->name }}</span>
                                </div>
                            @endif
                        </div>
                        <h4 class="font-serif text-gray-900 text-lg mb-1 group-hover/card:text-amber-700 transition">
                            {{ $product->name }}
                        </h4>
                        <div class="{{ $centered ? 'flex justify-center' : '' }}">
                            <x-catalog-product-price :product="$product" />
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif
