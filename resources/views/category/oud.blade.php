<x-layouts.app title="Oud Collection - Joudah Store" description="Koleksi wewangian kayu gaharu murni pilihan dari Joudah Store.">
    <style>
        /* Mobile Responsive Optimizations for Oud Page */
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
                line-height: 1.25 !important;
                margin-bottom: 2px !important;
            }

            .category-products p {
                font-size: 12px !important;
            }

            .category-products .product-img-wrapper {
                aspect-ratio: 4/5;
                margin-bottom: 8px !important;
            }

            .mobile-value-bar {
                padding-top: 12px !important;
                padding-bottom: 12px !important;
            }
        }
    </style>

    <div class="bg-white min-h-screen">
        <!-- Navbar Spacer -->
        <div class="h-16 md:h-24"></div>

        <!-- HERO SECTION -->
        <div class="relative w-full h-[35vh] sm:h-[45vh] min-h-[350px] sm:min-h-[450px] flex items-center justify-center overflow-hidden bg-black">
            <!-- Hero Image -->
            <img src="{{ asset($category->hero_image ? (Str::startsWith($category->hero_image, 'images/') ? $category->hero_image : 'storage/' . $category->hero_image) : 'images/catalog/oud_hero.png') }}" 
                 alt="Oud Collection" 
                 class="absolute inset-0 w-full h-full object-cover object-center grayscale opacity-80">
            
            <div class="absolute inset-0 bg-black/40"></div>

            <!-- Hero Content (Glassmorphism) -->
            <div class="relative z-10 text-center px-6 sm:px-10 py-8 sm:py-12 max-w-3xl mx-auto rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 shadow-[0_8px_32px_0_rgba(0,0,0,0.3)]">
                <span class="inline-block text-[10px] sm:text-xs font-medium tracking-[0.3em] uppercase mb-3 sm:mb-5 text-gray-200">
                    The Collection
                </span>
                <h1 class="text-3xl sm:text-5xl md:text-6xl font-sans font-extralight mb-4 sm:mb-6 tracking-tight text-white">
                    Oud
                </h1>
                <p class="text-xs sm:text-base font-light text-gray-300 max-w-xl mx-auto leading-relaxed">
                    Kesederhanaan murni. Wewangian elegan dan esensial.
                </p>
            </div>
        </div>

        <!-- PRODUCT GRID SECTION -->
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-24">
            
            <!-- Section Header -->
            <div class="flex justify-between items-end mb-8 sm:mb-14 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-xl sm:text-3xl font-light text-gray-900 tracking-tight">Koleksi Produk</h2>
                </div>
                <span class="text-[10px] sm:text-xs uppercase tracking-widest text-gray-500 font-medium pb-1 shrink-0">
                    {{ $category->products->count() }} Produk
                </span>
            </div>

            <!-- Grid (2 Columns on Mobile, 3 Columns on Desktop) -->
            <div class="category-products grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-8">
                @foreach($category->products as $product)
                    <a href="{{ route('product.detail', $product->slug) }}" class="group block cursor-pointer">
                        <div class="product-img-wrapper relative bg-gray-50 aspect-[4/5] overflow-hidden mb-2 sm:mb-5 rounded-lg border border-gray-100 shadow-sm">
                            @if($product->has_discount)
                                <div class="absolute top-3 left-3 z-10 bg-black text-white text-[9px] sm:text-[10px] font-medium tracking-widest px-2 py-1 backdrop-blur-md bg-black/70 border border-white/20 shadow-sm rounded-sm">
                                    -{{ $product->discount_percent }}%
                                </div>
                            @endif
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
                            @endphp
                            @if($hasProductImage)
                                <img src="{{ $src }}" alt="{{ $product->name }}" class="w-full h-full object-cover object-center transform group-hover:scale-105 transition duration-700 ease-out grayscale-[0.3] group-hover:grayscale-0">
                            @else
                                <div class="w-full h-full bg-[#faf9f6] flex flex-col items-center justify-center text-center p-4 sm:p-6">
                                    <span class="text-[9px] sm:text-[10px] uppercase tracking-[0.25em] text-gray-400 mb-1.5">Oud Series</span>
                                    <span class="font-light text-sm sm:text-lg text-gray-700 leading-snug">{{ $product->name }}</span>
                                </div>
                            @endif

                            <!-- Glassmorphism Overlay on Hover -->
                            <div class="hidden sm:flex absolute inset-0 bg-white/0 group-hover:bg-white/10 backdrop-blur-[2px] transition-all duration-500 items-center justify-center opacity-0 group-hover:opacity-100">
                                 <span class="bg-white/70 backdrop-blur-md border border-white/50 text-gray-900 px-6 py-2 text-xs uppercase tracking-widest font-medium shadow-[0_4px_12px_rgba(0,0,0,0.1)] transform translate-y-4 group-hover:translate-y-0 transition duration-500 rounded-full">Detail</span>
                            </div>
                        </div>
                        <span class="text-[9px] sm:text-[10px] font-medium uppercase tracking-widest text-gray-500 mb-1 block">Oud Series</span>
                        <h3 class="font-light text-sm sm:text-lg text-gray-900 mb-1 group-hover:text-gray-500 transition line-clamp-1">{{ $product->name }}</h3>
                        @if($product->has_discount)
                            <div class="flex items-center gap-2">
                                <p class="font-light text-gray-400 text-[10px] sm:text-xs line-through">{{ Number::currency($product->price, 'IDR') }}</p>
                                <p class="font-medium text-gray-900 text-xs sm:text-sm">{{ Number::currency($product->price_after_discount, 'IDR') }}</p>
                            </div>
                        @else
                            <p class="font-medium text-gray-900 text-xs sm:text-sm">{{ Number::currency($product->price, 'IDR') }}</p>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- Empty State -->
            @if($category->products->count() === 0)
                <div class="text-center py-16 sm:py-24 bg-gray-50 rounded-xl">
                    <p class="text-gray-400 font-light text-sm sm:text-lg">Koleksi Oud saat ini belum tersedia.</p>
                </div>
            @endif

            <!-- GLASSMORPHISM BANNER -->
            <div class="mt-12 sm:mt-24 relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gray-50 border border-gray-200">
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

        </div>
    </div>
</x-layouts.app>
