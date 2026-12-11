@php
    $isExcludedRoute = request()->is(
        'admin',
        'admin/*',
        'livewire/*',
        'cart',
        'cart/*',
        'checkout',
        'checkout/*',
        'payment/*',
        'profile',
        'profile/*',
        'orders',
        'orders/*',
        'email/*'
    );

    $promoPopup = null;
    if (!$isExcludedRoute) {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('promo_popups')) {
                $promoPopup = \App\Models\PromoPopup::activeSchedule()->ordered()->first();
            }
        } catch (\Throwable $e) {
            $promoPopup = null;
        }
    }

    if ($promoPopup && $promoPopup->only_on_homepage && !request()->is('/')) {
        $promoPopup = null;
    }

    $isPreviewPromo = request()->boolean('preview_promo');
@endphp

@if($promoPopup)
    @php
        $hasFooterBlock = $promoPopup->show_text_content || (!empty($promoPopup->link_url) && !empty($promoPopup->cta_text));
        $isWholeImageClickable = !empty($promoPopup->link_url) && empty($promoPopup->cta_text);
        $isExternalUrl = !empty($promoPopup->link_url) && \Illuminate\Support\Str::startsWith($promoPopup->link_url, ['http://', 'https://']);
    @endphp

    <div
        id="promo-popup-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="promo-popup-title"
        class="fixed inset-0 z-[55] hidden items-center justify-center p-4 bg-black/65 backdrop-blur-sm opacity-0 transition-opacity duration-300"
    >
        <div
            id="promo-popup-card"
            class="relative flex flex-col w-fit max-w-[92vw] sm:max-w-lg rounded-2xl shadow-2xl overflow-hidden {{ $hasFooterBlock ? 'bg-white' : 'bg-transparent' }} transform scale-95 transition-transform duration-300"
        >
            <!-- Brochure Image (Full-Bleed, Shrink-Wrapped to Image Aspect Ratio) -->
            <div class="relative">
                <!-- Close Button directly over top-right of the brochure image -->
                <button
                    type="button"
                    id="promo-popup-close"
                    aria-label="Tutup brosur promosi"
                    class="absolute top-3 right-3 z-20 w-9 h-9 rounded-full bg-black/55 hover:bg-black/80 text-white border border-white/25 backdrop-blur-md shadow-lg flex items-center justify-center transition hover:scale-105 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>

                @if($isWholeImageClickable)
                    <a
                        href="{{ $promoPopup->link_url }}"
                        @if($isExternalUrl) target="_blank" rel="noopener noreferrer" @endif
                        data-promo-cta
                        class="block focus:outline-none"
                    >
                        <img
                            src="{{ $promoPopup->image_url }}"
                            alt="{{ $promoPopup->title }}"
                            class="block w-auto h-auto max-w-[90vw] sm:max-w-lg {{ $hasFooterBlock ? 'max-h-[70vh]' : 'max-h-[84vh]' }}"
                        >
                    </a>
                @else
                    <img
                        src="{{ $promoPopup->image_url }}"
                        alt="{{ $promoPopup->title }}"
                        class="block w-auto h-auto max-w-[90vw] sm:max-w-lg {{ $hasFooterBlock ? 'max-h-[70vh]' : 'max-h-[84vh]' }}"
                    >
                @endif
            </div>

            <!-- Optional Text & CTA Panel (wraps cleanly to exact image width) -->
            @if($hasFooterBlock)
                <div class="w-0 min-w-full p-5 sm:p-6 bg-white border-t border-gray-100 text-center">
                    @if($promoPopup->show_text_content)
                        <h3 id="promo-popup-title" class="text-xl font-serif text-gray-900 mb-1.5">
                            {{ $promoPopup->title }}
                        </h3>
                        @if(!empty($promoPopup->description))
                            <p class="text-sm text-gray-600 leading-relaxed mb-4">
                                {{ $promoPopup->description }}
                            </p>
                        @endif
                    @else
                        <h3 id="promo-popup-title" class="sr-only">{{ $promoPopup->title }}</h3>
                    @endif

                    @if(!empty($promoPopup->link_url) && !empty($promoPopup->cta_text))
                        <a
                            href="{{ $promoPopup->link_url }}"
                            @if($isExternalUrl) target="_blank" rel="noopener noreferrer" @endif
                            data-promo-cta
                            class="inline-block bg-gray-900 hover:bg-amber-700 text-white text-xs font-semibold uppercase tracking-[0.2em] px-7 py-3 rounded-full transition shadow-sm"
                        >
                            {{ $promoPopup->cta_text }}
                        </a>
                    @endif
                </div>
            @else
                <h3 id="promo-popup-title" class="sr-only">{{ $promoPopup->title }}</h3>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('promo-popup-modal');
            const card = document.getElementById('promo-popup-card');
            const closeBtn = document.getElementById('promo-popup-close');

            if (!modal || !card) return;

            const promoConfig = {
                id: @json((string) $promoPopup->id),
                title: @json($promoPopup->title),
                linkUrl: @json($promoPopup->link_url),
                versionKey: @json($promoPopup->version_key),
                frequency: @json($promoPopup->display_frequency),
                delayMs: {{ max(0, (int) $promoPopup->delay_seconds) * 1000 }},
                isPreview: @json($isPreviewPromo),
            };

            const storageKey = 'joudah_promo_seen_' + promoConfig.versionKey;

            function hasAlreadySeen() {
                if (promoConfig.isPreview) return false;

                try {
                    if (promoConfig.frequency === 'once_per_session') {
                        return Boolean(window.sessionStorage && window.sessionStorage.getItem(storageKey));
                    }

                    if (!window.localStorage) return false;
                    const stored = window.localStorage.getItem(storageKey);
                    if (!stored) return false;

                    if (promoConfig.frequency === 'once_per_day') {
                        const seenAt = parseInt(stored, 10);
                        return Number.isFinite(seenAt) && (Date.now() - seenAt) < 86400000;
                    }

                    return true;
                } catch (e) {
                    return false;
                }
            }

            function markAsSeen() {
                if (promoConfig.isPreview) return;

                try {
                    const timestamp = String(Date.now());
                    if (promoConfig.frequency === 'once_per_session') {
                        window.sessionStorage?.setItem(storageKey, timestamp);
                    } else {
                        window.localStorage?.setItem(storageKey, timestamp);
                    }
                } catch (e) {}
            }

            function isOtherModalOpen() {
                const authModal = document.getElementById('auth-modal');
                return authModal && authModal.style.display === 'flex';
            }

            function openPromoPopup() {
                if (hasAlreadySeen() || isOtherModalOpen()) return;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                void modal.offsetWidth;
                modal.classList.remove('opacity-0');
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
                document.body.style.overflow = 'hidden';

                markAsSeen();

                window.JoudahAnalytics?.track('promo_popup_view', {
                    promo_id: promoConfig.id,
                    promo_title: promoConfig.title
                });
            }

            function closePromoPopup() {
                modal.classList.add('opacity-0');
                card.classList.remove('scale-100');
                card.classList.add('scale-95');
                markAsSeen();

                setTimeout(function () {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.style.overflow = '';
                }, 300);
            }

            closeBtn?.addEventListener('click', closePromoPopup);

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closePromoPopup();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closePromoPopup();
                }
            });

            modal.querySelectorAll('[data-promo-cta]').forEach(function (ctaEl) {
                ctaEl.addEventListener('click', function () {
                    markAsSeen();
                    window.JoudahAnalytics?.track('promo_popup_click', {
                        promo_id: promoConfig.id,
                        promo_title: promoConfig.title,
                        link_url: promoConfig.linkUrl || ctaEl.getAttribute('href') || '',
                        transport_type: 'beacon'
                    });
                });
            });

            if (!hasAlreadySeen()) {
                setTimeout(openPromoPopup, promoConfig.delayMs);
            }
        });
    </script>
@endif
