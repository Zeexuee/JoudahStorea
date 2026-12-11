@php
    $categoryTitle = $category->name ?: 'Oud';
    $categoryDescription = $category->description ?: 'Kesederhanaan murni. Wewangian kayu gaharu pilihan yang elegan, hangat, dan esensial.';
    $products = $category->products;
@endphp

<x-layouts.app title="{{ $categoryTitle }} - Joudah Store" description="{{ $categoryDescription }}">
    <style>
        @media (max-width: 768px) {
            .category-products {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 12px !important;
            }

            .category-products a {
                width: 100%;
            }

            .category-products h3 {
                font-size: 14px !important;
                line-height: 1.3 !important;
                margin-bottom: 2px !important;
            }

            .category-products .product-price {
                font-size: 12px !important;
            }

            .category-products .product-img-wrapper {
                aspect-ratio: 4/5;
                margin-bottom: 10px !important;
            }
        }
    </style>

    <div class="bg-white min-h-screen">
        <!-- Navbar Spacer -->
        <div class="h-20 md:h-24"></div>

        <!-- HERO SECTION (Full Width Light Glass) -->
        <section class="relative w-full overflow-hidden bg-gray-50 border-y border-gray-200">
            <!-- Background Decoration -->
            <div class="absolute -right-20 -top-20 w-80 h-80 bg-gray-200 rounded-full blur-3xl opacity-50"></div>
            <div class="absolute -left-20 -bottom-20 w-80 h-80 bg-gray-300 rounded-full blur-3xl opacity-50"></div>

            <div class="relative z-10 w-full bg-white/50 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-14 sm:py-20 text-center">
                <div class="max-w-3xl mx-auto">
                    <span class="text-gray-500 font-medium uppercase tracking-[0.3em] text-[10px] sm:text-xs mb-3 block">
                        The Collection
                    </span>
                    <h1 class="text-3xl sm:text-5xl md:text-6xl font-light text-gray-900 tracking-tight mb-4 sm:mb-6">
                        {{ $categoryTitle }}
                    </h1>
                    <p class="text-gray-600 text-sm sm:text-base leading-relaxed font-light max-w-2xl mx-auto mb-7 sm:mb-9">
                        {{ $categoryDescription }}
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <a href="#oud-collection" class="inline-block bg-gray-900 hover:bg-gray-800 text-white text-[11px] sm:text-xs font-medium uppercase tracking-widest px-7 py-3 sm:px-8 sm:py-3.5 rounded-full transition shadow-sm">
                            Lihat Koleksi
                        </a>
                        <a href="https://wa.me/6287796715916?text=Halo Joudah Store, Saya ingin bertanya tentang produk Oud Joudah" target="_blank" rel="noopener noreferrer" class="inline-block bg-white hover:bg-gray-50 text-gray-900 border border-gray-300 text-[11px] sm:text-xs font-medium uppercase tracking-widest px-7 py-3 sm:px-8 sm:py-3.5 rounded-full transition">
                            Hubungi Kami
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- PRODUCT GRID SECTION -->
        <section id="oud-collection" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-20 scroll-mt-24">
            <!-- Section Header & Sort Toolbar -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-12 border-b border-gray-200 pb-4">
                <div>
                    <span class="text-[10px] uppercase tracking-[0.25em] text-gray-500 block mb-1">Katalog</span>
                    <h2 class="text-xl sm:text-3xl font-light text-gray-900 tracking-tight">Koleksi Produk</h2>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-4">
                    <span class="text-[11px] sm:text-xs uppercase tracking-widest text-gray-500 font-medium shrink-0">
                        {{ $products->count() }} Produk
                    </span>

                    @if($products->count() > 1)
                        <select
                            id="oud-sort"
                            aria-label="Urutkan produk"
                            class="rounded-full border border-gray-200 bg-gray-50/80 focus:bg-white px-4 py-2 text-xs text-gray-800 outline-none focus:border-gray-900 transition cursor-pointer"
                        >
                            <option value="default">Urutkan: Default</option>
                            <option value="price-asc">Harga: Terendah</option>
                            <option value="price-desc">Harga: Tertinggi</option>
                            <option value="name-asc">Nama: A - Z</option>
                        </select>
                    @endif
                </div>
            </div>

            <!-- Grid (2 Columns on Mobile, 3 Columns on Desktop) -->
            @if($products->count() > 0)
                <div id="oud-product-grid" class="category-products grid grid-cols-2 md:grid-cols-3 gap-4 sm:gap-8">
                    @foreach($products as $index => $product)
                        @php
                            $imagePath = $product->images[0] ?? null;
                            $hasProductImage = false;
                            $src = null;

                            if ($imagePath) {
                                if (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])) {
                                    $hasProductImage = true;
                                    $src = $imagePath;
                                } elseif (\Illuminate\Support\Str::startsWith($imagePath, 'images/') && file_exists(public_path($imagePath))) {
                                    $hasProductImage = true;
                                    $src = asset($imagePath);
                                } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($imagePath)) {
                                    $hasProductImage = true;
                                    $src = asset('storage/' . $imagePath);
                                }
                            }

                            $effectivePrice = $product->has_discount ? $product->price_after_discount : $product->price;
                        @endphp
                        <a
                            href="{{ route('product.detail', $product->slug) }}"
                            class="group flex flex-col cursor-pointer"
                            data-product-card
                            data-order="{{ $index }}"
                            data-price="{{ (int) $effectivePrice }}"
                            data-name="{{ strtolower($product->name) }}"
                        >
                            <div class="product-img-wrapper relative bg-gray-50 aspect-[4/5] overflow-hidden mb-3 sm:mb-4 rounded-xl border border-gray-200/80">
                                @if($product->has_discount)
                                    <div class="absolute top-3 left-3 z-10 bg-gray-900 text-white text-[9px] sm:text-[10px] font-medium tracking-widest px-2.5 py-1 rounded-full shadow-xs">
                                        -{{ $product->discount_percent }}%
                                    </div>
                                @endif

                                @if($hasProductImage)
                                    <img
                                        src="{{ $src }}"
                                        alt="{{ $product->name }}"
                                        class="w-full h-full object-cover object-center transform group-hover:scale-105 transition duration-700 ease-out"
                                    >
                                @else
                                    <div class="w-full h-full bg-[#faf9f6] flex flex-col items-center justify-center text-center p-4 sm:p-6">
                                        <span class="text-[9px] sm:text-[10px] uppercase tracking-[0.25em] text-gray-400 mb-1.5">{{ $categoryTitle }}</span>
                                        <span class="font-light text-sm sm:text-lg text-gray-700 leading-snug">{{ $product->name }}</span>
                                    </div>
                                @endif

                                <!-- Glassmorphism Overlay on Hover -->
                                <div class="hidden sm:flex absolute inset-0 bg-black/0 group-hover:bg-black/5 transition-all duration-500 items-center justify-center opacity-0 group-hover:opacity-100">
                                    <span class="bg-white/85 backdrop-blur-md border border-white/60 text-gray-900 px-6 py-2 text-xs uppercase tracking-widest font-medium shadow-sm transform translate-y-3 group-hover:translate-y-0 transition duration-500 rounded-full">
                                        Detail
                                    </span>
                                </div>
                            </div>

                            <span class="text-[9px] sm:text-[10px] font-medium uppercase tracking-[0.2em] text-gray-500 mb-1 block">
                                Oud Series
                            </span>
                            <h3 class="font-light text-sm sm:text-lg text-gray-900 mb-1.5 group-hover:text-gray-600 transition line-clamp-1">
                                {{ $product->name }}
                            </h3>

                            @if($product->has_discount)
                                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                    <p class="product-price font-light text-gray-400 text-[10px] sm:text-xs line-through">
                                        {{ Number::currency($product->price, 'IDR') }}
                                    </p>
                                    <p class="product-price font-medium text-gray-900 text-xs sm:text-sm">
                                        {{ Number::currency($product->price_after_discount, 'IDR') }}
                                        <span class="font-light text-gray-500 text-[10px] sm:text-xs">/ {{ $product->unit_label }}</span>
                                    </p>
                                </div>
                            @else
                                <p class="product-price font-medium text-gray-900 text-xs sm:text-sm">
                                    {{ Number::currency($product->price, 'IDR') }}
                                    <span class="font-light text-gray-500 text-[10px] sm:text-xs">/ {{ $product->unit_label }}</span>
                                </p>
                            @endif
                        </a>
                    @endforeach
                </div>
            @else
                <div class="text-center py-16 sm:py-24 bg-[#faf9f6] border border-gray-200/80 rounded-2xl">
                    <p class="text-gray-500 font-light text-sm sm:text-lg">Koleksi Oud saat ini belum tersedia.</p>
                </div>
            @endif

            <!-- GLASSMORPHISM BANNER -->
            <div class="mt-14 sm:mt-24 relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gray-50 border border-gray-200">
                <!-- Background Decoration -->
                <div class="absolute -right-20 -top-20 w-64 h-64 bg-gray-200 rounded-full blur-3xl opacity-50"></div>
                <div class="absolute -left-20 -bottom-20 w-64 h-64 bg-gray-300 rounded-full blur-3xl opacity-50"></div>

                <div class="relative z-10 p-8 sm:p-16 flex flex-col items-center text-center bg-white/40 backdrop-blur-xl">
                    <span class="text-gray-500 font-medium uppercase tracking-[0.3em] text-[10px] sm:text-xs mb-3 block">Joudah Exclusives</span>
                    <h3 class="text-2xl sm:text-4xl font-light mb-4 text-gray-900 tracking-tight">Elegansi Tak Lekang Waktu</h3>
                    <p class="text-gray-600 text-xs sm:text-base leading-relaxed font-light mb-8 max-w-2xl">
                        Sebuah dedikasi untuk esensi murni. Koleksi kami merangkum kemewahan yang tenang dengan detail yang sederhana namun memikat.
                    </p>
                    <a href="https://wa.me/6287796715916?text=Halo Joudah Store, Saya ingin bertanya tentang produk Oud Joudah" class="inline-block bg-white hover:bg-gray-50 text-gray-900 border border-gray-300 text-[11px] sm:text-xs font-medium uppercase tracking-widest px-8 py-3 sm:px-10 sm:py-4 rounded-full transition shadow-sm hover:shadow-md">
                        Hubungi Kami
                    </a>
                </div>
            </div>
        </section>
    </div>

    <x-footer />

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if($products->isNotEmpty())
                window.JoudahAnalytics?.track('view_item_list', @json(app(\App\Services\GoogleAnalyticsService::class)->buildViewItemListPayload($products, $categoryTitle, $category->slug)));
                @endif

                const sortSelect = document.getElementById('oud-sort');
                const grid = document.getElementById('oud-product-grid');

                if (!sortSelect || !grid) {
                    return;
                }

                sortSelect.addEventListener('change', function () {
                    const cards = Array.from(grid.querySelectorAll('[data-product-card]'));
                    const mode = this.value;

                    cards.sort((a, b) => {
                        if (mode === 'price-asc') {
                            return Number(a.dataset.price) - Number(b.dataset.price);
                        }
                        if (mode === 'price-desc') {
                            return Number(b.dataset.price) - Number(a.dataset.price);
                        }
                        if (mode === 'name-asc') {
                            return a.dataset.name.localeCompare(b.dataset.name);
                        }
                        return Number(a.dataset.order) - Number(b.dataset.order);
                    });

                    cards.forEach((card) => grid.appendChild(card));
                });
            });
        </script>
    @endpush
</x-layouts.app>
