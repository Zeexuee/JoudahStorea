@props([
    'type' => 'order',
    'status' => '',
    'label' => null,
    'size' => 'md',
])

@php
    $normalizedStatus = (string) $status;

    $palettes = [
        'order' => [
            'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
            'shipped' => 'bg-purple-100 text-purple-800 border-purple-200',
            'delivered' => 'bg-green-100 text-green-800 border-green-200',
            'cancelled' => 'bg-red-100 text-red-800 border-red-200',
        ],
        'payment' => [
            'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
            'completed' => 'bg-green-100 text-green-800 border-green-200',
            'failed' => 'bg-red-100 text-red-800 border-red-200',
            'expired' => 'bg-orange-100 text-orange-800 border-orange-200',
            'cancelled' => 'bg-red-100 text-red-800 border-red-200',
            'refunded' => 'bg-gray-100 text-gray-800 border-gray-200',
        ],
        'shipping' => [
            'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'picked_up' => 'bg-blue-100 text-blue-800 border-blue-200',
            'in_transit' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'out_for_delivery' => 'bg-purple-100 text-purple-800 border-purple-200',
            'delivered' => 'bg-green-100 text-green-800 border-green-200',
            'failed' => 'bg-red-100 text-red-800 border-red-200',
            'returned' => 'bg-gray-100 text-gray-800 border-gray-200',
        ],
    ];

    $defaultLabels = [
        'order' => [
            'pending' => 'Menunggu Pembayaran',
            'processing' => 'Sudah Dibayar',
            'shipped' => 'Dikirim',
            'delivered' => 'Terkirim',
            'cancelled' => 'Dibatalkan',
        ],
        'payment' => [
            'pending' => 'Menunggu Pembayaran',
            'processing' => 'Sedang Diproses',
            'completed' => 'Lunas',
            'failed' => 'Gagal',
            'expired' => 'Kadaluarsa',
            'cancelled' => 'Dibatalkan',
            'refunded' => 'Dikembalikan',
        ],
        'shipping' => [
            'pending' => 'Menunggu Pickup',
            'picked_up' => 'Sudah Diambil',
            'in_transit' => 'Dalam Perjalanan',
            'out_for_delivery' => 'Sedang Diantar',
            'delivered' => 'Terkirim',
            'failed' => 'Gagal Dikirim',
            'returned' => 'Dikembalikan',
        ],
    ];

    $sizes = [
        'sm' => 'px-2.5 py-1 text-xs font-medium',
        'md' => 'px-3 py-1 text-xs font-semibold',
        'lg' => 'px-4 py-1.5 text-sm font-semibold',
    ];

    $colorClasses = $palettes[$type][$normalizedStatus] ?? 'bg-gray-100 text-gray-800 border-gray-200';
    $sizeClasses = $sizes[$size] ?? $sizes['md'];
    $resolvedLabel = $label ?? ($defaultLabels[$type][$normalizedStatus] ?? ($normalizedStatus !== '' ? $normalizedStatus : '-'));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center whitespace-nowrap rounded-full border leading-none {$sizeClasses} {$colorClasses}"]) }}>
    {{ $resolvedLabel }}
</span>
