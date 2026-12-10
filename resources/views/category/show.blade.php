<x-layouts.app title="{{ $category->name }} - Joudah Store" description="{{ $category->description }}">
    <style>
        /* Mobile responsive product grid */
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
            }

            .category-products p {
                font-size: 12px !important;
            }

            .category-products .aspect-\[4\/5\] {
                aspect-ratio: 4/5;
                margin-bottom: 8px !important;
            }

            .category-products .group-hover\:translate-y-0 {
                font-size: 10px !important;
                padding: 4px 8px !important;
            }
        }
    </style>

    @php
        $heroPath = $category->hero_image;
        $hasHeroImage = false;
        $heroSrc = null;

        if ($heroPath) {
            if (\Illuminate\Support\Str::startsWith($heroPath, ['http://', 'https://'])) {
                $hasHeroImage = true;
                $heroSrc = $heroPath;
            } elseif (\Illuminate\Support\Str::startsWith($heroPath, 'images/') && file_exists(public_path($heroPath))) {
                $hasHeroImage = true;
                $heroSrc = asset($heroPath);
            } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($heroPath)) {
                $hasHeroImage = true;
                $heroSrc = asset('storage/' . $heroPath);
            }
        }
    @endphp

    <div class="bg-white min-h-screen">
        <!-- Navbar spacer -->
        <div class="h-24"></div>

        <!-- HERO SECTION -->
        @if($hasHeroImage)
            <div class="relative w-full h-[40vh] min-h-[400px] flex items-center justify-center overflow-hidden bg-gray-100">
                <img src="{{ $heroSrc }}" alt="{{ $category->name }}" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/30"></div>

                <div class="relative z-10 text-center text-white px-4 max-w-4xl mx-auto">
                    <span class="block text-sm font-bold tracking-[0.2em] uppercase mb-4 text-amber-200">The Collection</span>
                    <h1 class="text-5xl md:text-7xl font-serif font-thin mb-6 tracking-tight">{{ $category->name }}</h1>
                    <p class="text-lg md:text-xl font-light text-white/90 max-w-2xl mx-auto leading-relaxed">
                        {{ $category->description }}
                    </p>
                </div>
            </div>
        @else
            <section class="relative w-full overflow-hidden bg-[#f7f2eb] border-y border-[#e7ddd0]">
                <!-- Warm Brownish Background Decoration -->
                <div class="absolute -right-20 -top-20 w-80 h-80 bg-[#e5d4bf] rounded-full blur-3xl opacity-60"></div>
                <div class="absolute -left-20 -bottom-20 w-80 h-80 bg-[#d7bfa4] rounded-full blur-3xl opacity-55"></div>

                <div class="relative z-10 w-full bg-[#fffcf8]/45 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-16 md:py-24 text-center">
                    <div class="max-w-3xl mx-auto">
                        <span class="block text-xs font-bold tracking-[0.25em] uppercase mb-4 text-amber-800/80">The Collection</span>
                        <h1 class="text-4xl md:text-6xl font-serif text-stone-900 mb-5 tracking-tight">{{ $category->name }}</h1>
                        @if($category->description)
                            <p class="text-base md:text-lg font-light text-stone-600 max-w-2xl mx-auto leading-relaxed">
                                {{ $category->description }}
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <!-- PRODUCT GRID -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            
            <!-- Optional Results Count / Filter Bar -->
            <div class="flex justify-between items-center mb-12 border-b border-gray-100 pb-4">
                <span class="text-sm text-gray-400">{{ $category->products->count() }} Products Found</span>
                <div class="flex gap-4">
                    <button class="text-sm font-medium text-gray-500 hover:text-gray-900 transition">Sort by</button>
                    <button class="text-sm font-medium text-gray-500 hover:text-gray-900 transition">Filter</button>
                </div>
            </div>

            <div class="category-products grid grid-cols-1 md:grid-cols-3 gap-y-16 gap-x-8">
                @foreach($category->products as $product)
                @php
                    $imagePath = $product->images[0] ?? null;
                    $hasProductImage = false;
                    $productSrc = null;

                    if ($imagePath) {
                        if (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])) {
                            $hasProductImage = true;
                            $productSrc = $imagePath;
                        } elseif (\Illuminate\Support\Str::startsWith($imagePath, 'images/') && file_exists(public_path($imagePath))) {
                            $hasProductImage = true;
                            $productSrc = asset($imagePath);
                        } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($imagePath)) {
                            $hasProductImage = true;
                            $productSrc = asset('storage/' . $imagePath);
                        }
                    }
                @endphp
                <!-- Product Card (Minimalist) -->
                <a href="{{ route('product.detail', $product->slug) }}" class="group block cursor-pointer">
                    <div class="relative bg-gray-50 aspect-[4/5] overflow-hidden mb-6">
                        @if($product->has_discount)
                            <div class="absolute top-3 left-3 z-10 bg-amber-500 text-white text-[10px] font-bold uppercase tracking-[0.2em] px-2 py-1 shadow-md">
                                Diskon {{ $product->discount_percent }}%
                            </div>
                        @endif
                        @if($hasProductImage)
                            <img src="{{ $productSrc }}" alt="{{ $product->name }}" class="w-full h-full object-cover object-center transform group-hover:scale-105 transition duration-700 ease-out grayscale-[0.1] group-hover:grayscale-0">
                        @else
                            <div class="w-full h-full bg-[#faf9f6] border border-gray-200/80 flex flex-col items-center justify-center text-center p-6">
                                <span class="text-[10px] uppercase tracking-[0.25em] text-gray-400 mb-2">{{ $category->name }}</span>
                                <span class="font-serif text-xl text-gray-700 leading-snug">{{ $product->name }}</span>
                            </div>
                        @endif
                        
                        <!-- Quick Add Overlay (Optional) -->
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-500 flex items-center justify-center opacity-0 group-hover:opacity-100">
                             <span class="bg-white text-gray-900 px-6 py-3 text-xs uppercase tracking-widest font-bold shadow-lg transform translate-y-4 group-hover:translate-y-0 transition duration-500">View Details</span>
                        </div>
                    </div>
                    <h3 class="font-serif text-xl text-gray-900 mb-1 group-hover:text-amber-700 transition">{{ $product->name }}</h3>
                    @if($product->has_discount)
                        <p class="font-medium text-gray-500 text-sm line-through">{{ Number::currency($product->price, 'IDR') }}</p>
                        <p class="font-semibold text-amber-600 text-sm">{{ Number::currency($product->price_after_discount, 'IDR') }}</p>
                    @else
                        <p class="font-medium text-gray-500 text-sm">{{ Number::currency($product->price, 'IDR') }}</p>
                    @endif
                </a>
                @endforeach
            </div>

            <!-- Empty State -->
            @if($category->products->count() === 0)
            <div class="text-center py-24">
                <p class="text-gray-400 font-light text-lg">No products found in this category yet.</p>
            </div>
            @endif

        </div>
    </div>

    <x-footer />

    @if($category->products->isNotEmpty())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    window.JoudahAnalytics?.track('view_item_list', @json(app(\App\Services\GoogleAnalyticsService::class)->buildViewItemListPayload($category->products, $category->name, $category->slug)));
                });
            </script>
        @endpush
    @endif
</x-layouts.app>
