@php
    $ga = app(\App\Services\GoogleAnalyticsService::class);
    $gaShouldTrack = $ga->shouldTrack(request());
    $gaMeasurementId = $ga->getMeasurementId();
    $gaDebugMode = $ga->isDebugMode();
@endphp

@if($gaShouldTrack && $gaMeasurementId)
    <!-- Google Analytics 4 (GA4) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaMeasurementId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @json($gaMeasurementId), {
            send_page_view: true,
            @if($gaDebugMode)
            debug_mode: true,
            @endif
            @auth
            user_id: @json((string) auth()->id()),
            @endauth
        });

        window.JoudahAnalytics = {
            enabled: true,
            debug: @json($gaDebugMode),
            track: function (eventName, params) {
                if (typeof window.gtag !== 'function' || !eventName) return;
                var payload = Object.assign({}, params || {});
                @if($gaDebugMode)
                payload.debug_mode = true;
                @endif
                window.gtag('event', eventName, payload);
            },
            trackPurchaseOnce: function (payload) {
                if (!payload || !payload.transaction_id) return;
                var storageKey = 'joudah_ga_purchase_' + payload.transaction_id;
                try {
                    if (window.localStorage && window.localStorage.getItem(storageKey)) {
                        return;
                    }
                } catch (e) {}
                this.track('purchase', payload);
                try {
                    if (window.localStorage) {
                        window.localStorage.setItem(storageKey, String(Date.now()));
                    }
                } catch (e) {}
            }
        };
    </script>
@else
    <script>
        window.JoudahAnalytics = window.JoudahAnalytics || {
            enabled: false,
            debug: @json($gaDebugMode),
            track: function (eventName, params) {
                if (this.debug && window.console && typeof window.console.debug === 'function') {
                    console.debug('[GA4 Disabled]', eventName, params || {});
                }
            },
            trackPurchaseOnce: function (payload) {
                if (!payload || !payload.transaction_id) return;
                this.track('purchase', payload);
            }
        };
    </script>
@endif

<script>
    if (!window.__joudahGaBound) {
        window.__joudahGaBound = true;
        document.addEventListener('click', function (event) {
            var anchor = event.target && event.target.closest ? event.target.closest('a[href*="wa.me/"]') : null;
            if (!anchor || !window.JoudahAnalytics) return;

            var card = anchor.closest('[data-name]');
            var label = anchor.dataset.gaLabel || (card ? card.dataset.name : '') || window.location.pathname;

            window.JoudahAnalytics.track('contact_whatsapp', {
                link_url: anchor.href,
                label: label,
                page_path: window.location.pathname
            });
        });
    }
</script>
