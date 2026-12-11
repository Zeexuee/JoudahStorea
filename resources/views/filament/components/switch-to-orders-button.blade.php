@if(auth()->user()?->is_admin)
    <div class="flex items-center me-2">
        <x-filament::button
            tag="a"
            :href="route('admin.dashboard')"
            color="primary"
            size="sm"
            icon="heroicon-o-shopping-bag"
        >
            Panel Pembelian
        </x-filament::button>
    </div>
@endif
