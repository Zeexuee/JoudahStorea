<x-layouts.app title="Joudah Store - Collection" description="Discover the full Joudah Store collection.">
    <x-hero :banners="$banners ?? collect()" />

    <x-catalog-section :categories="$categories" />
    <x-shorts-section :videos="$videos" />
    <x-event-section :events="$events" />
    <x-footer />
</x-layouts.app>
