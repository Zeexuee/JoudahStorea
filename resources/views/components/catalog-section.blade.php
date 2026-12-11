@props(['categories'])

@php
    $featuredSlugs = ['j-scent', 'j-skin', 'bukhur'];
    $otherCategories = collect($categories)->reject(function ($category, $slug) use ($featuredSlugs) {
        return in_array($slug, $featuredSlugs, true) || $category->products->isEmpty();
    });
@endphp

<section id="catalog" class="pt-24 pb-8 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Section Header -->
        <div class="text-center mb-16">
            <span class="text-amber-600 uppercase tracking-[0.2em] text-xs font-bold mb-3 block">Discover Joudah</span>
            <h2 class="text-4xl md:text-6xl font-serif text-gray-900 mb-6 tracking-tight">The Collection</h2>
            <div class="w-12 h-0.5 bg-gray-900 mx-auto"></div>
        </div>

        <style>
            .scrollbar-hide::-webkit-scrollbar {
                display: none;
            }

            .scrollbar-hide {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }

            .slider-btn {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                z-index: 10;
                background: white;
                border: 1px solid #f3f4f6;
                width: 44px;
                height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                opacity: 0;
            }

            .group:hover .slider-btn {
                opacity: 1;
            }

            .slider-btn:hover {
                background: #1a1a1a;
                color: white;
                border-color: #1a1a1a;
            }

            .prev-btn {
                left: -22px;
            }

            .next-btn {
                right: -22px;
            }

            .slider-scroll {
                cursor: grab;
                user-select: none;
                -webkit-overflow-scrolling: touch;
                scroll-behavior: smooth;
            }

            .slider-scroll.dragging {
                cursor: grabbing;
                scroll-behavior: auto;
            }

            .slider-scroll::-webkit-scrollbar {
                display: none;
            }

            @media (max-width: 768px) {
                .j-scent-section .slider-scroll {
                    padding: 0 16px;
                    gap: 12px;
                    margin: 0 -16px;
                }

                .j-scent-section .slider-scroll a {
                    width: 220px !important;
                }

                .j-scent-section .slider-scroll a h4 {
                    font-size: 16px;
                }

                .j-scent-section .slider-scroll a span,
                .j-scent-section .slider-scroll a p {
                    font-size: 12px;
                }
            }
        </style>

        <!-- 1. FEATURED: J Scent (Grid Layout on Desktop, Horizontal Scroll on Mobile) -->
        @if(($category = $categories['j-scent'] ?? null) && $category->products->isNotEmpty())
            <div class="mb-28 md:mb-36 j-scent-section">
                <div class="flex flex-col items-center justify-center text-center md:flex-row md:items-end md:justify-between md:text-left mb-12 px-4 md:px-0">
                    <div class="max-w-xl">
                        <h3 class="text-3xl font-serif text-gray-900 mb-4">{{ $category->name }}</h3>
                        <p class="text-gray-500 font-light leading-relaxed">{{ $category->description }}</p>
                    </div>
                    <a href="{{ route('category.show', 'j-scent') }}"
                        class="mt-4 md:mt-0 inline-block text-sm uppercase tracking-widest border-b border-gray-900 pb-1 hover:text-amber-600 hover:border-amber-600 transition">
                        Lihat Semua J Scent
                    </a>
                </div>

                <div class="slider-scroll flex md:grid md:grid-cols-3 gap-y-16 gap-x-8 pb-8 scrollbar-hide md:pb-0 md:gap-8 overflow-x-auto md:overflow-x-visible">
                    @foreach($category->products->take(3) as $product)
                        <a href="{{ route('product.detail', $product->slug) }}"
                            class="group cursor-pointer block shrink-0 w-56 md:w-auto md:shrink-0">
                            <div class="relative bg-gray-50 aspect-[4/5] overflow-hidden mb-6">
                                @if($product->main_image_url)
                                    <img src="{{ $product->main_image_url }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover object-center transform group-hover:scale-105 transition duration-700 ease-out">
                                @else
                                    <div class="w-full h-full bg-[#faf9f6] border border-gray-200/80 flex flex-col items-center justify-center text-center p-6">
                                        <span class="text-[10px] uppercase tracking-[0.25em] text-gray-400 mb-2">{{ $category->name }}</span>
                                        <span class="font-serif text-xl text-gray-700 leading-snug">{{ $product->name }}</span>
                                    </div>
                                @endif

                                @if($product->has_discount || $product->is_featured)
                                    <div class="absolute top-4 left-4 z-10 flex flex-col items-start gap-1.5">
                                        @if($product->has_discount)
                                            <span class="bg-amber-600 text-white px-2.5 py-1 text-[10px] uppercase tracking-widest font-bold shadow-sm">
                                                -{{ $product->discount_percent }}%
                                            </span>
                                        @endif
                                        @if($product->is_featured)
                                            <span class="bg-white/90 backdrop-blur-sm px-3 py-1 text-[10px] uppercase tracking-widest font-bold text-gray-900">
                                                Featured
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <h4 class="font-serif text-xl text-gray-900 mb-1 group-hover:text-amber-700 transition">{{ $product->name }}</h4>
                            <span class="text-sm text-gray-500 mb-2 block">{{ $category->name }}</span>
                            <x-catalog-product-price :product="$product" />
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 2. COLLECTION: J Skin (Square Slider) -->
        @if($category = $categories['j-skin'] ?? null)
            <x-product-slider-section :category="$category" variant="square" />
        @endif

        <!-- 3. COLLECTION: Bukhur (Portrait Slider) -->
        @if($category = $categories['bukhur'] ?? null)
            <x-product-slider-section :category="$category" variant="portrait" :centered="true" />
        @endif

        <!-- 4. OTHER ACTIVE CATEGORIES (Oud, Linen, Mobil, etc.) -->
        @foreach($otherCategories as $category)
            <x-product-slider-section :category="$category" variant="portrait" />
        @endforeach
    </div>
</section>
