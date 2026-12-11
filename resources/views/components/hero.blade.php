@props(['banners' => collect()])

@php
    $bannerItems = collect($banners);

    if ($bannerItems->isEmpty()) {
        $slides = collect(\App\Models\HomeBanner::defaultSlides())->map(function (array $slide) {
            return (object) [
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'desktop_url' => \App\Models\HomeBanner::resolveImageUrl($slide['desktop_image'], 'images/pc.png'),
                'mobile_url' => \App\Models\HomeBanner::resolveImageUrl($slide['mobile_image'] ?? $slide['desktop_image'], 'images/phone.png'),
                'show_overlay_text' => (bool) ($slide['show_overlay_text'] ?? true),
                'link_url' => $slide['link_url'] ?? null,
                'cta_text' => $slide['cta_text'] ?? null,
            ];
        });
    } else {
        $slides = $bannerItems->map(function ($banner) {
            return (object) [
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'desktop_url' => $banner->desktop_image_url,
                'mobile_url' => $banner->mobile_image_url,
                'show_overlay_text' => (bool) $banner->show_overlay_text,
                'link_url' => $banner->link_url,
                'cta_text' => $banner->cta_text,
            ];
        });
    }

    $hasMultipleSlides = $slides->count() > 1;
@endphp

<div class="relative w-full h-[60vh] md:h-screen overflow-hidden group bg-gray-900" data-hero-carousel>
    <!-- Background Images (Desktop Carousel) - Only visible on md screens and up -->
    <div class="hidden md:block absolute inset-0 w-full h-full">
        @foreach($slides as $index => $slide)
            <img
                src="{{ $slide->desktop_url }}"
                alt="{{ $slide->title }}"
                loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                fetchpriority="{{ $index === 0 ? 'high' : 'auto' }}"
                decoding="async"
                class="hero-slide-desktop absolute inset-0 w-full h-full object-cover {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}"
            >
        @endforeach
    </div>

    <!-- Background Images (Mobile Carousel) - Only visible on small screens -->
    <div class="block md:hidden absolute inset-0 w-full h-full">
        @foreach($slides as $index => $slide)
            <img
                src="{{ $slide->mobile_url }}"
                alt="{{ $slide->title }}"
                loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                fetchpriority="{{ $index === 0 ? 'high' : 'auto' }}"
                decoding="async"
                class="hero-slide-mobile absolute inset-0 w-full h-full object-cover {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}"
            >
        @endforeach
    </div>

    <!-- Per-slide Overlay, Clickable Link & Text Content -->
    @foreach($slides as $index => $slide)
        @php
            $hasOverlayContent = $slide->show_overlay_text || (!empty($slide->link_url) && !empty($slide->cta_text));
        @endphp
        <div
            data-hero-caption="{{ $index }}"
            class="absolute inset-0 z-10 transition-opacity duration-700 {{ $index === 0 ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }}"
        >
            @if(!empty($slide->link_url) && empty($slide->cta_text))
                <a href="{{ $slide->link_url }}" aria-label="{{ $slide->title }}" class="absolute inset-0 z-10"></a>
            @endif

            @if($hasOverlayContent)
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent pointer-events-none"></div>
            @endif

            @if($hasOverlayContent)
                <div class="absolute bottom-0 left-0 right-0 z-20 p-8 {{ $hasMultipleSlides ? 'pb-16' : 'pb-12' }} flex justify-center text-center pointer-events-none">
                    <div class="pointer-events-auto">
                        @if($slide->show_overlay_text && !empty($slide->title))
                            <h2 class="hero-title text-white text-3xl md:text-4xl lg:text-5xl font-serif tracking-wide drop-shadow-lg mb-2">
                                {{ $slide->title }}
                            </h2>
                        @endif

                        @if($slide->show_overlay_text && !empty($slide->subtitle))
                            <p class="hero-subtitle text-gray-200 text-lg font-light tracking-wider uppercase">
                                {{ $slide->subtitle }}
                            </p>
                        @endif

                        @if(!empty($slide->link_url) && !empty($slide->cta_text))
                            <div class="mt-5">
                                <a
                                    href="{{ $slide->link_url }}"
                                    class="inline-block bg-white/90 hover:bg-white text-gray-900 px-7 py-2.5 text-xs uppercase tracking-[0.2em] font-semibold rounded-full shadow-md transition"
                                >
                                    {{ $slide->cta_text }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endforeach

    @if($hasMultipleSlides)
        <!-- Prev / Next Controls -->
        <button
            type="button"
            data-hero-prev
            aria-label="Banner sebelumnya"
            class="hidden md:flex items-center justify-center absolute left-5 top-1/2 -translate-y-1/2 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-black/60 text-white backdrop-blur-sm opacity-0 group-hover:opacity-100 transition cursor-pointer"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>

        <button
            type="button"
            data-hero-next
            aria-label="Banner berikutnya"
            class="hidden md:flex items-center justify-center absolute right-5 top-1/2 -translate-y-1/2 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-black/60 text-white backdrop-blur-sm opacity-0 group-hover:opacity-100 transition cursor-pointer"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>

        <!-- Pagination Dots -->
        <div class="absolute bottom-5 left-1/2 -translate-x-1/2 z-30 flex items-center gap-2">
            @foreach($slides as $index => $slide)
                <button
                    type="button"
                    data-hero-dot="{{ $index }}"
                    aria-label="Tampilkan banner {{ $index + 1 }}"
                    class="h-2 rounded-full transition-all duration-300 cursor-pointer {{ $index === 0 ? 'w-7 bg-white' : 'w-2 bg-white/50 hover:bg-white/80' }}"
                ></button>
            @endforeach
        </div>
    @endif
</div>
