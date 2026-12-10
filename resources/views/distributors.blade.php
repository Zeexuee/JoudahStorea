@php
    $support = config('distributors.support', []);
    $locations = \App\Models\Distributor::orderBy('province')->orderBy('city')->orderBy('name')->get();
    $allLocations = $locations->values();
    $center = $allLocations->first();
    $provinces = $allLocations->pluck('province')->filter()->unique()->sort()->values();
    $citiesCount = $allLocations->pluck('city')->filter()->unique()->count();
    $provincesCount = $provinces->count();
@endphp

<x-layouts.app title="Temukan Mitra - Joudah Store" description="Temukan toko mitra resmi Joudah Store, kontak WhatsApp, dan rute lokasi terdekat di kota Anda.">
    <style>
        .leaflet-container {
            border-radius: 24px;
            position: relative !important;
            z-index: 0 !important;
            font-family: inherit;
        }

        .leaflet-top,
        .leaflet-bottom {
            z-index: 10 !important;
        }

        .leaflet-popup-content-wrapper {
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        }

        .leaflet-popup-content {
            margin: 12px 16px;
            line-height: 1.5;
        }

        .distributor-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .distributor-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.07);
            border-color: rgba(180, 83, 9, 0.28);
        }

        .distributor-card.is-active {
            border-color: #d97706;
            box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.18), 0 16px 36px rgba(15, 23, 42, 0.08);
        }

        .distributor-card.hidden-by-filter {
            display: none !important;
        }
    </style>

    <div class="bg-[#faf9f6] min-h-screen">
        <!-- Navbar Spacer -->
        <div class="h-20 md:h-24"></div>

        <!-- HERO HEADER -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-8">
            <div class="max-w-3xl">
                <span class="text-amber-600 uppercase tracking-[0.25em] text-xs font-bold mb-4 block">Partner</span>
                <h1 class="text-4xl md:text-6xl font-serif text-gray-900 leading-tight mb-5">
                    Temukan toko partner, kontak, dan lokasi terdekat.
                </h1>
                <p class="text-gray-600 text-lg leading-relaxed">
                    Jelajahi persebaran toko mitra resmi Joudah Store melalui peta interaktif, hubungi langsung via WhatsApp, atau buka rute menuju lokasi toko.
                </p>
            </div>

            <!-- Compact Stats & Quick Info Strip -->
            <div class="mt-8 bg-white rounded-2xl border border-gray-200/80 shadow-xs px-6 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
                    <div class="flex items-baseline gap-2.5">
                        <span class="text-3xl font-serif text-gray-900">{{ $allLocations->count() }}</span>
                        <span class="text-xs uppercase tracking-[0.2em] text-gray-500">Mitra</span>
                    </div>
                    <span class="hidden sm:inline-block w-px h-6 bg-gray-200"></span>
                    <div class="flex items-baseline gap-2.5">
                        <span class="text-3xl font-serif text-gray-900">{{ $citiesCount }}</span>
                        <span class="text-xs uppercase tracking-[0.2em] text-gray-500">Kota</span>
                    </div>
                    <span class="hidden sm:inline-block w-px h-6 bg-gray-200"></span>
                    <div class="flex items-baseline gap-2.5">
                        <span class="text-3xl font-serif text-gray-900">{{ $provincesCount }}</span>
                        <span class="text-xs uppercase tracking-[0.2em] text-gray-500">Provinsi</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="mailto:{{ $support['email'] ?? 'admin@joudahstore.com' }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-full border border-gray-200 text-gray-900 text-sm font-medium hover:border-gray-900 transition">
                        Hubungi Kami
                    </a>
                    <a href="https://wa.me/{{ $support['whatsapp'] ?? ($support['phone'] ?? '6281234567890') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-gray-900 text-white text-sm font-medium hover:bg-amber-600 transition">
                        WhatsApp Support
                    </a>
                </div>
            </div>
        </section>

        <!-- MAP SECTION -->
        <section id="map-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8 scroll-mt-28">
            <div class="relative bg-white p-2 rounded-[28px] border border-gray-200/80 shadow-[0_16px_50px_rgba(15,23,42,0.06)]">
                <div id="distributor-map" class="w-full h-[380px] sm:h-[460px] lg:h-[500px]"></div>

                <button
                    type="button"
                    id="reset-map-btn"
                    class="absolute top-5 right-5 z-10 inline-flex items-center bg-white/95 backdrop-blur-md text-gray-800 hover:text-amber-700 border border-gray-200/90 shadow-md rounded-full px-4 py-2 text-xs font-medium tracking-wide transition cursor-pointer"
                >
                    Lihat Semua Pin
                </button>
            </div>
        </section>

        <!-- SEARCH, FILTER & DIRECTORY -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
            <!-- Unified Search & Province Filter Bar -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-4 sm:p-5 mb-8">
                <div class="flex flex-col lg:flex-row lg:items-center gap-3 justify-between">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
                        <div class="relative flex-1 max-w-xl">
                            <input
                                id="distributor-search"
                                type="text"
                                placeholder="Cari nama toko, kota, provinsi, atau alamat..."
                                class="w-full rounded-full border border-gray-200 bg-gray-50/70 focus:bg-white pl-4 pr-16 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100 transition"
                            >
                            <button
                                type="button"
                                id="clear-search-btn"
                                class="hidden absolute right-4 top-1/2 -translate-y-1/2 text-xs font-medium text-gray-500 hover:text-gray-900 cursor-pointer"
                                aria-label="Hapus pencarian"
                            >
                                Hapus
                            </button>
                        </div>

                        @if($provinces->isNotEmpty())
                            <div class="w-full sm:w-64 shrink-0">
                                <select
                                    id="province-filter"
                                    aria-label="Filter provinsi"
                                    class="w-full rounded-full border border-gray-200 bg-gray-50/70 focus:bg-white px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100 transition cursor-pointer"
                                >
                                    <option value="">Semua Provinsi</option>
                                    @foreach($provinces as $province)
                                        <option value="{{ strtolower($province) }}">{{ $province }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between lg:justify-end gap-4 text-sm shrink-0">
                        <span class="text-gray-500">
                            Menampilkan <strong id="visible-count" class="text-gray-900 font-semibold">{{ $allLocations->count() }}</strong> dari {{ $allLocations->count() }} mitra
                        </span>
                        <button
                            type="button"
                            id="reset-filters-btn"
                            class="hidden text-xs font-semibold uppercase tracking-wider text-amber-700 hover:text-amber-800 cursor-pointer"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Store Cards Grid -->
            @if($allLocations->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="distributor-list">
                    @foreach($allLocations as $index => $location)
                        @php
                            $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $location['lat'] . ',' . $location['lng'];
                            $waUrl = 'https://wa.me/' . $location['phone'];
                            $searchTerms = strtolower(trim($location['name'] . ' ' . $location['city'] . ' ' . $location['province'] . ' ' . $location['address']));
                        @endphp
                        <article
                            class="distributor-card flex flex-col justify-between bg-white border border-gray-200/80 rounded-2xl p-6 shadow-xs cursor-pointer"
                            data-location-card
                            data-index="{{ $index }}"
                            data-province="{{ strtolower($location['province']) }}"
                            data-search="{{ e($searchTerms) }}"
                            data-lat="{{ $location['lat'] }}"
                            data-lng="{{ $location['lng'] }}"
                            data-name="{{ e($location['name']) }}"
                        >
                            <div class="flex-1">
                                <div class="mb-4">
                                    <span class="inline-block text-xs font-medium text-gray-600 bg-gray-100 border border-gray-200/80 rounded-full px-3 py-1 mb-3">
                                        {{ $location['city'] }} - {{ $location['province'] }}
                                    </span>
                                    <h3 class="text-lg font-extrabold text-gray-900 uppercase tracking-tight leading-tight line-clamp-2" title="{{ $location['name'] }}">
                                        {{ $location['name'] }}
                                    </h3>
                                </div>

                                <p class="text-sm leading-6 text-gray-600 line-clamp-3 mb-5" title="{{ $location['address'] }}">
                                    {{ $location['address'] }}
                                </p>
                            </div>

                            <div class="mt-auto">
                                <a
                                    href="{{ $waUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-semibold text-gray-900 hover:border-emerald-500 hover:text-emerald-700 transition mb-4"
                                >
                                    <span class="text-xs font-medium text-gray-500">WhatsApp</span>
                                    <span>{{ $location['phone'] }}</span>
                                </a>

                                <div class="pt-4 border-t border-gray-100 grid grid-cols-2 gap-2.5">
                                    <button
                                        type="button"
                                        class="select-location inline-flex items-center justify-center px-3.5 py-2.5 rounded-full bg-gray-900 text-white text-sm font-medium hover:bg-amber-600 transition cursor-pointer"
                                        data-target-lat="{{ $location['lat'] }}"
                                        data-target-lng="{{ $location['lng'] }}"
                                        data-target-index="{{ $index }}"
                                    >
                                        Lihat di Peta
                                    </button>
                                    <a
                                        href="{{ $mapsUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-full border border-gray-200 bg-white text-gray-900 text-sm font-medium hover:border-gray-900 transition"
                                    >
                                        Google Maps
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Empty Search State -->
                <div id="empty-search-state" class="hidden text-center bg-white border border-gray-200/80 rounded-2xl py-14 px-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Mitra tidak ditemukan</h3>
                    <p class="text-sm text-gray-500 max-w-md mx-auto mb-5">
                        Coba gunakan kata kunci kota atau provinsi lain, atau reset filter untuk melihat seluruh daftar mitra.
                    </p>
                    <button
                        type="button"
                        id="empty-reset-btn"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-gray-900 text-white text-sm font-medium hover:bg-amber-600 transition cursor-pointer"
                    >
                        Tampilkan Semua Mitra
                    </button>
                </div>
            @else
                <div class="text-center bg-white border border-gray-200/80 rounded-2xl py-16 px-6">
                    <p class="text-gray-500 text-sm">Belum ada data toko mitra yang tersedia saat ini.</p>
                </div>
            @endif
        </section>

        <!-- PARTNERSHIP CTA BANNER -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
            <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gray-50 border border-gray-200">
                <!-- Background Decoration -->
                <div class="absolute -right-20 -top-20 w-64 h-64 bg-gray-200 rounded-full blur-3xl opacity-50"></div>
                <div class="absolute -left-20 -bottom-20 w-64 h-64 bg-gray-300 rounded-full blur-3xl opacity-50"></div>

                <div class="relative z-10 p-8 sm:p-16 flex flex-col items-center text-center bg-white/40 backdrop-blur-xl">
                    <span class="text-gray-500 font-medium uppercase tracking-[0.3em] text-[10px] sm:text-xs mb-3 block">Kemitraan</span>
                    <h2 class="text-2xl sm:text-4xl font-light mb-4 text-gray-900 tracking-tight">
                        Tertarik Menjadi Mitra Resmi Joudah Store?
                    </h2>
                    <p class="text-gray-600 text-xs sm:text-base leading-relaxed font-light mb-8 max-w-2xl">
                        Hubungi tim kami untuk informasi ketersediaan stok grosir, syarat kemitraan, dan dukungan pengiriman ke seluruh Indonesia.
                    </p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a
                            href="https://wa.me/{{ $support['whatsapp'] ?? ($support['phone'] ?? '6281234567890') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-block bg-white hover:bg-gray-50 text-gray-900 border border-gray-300 text-[11px] sm:text-xs font-medium uppercase tracking-widest px-8 py-3 sm:px-10 sm:py-4 rounded-full transition shadow-sm hover:shadow-md"
                        >
                            Chat WhatsApp
                        </a>
                        <a
                            href="mailto:{{ $support['email'] ?? 'admin@joudahstore.com' }}"
                            class="inline-block bg-white hover:bg-gray-50 text-gray-900 border border-gray-300 text-[11px] sm:text-xs font-medium uppercase tracking-widest px-8 py-3 sm:px-10 sm:py-4 rounded-full transition shadow-sm hover:shadow-md"
                        >
                            Kirim Email
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-footer />

    @push('scripts')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const locations = @json($allLocations);
                const defaultLocation = @json($center);
                const map = L.map('distributor-map', {
                    scrollWheelZoom: false,
                    zoomControl: true,
                }).setView([defaultLocation?.lat ?? -2.5, defaultLocation?.lng ?? 118], 5);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                const markers = [];
                const markerIcon = L.icon({
                    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
                    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
                    iconSize: [25, 41],
                    iconAnchor: [12, 41],
                    popupAnchor: [1, -34],
                    shadowSize: [41, 41],
                });

                locations.forEach((location, index) => {
                    const marker = L.marker([location.lat, location.lng], { icon: markerIcon }).addTo(map);
                    const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${location.lat},${location.lng}`;
                    marker.bindPopup(`
                        <div style="min-width: 180px;">
                            <strong style="font-size: 13px; color: #111827;">${location.name}</strong>
                            <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">${location.city}, ${location.province}</div>
                            <a href="${mapsUrl}" target="_blank" rel="noopener noreferrer" style="display: inline-block; margin-top: 8px; font-size: 12px; font-weight: 600; color: #b45309; text-decoration: none;">Buka di Google Maps &rarr;</a>
                        </div>
                    `);
                    marker.locationIndex = index;
                    marker.locationLat = location.lat;
                    marker.locationLng = location.lng;
                    markers.push(marker);
                });

                function fitAllMarkers(targetMarkers = markers) {
                    if (targetMarkers.length > 1) {
                        const group = L.featureGroup(targetMarkers);
                        map.fitBounds(group.getBounds().pad(0.18), { animate: true });
                    } else if (targetMarkers.length === 1) {
                        const m = targetMarkers[0];
                        map.setView([m.locationLat, m.locationLng], 12, { animate: true });
                    } else {
                        map.setView([-2.5, 118], 5, { animate: true });
                    }
                }

                fitAllMarkers();

                const cards = Array.from(document.querySelectorAll('[data-location-card]'));
                const searchInput = document.getElementById('distributor-search');
                const clearSearchBtn = document.getElementById('clear-search-btn');
                const resetFiltersBtn = document.getElementById('reset-filters-btn');
                const emptyResetBtn = document.getElementById('empty-reset-btn');
                const resetMapBtn = document.getElementById('reset-map-btn');
                const visibleCountEl = document.getElementById('visible-count');
                const emptyStateEl = document.getElementById('empty-search-state');
                const provinceSelect = document.getElementById('province-filter');
                const mapSection = document.getElementById('map-section');

                let activeProvince = '';

                function setActiveCard(index) {
                    cards.forEach((card) => {
                        card.classList.toggle('is-active', Number(card.dataset.index) === Number(index));
                    });
                }

                function focusLocation(lat, lng, index, shouldScroll = false) {
                    map.setView([lat, lng], 13, { animate: true });
                    const marker = markers.find((item) => Number(item.locationIndex) === Number(index))
                        || markers.find((item) => Number(item.locationLat) === Number(lat) && Number(item.locationLng) === Number(lng));

                    if (marker) {
                        marker.openPopup();
                    }

                    setActiveCard(index);

                    if (shouldScroll && mapSection) {
                        mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }

                function applyFilters() {
                    const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
                    let visibleCount = 0;
                    const visibleMarkers = [];

                    cards.forEach((card) => {
                        const matchTerm = !term || card.dataset.search.includes(term);
                        const matchProvince = !activeProvince || card.dataset.province === activeProvince;
                        const isVisible = matchTerm && matchProvince;

                        card.classList.toggle('hidden-by-filter', !isVisible);

                        if (isVisible) {
                            visibleCount++;
                            const marker = markers[Number(card.dataset.index)];
                            if (marker) visibleMarkers.push(marker);
                        }
                    });

                    if (visibleCountEl) {
                        visibleCountEl.textContent = visibleCount;
                    }

                    if (emptyStateEl) {
                        emptyStateEl.classList.toggle('hidden', visibleCount > 0);
                    }

                    if (clearSearchBtn) {
                        clearSearchBtn.classList.toggle('hidden', term.length === 0);
                    }

                    if (resetFiltersBtn) {
                        resetFiltersBtn.classList.toggle('hidden', term.length === 0 && activeProvince === '');
                    }

                    if (visibleMarkers.length > 0 && (term.length > 0 || activeProvince !== '')) {
                        fitAllMarkers(visibleMarkers);
                    } else if (term.length === 0 && activeProvince === '') {
                        fitAllMarkers();
                    }
                }

                function resetAllFilters() {
                    if (searchInput) searchInput.value = '';
                    activeProvince = '';
                    if (provinceSelect) {
                        provinceSelect.value = '';
                    }
                    cards.forEach((card) => card.classList.remove('is-active'));
                    applyFilters();
                    map.closePopup();
                }

                document.querySelectorAll('[data-target-lat]').forEach((button) => {
                    button.addEventListener('click', function () {
                        focusLocation(this.dataset.targetLat, this.dataset.targetLng, this.dataset.targetIndex, true);
                        const card = this.closest('[data-location-card]');
                        window.JoudahAnalytics?.track('select_content', {
                            content_type: 'distributor_map_focus',
                            item_id: card?.dataset.name || this.dataset.targetIndex || 'distributor'
                        });
                    });
                });

                document.querySelectorAll('a[href*="google.com/maps"]').forEach((link) => {
                    link.addEventListener('click', function () {
                        const card = this.closest('[data-location-card]');
                        window.JoudahAnalytics?.track('select_content', {
                            content_type: 'distributor_maps',
                            item_id: card?.dataset.name || 'distributor'
                        });
                    });
                });

                cards.forEach((card) => {
                    card.addEventListener('click', function (event) {
                        if (event.target.closest('a') || event.target.closest('button')) {
                            return;
                        }
                        focusLocation(this.dataset.lat, this.dataset.lng, this.dataset.index, true);
                    });
                });

                if (provinceSelect) {
                    provinceSelect.addEventListener('change', function () {
                        activeProvince = this.value;
                        applyFilters();
                    });
                }

                if (searchInput) {
                    searchInput.addEventListener('input', applyFilters);
                }

                if (clearSearchBtn) {
                    clearSearchBtn.addEventListener('click', function () {
                        searchInput.value = '';
                        applyFilters();
                        searchInput.focus();
                    });
                }

                if (resetFiltersBtn) {
                    resetFiltersBtn.addEventListener('click', resetAllFilters);
                }

                if (emptyResetBtn) {
                    emptyResetBtn.addEventListener('click', resetAllFilters);
                }

                if (resetMapBtn) {
                    resetMapBtn.addEventListener('click', function () {
                        cards.forEach((card) => card.classList.remove('is-active'));
                        map.closePopup();
                        fitAllMarkers();
                    });
                }
            });
        </script>
    @endpush
</x-layouts.app>
