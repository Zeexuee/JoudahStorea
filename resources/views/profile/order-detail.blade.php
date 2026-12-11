@extends('layouts.app')

@section('content')
@php
    $itemsSubtotal = $order->items->sum(fn ($item) => (int) $item->price * (int) $item->quantity);
    $shippingCost = (int) ($order->shipping?->cost ?? 0);
    $otherFees = max(0, (int) $order->total_price - $itemsSubtotal - $shippingCost);
    $isCancelled = $order->status === 'cancelled';

    $steps = [
        [
            'label' => 'Pesanan Dibuat',
            'detail' => $order->created_at->locale('id')->translatedFormat('d M Y, H:i'),
            'done' => true,
            'active' => $order->status === 'pending' && !($order->payment && $order->payment->paid_at),
        ],
        [
            'label' => 'Pembayaran',
            'detail' => ($order->payment && $order->payment->paid_at)
                ? $order->payment->paid_at->locale('id')->translatedFormat('d M Y, H:i')
                : ($isCancelled ? 'Dibatalkan' : 'Menunggu bayar'),
            'done' => (bool) ($order->payment && $order->payment->paid_at),
            'active' => !$isCancelled && !($order->payment && $order->payment->paid_at),
        ],
        [
            'label' => 'Diproses',
            'detail' => in_array($order->status, ['processing', 'shipped', 'delivered'], true) ? 'Tervalidasi' : 'Menunggu',
            'done' => in_array($order->status, ['processing', 'shipped', 'delivered'], true),
            'active' => $order->status === 'processing',
        ],
        [
            'label' => 'Dikirim',
            'detail' => in_array($order->status, ['shipped', 'delivered'], true) ? 'Dalam perjalanan' : 'Menunggu',
            'done' => in_array($order->status, ['shipped', 'delivered'], true),
            'active' => $order->status === 'shipped',
        ],
        [
            'label' => 'Selesai',
            'detail' => $order->status === 'delivered' ? 'Pesanan diterima' : 'Menunggu',
            'done' => $order->status === 'delivered',
            'active' => $order->status === 'delivered',
        ],
    ];
@endphp

<div class="min-h-screen bg-gray-50 pt-24 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Back Link -->
        <div>
            <a href="{{ route('orders.index') }}" class="text-amber-600 hover:text-amber-700 font-medium inline-flex items-center gap-2 text-sm transition">
                <i class="fas fa-arrow-left"></i> Kembali ke Riwayat Pesanan
            </a>
        </div>

        <!-- Order Header & Horizontal Progress Timeline -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-6 border-b border-gray-100">
                <div>
                    <div class="flex flex-wrap items-center gap-3 mb-1.5">
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Order #{{ $order->order_number }}</h1>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs sm:text-sm font-semibold
                            @if($order->status === 'pending') bg-yellow-100 text-yellow-800
                            @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                            @elseif($order->status === 'shipped') bg-purple-100 text-purple-800
                            @elseif($order->status === 'delivered') bg-green-100 text-green-800
                            @elseif($order->status === 'cancelled') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ $order->status_label }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-500">
                        <i class="fas fa-calendar-alt mr-1.5 text-gray-400"></i>
                        {{ $order->created_at->locale('id')->translatedFormat('d F Y, H:i') }}
                    </p>
                </div>

                <!-- Summary Pills -->
                <div class="grid grid-cols-3 gap-4 sm:gap-6 bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Total</p>
                        <p class="text-base sm:text-lg font-bold text-amber-600">Rp{{ number_format($order->total_price, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Jumlah Item</p>
                        <p class="text-base sm:text-lg font-bold text-gray-900">{{ $order->items->sum('quantity') }} Item</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Pembayaran</p>
                        <p class="text-sm sm:text-base font-bold
                            @if(!$order->payment) text-gray-600
                            @elseif($order->payment->status === 'pending') text-yellow-600
                            @elseif($order->payment->status === 'processing') text-blue-600
                            @elseif($order->payment->status === 'completed') text-green-600
                            @elseif(in_array($order->payment->status, ['failed', 'expired', 'cancelled'], true)) text-red-600
                            @elseif($order->payment->status === 'refunded') text-orange-600
                            @else text-gray-700
                            @endif">
                            {{ $order->payment ? $order->payment->status_label : 'Belum ada' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Horizontal Stepper Timeline -->
            <div class="pt-6">
                @if($isCancelled)
                    <div class="flex items-center gap-3 rounded-lg bg-red-50 border border-red-100 px-4 py-3 text-sm text-red-700">
                        <i class="fas fa-times-circle text-red-500"></i>
                        <span>
                            Pesanan ini telah dibatalkan.
                            @if($order->cancel_reason)
                                Alasan: <strong>{{ $order->cancel_reason }}</strong>
                            @endif
                        </span>
                    </div>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                        @foreach($steps as $index => $step)
                            <div class="relative flex items-start gap-3 {{ !$step['done'] && !$step['active'] ? 'opacity-50' : '' }}">
                                <div class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold
                                    @if($step['done']) bg-green-500 text-white
                                    @elseif($step['active']) bg-amber-500 text-white
                                    @else bg-gray-200 text-gray-500
                                    @endif">
                                    @if($step['done'])
                                        <i class="fas fa-check"></i>
                                    @elseif($step['active'])
                                        <i class="fas fa-hourglass-half"></i>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 leading-tight">{{ $step['label'] }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5 truncate" title="{{ $step['detail'] }}">{{ $step['detail'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Main Balanced 2-Column Content -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column: Products + Order Comments -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">
                <!-- Order Items Card -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-box-open text-amber-600"></i>
                            Produk Pesanan
                        </h2>
                        <span class="text-xs font-medium text-gray-500">{{ $order->items->count() }} Produk</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach ($order->items as $item)
                            @php
                                $product = $item->product;
                                $imageUrl = $product?->main_image_url;
                            @endphp
                            <div class="px-6 py-4 flex items-center gap-4">
                                @if($imageUrl)
                                    <div class="flex-shrink-0 w-20 h-20 bg-gray-100 rounded-lg overflow-hidden border border-gray-100">
                                        <img src="{{ $imageUrl }}" alt="{{ $product?->name ?? 'Produk' }}"
                                            class="w-full h-full object-cover">
                                    </div>
                                @else
                                    <div class="flex-shrink-0 w-20 h-20 bg-gray-100 rounded-lg flex items-center justify-center border border-gray-100">
                                        <i class="fas fa-image text-gray-400 text-xl"></i>
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base font-semibold text-gray-900 mb-1 truncate">
                                        @if($product)
                                            <a href="{{ route('product.detail', $product->slug) }}" class="hover:text-amber-600 transition">
                                                {{ $product->name }}
                                            </a>
                                        @else
                                            Produk tidak tersedia
                                        @endif
                                    </h3>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-600">
                                        <span>Rp{{ number_format($item->price, 0, ',', '.') }}{{ $product?->is_per_gram ? ' / gram' : '' }}</span>
                                        <span class="text-gray-300">•</span>
                                        <span>{{ $item->quantity }} {{ $product?->is_per_gram ? 'gram' : 'pcs' }}</span>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <p class="text-xs text-gray-500 mb-0.5">Subtotal</p>
                                    <p class="text-base font-bold text-amber-600">
                                        Rp{{ number_format($item->quantity * $item->price, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Cost Breakdown -->
                    <div class="bg-gray-50/70 px-6 py-5 border-t border-gray-100">
                        <div class="space-y-2.5 text-sm max-w-md ml-auto">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal Produk</span>
                                <span class="font-medium text-gray-900">Rp{{ number_format($itemsSubtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>
                                    Ongkos Kirim
                                    @if($order->shipping)
                                        <span class="text-xs text-gray-500">({{ $order->shipping->courier_name }} - {{ $order->shipping->service }})</span>
                                    @endif
                                </span>
                                <span class="font-medium text-gray-900">
                                    {{ $order->shipping ? 'Rp' . number_format($shippingCost, 0, ',', '.') : '-' }}
                                </span>
                            </div>
                            @if($otherFees > 0)
                                <div class="flex justify-between text-gray-600">
                                    <span>Biaya Admin & Layanan</span>
                                    <span class="font-medium text-gray-900">Rp{{ number_format($otherFees, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-base sm:text-lg font-bold text-amber-600 pt-2.5 border-t border-gray-200">
                                <span>Total Pembayaran</span>
                                <span>Rp{{ number_format($order->total_price, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $userComment = $order->comments->firstWhere('user_id', auth()->id());
                @endphp

                <!-- Comment / Review Section -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
                        <h2 class="font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-comment-dots text-amber-600"></i>
                            Ulasan & Komentar Pesanan
                        </h2>
                        @if($order->status === 'delivered')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Bisa dikomentari
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                Tersedia setelah diterima
                            </span>
                        @endif
                    </div>

                    <div class="p-6 space-y-5">
                        @if($order->status === 'delivered')
                            <form method="POST" action="{{ route('comments.store', $order) }}" class="space-y-4">
                                @csrf

                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div>
                                        <span class="block text-sm font-medium text-gray-700 mb-1.5">Rating Pesanan</span>
                                        <div class="flex gap-1">
                                            @for($rating = 1; $rating <= 5; $rating++)
                                                <label class="cursor-pointer text-2xl leading-none transition {{ (string) old('rating', $userComment?->rating) === (string) $rating ? 'text-amber-500' : 'text-gray-300 hover:text-amber-300' }}">
                                                    <input
                                                        type="radio"
                                                        name="rating"
                                                        value="{{ $rating }}"
                                                        class="sr-only"
                                                        {{ (string) old('rating', $userComment?->rating) === (string) $rating ? 'checked' : '' }}
                                                        required>
                                                    <svg aria-hidden="true" class="w-6 h-6" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.377 2.455a1 1 0 00-.364 1.118l1.286 3.966c.3.921-.755 1.688-1.54 1.118l-3.377-2.455a1 1 0 00-1.175 0L5.58 17.03c-.785.57-1.84-.197-1.54-1.118l1.286-3.966a1 1 0 00-.364-1.118L1.585 8.373c-.783-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69L9.049 2.927z"/>
                                                    </svg>
                                                </label>
                                            @endfor
                                        </div>
                                        @error('rating')
                                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <p class="text-xs text-gray-500">Klik bintang 1 sampai 5 untuk memberi nilai.</p>
                                </div>

                                <div>
                                    <label for="content" class="block text-sm font-medium text-gray-700 mb-1.5">
                                        {{ $userComment ? 'Edit komentar Anda' : 'Tulis komentar Anda' }}
                                    </label>
                                    <textarea
                                        id="content"
                                        name="content"
                                        rows="3"
                                        class="w-full rounded-lg border-gray-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                                        placeholder="Bagikan pengalaman Anda setelah menerima pesanan ini"
                                        required>{{ old('content', $userComment?->content) }}</textarea>
                                    @error('content')
                                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg transition cursor-pointer">
                                        {{ $userComment ? 'Perbarui Komentar' : 'Kirim Komentar' }}
                                    </button>
                                </div>
                            </form>

                            @if($userComment)
                                <div>
                                    <form method="POST" action="{{ route('comments.destroy', [$order, $userComment]) }}" onsubmit="return confirm('Hapus komentar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 bg-red-50 hover:bg-red-100 text-red-700 text-sm font-medium rounded-lg transition cursor-pointer">
                                            Hapus Komentar
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @else
                            <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-gray-600">
                                Komentar baru bisa ditambahkan setelah status pesanan berubah menjadi <span class="font-semibold text-gray-900">diterima</span>.
                            </div>
                        @endif

                        @if($order->comments->count() > 0)
                            <div class="space-y-3 pt-2 border-t border-gray-100">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Riwayat Komentar</h3>

                                <div class="space-y-3">
                                    @foreach($order->comments as $comment)
                                        <div class="rounded-lg border border-gray-200 p-4 {{ $comment->user_id === auth()->id() ? 'bg-amber-50/70 border-amber-200' : 'bg-white' }}">
                                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                                <div>
                                                    <p class="font-medium text-sm text-gray-900">{{ $comment->user->name ?? 'User' }}</p>
                                                    <p class="text-xs text-gray-500">{{ $comment->created_at->locale('id')->translatedFormat('d F Y H:i') }}</p>
                                                </div>
                                                @if($comment->user_id === auth()->id())
                                                    <span class="text-xs font-medium text-amber-700">Komentar Anda</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1 mb-2 text-amber-500">
                                                @if(!is_null($comment->rating))
                                                    @for($rating = 1; $rating <= 5; $rating++)
                                                        <svg class="w-4 h-4 inline-block {{ $comment->rating >= $rating ? 'text-amber-500' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.377 2.455a1 1 0 00-.364 1.118l1.286 3.966c.3.921-.755 1.688-1.54 1.118l-3.377-2.455a1 1 0 00-1.175 0L5.58 17.03c-.785.57-1.84-.197-1.54-1.118l1.286-3.966a1 1 0 00-.364-1.118L1.585 8.373c-.783-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69L9.049 2.927z"/>
                                                        </svg>
                                                    @endfor
                                                    <span class="ml-2 text-xs font-medium text-gray-500">{{ $comment->rating }}/5</span>
                                                @else
                                                    <span class="text-xs font-medium text-gray-500">Belum ada rating</span>
                                                @endif
                                            </div>
                                            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">{{ $comment->content }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right Column: Payment, Shipping Status & Address -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                <!-- Payment Status -->
                @if($order->payment)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-credit-card text-amber-600"></i>
                                Pembayaran
                            </h3>
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold
                                @if($order->payment->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($order->payment->status === 'processing') bg-blue-100 text-blue-800
                                @elseif($order->payment->status === 'completed') bg-green-100 text-green-800
                                @elseif(in_array($order->payment->status, ['failed', 'expired', 'cancelled'], true)) bg-red-100 text-red-800
                                @elseif($order->payment->status === 'refunded') bg-orange-100 text-orange-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ $order->payment->status_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-xs text-gray-500 mb-0.5">Gateway / Metode</p>
                                <p class="font-medium text-gray-900">{{ $order->payment->payment_gateway }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-0.5">Ref Pembayaran</p>
                                <p class="font-mono text-xs text-gray-900 break-all">{{ $order->payment->reference_number }}</p>
                            </div>
                            @if($order->payment->paid_at)
                                <div class="col-span-2">
                                    <p class="text-xs text-gray-500 mb-0.5">Tanggal Pembayaran</p>
                                    <p class="text-sm font-medium text-gray-900">{{ $order->payment->paid_at->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                                </div>
                            @endif
                        </div>

                        @if($order->payment->status === 'pending')
                            <a href="{{ route('payment.show', $order) }}" class="block mt-5 text-center bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 px-4 rounded-lg transition">
                                Lanjut ke Pembayaran
                            </a>
                        @endif
                    </div>
                @endif

                <!-- Shipping Status -->
                @if($order->shipping)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-truck text-amber-600"></i>
                                Info Pengiriman
                            </h3>
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold
                                @if($order->shipping->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif(in_array($order->shipping->status, ['picked_up', 'in_transit', 'out_for_delivery'], true)) bg-blue-100 text-blue-800
                                @elseif($order->shipping->status === 'delivered') bg-green-100 text-green-800
                                @else bg-red-100 text-red-800
                                @endif">
                                {{ $order->shipping->status_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-xs text-gray-500 mb-0.5">Kurir</p>
                                <p class="font-medium text-gray-900">{{ $order->shipping->courier_name }} - {{ $order->shipping->service }}</p>
                            </div>
                            @if($order->shipping->estimated_delivery)
                                <div>
                                    <p class="text-xs text-gray-500 mb-0.5">Perkiraan Tiba</p>
                                    <p class="font-medium text-gray-900">{{ $order->shipping->estimated_delivery->locale('id')->translatedFormat('d M Y') }}</p>
                                </div>
                            @endif
                            @if($order->shipping->tracking_number)
                                <div class="col-span-2">
                                    <p class="text-xs text-gray-500 mb-0.5">Nomor Resi</p>
                                    <p class="font-mono text-sm font-medium text-gray-900 bg-gray-50 px-3 py-2 rounded-lg border border-gray-100">{{ $order->shipping->tracking_number }}</p>
                                </div>
                            @endif
                        </div>

                        @if($order->status === 'shipped')
                            <div class="pt-4 mt-4 border-t border-gray-100">
                                <form method="POST" action="{{ route('orders.confirmDelivered', $order) }}" onsubmit="return confirm('Konfirmasi bahwa barang sudah sampai?')">
                                    @csrf
                                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-semibold py-2.5 px-4 rounded-lg transition cursor-pointer">
                                        Konfirmasi Barang Sudah Sampai
                                    </button>
                                </form>
                            </div>
                        @elseif($order->status === 'delivered')
                            <div class="pt-3 mt-4 border-t border-gray-100 text-xs text-gray-500">
                                Dikonfirmasi diterima oleh {{ $order->delivered_confirmed_by === 'admin' ? 'admin' : 'user' }}
                                @if($order->delivered_confirmed_at)
                                    pada {{ $order->delivered_confirmed_at->locale('id')->translatedFormat('d F Y, H:i') }}
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Shipping Address -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-semibold text-gray-900 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                        <i class="fas fa-map-marker-alt text-amber-600"></i>
                        Alamat Pengiriman
                    </h3>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm text-gray-700">
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Nama Penerima</p>
                            <p class="font-medium text-gray-900">{{ $order->shipping_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Nomor Telepon</p>
                            <p class="font-medium text-gray-900">{{ $order->shipping_phone }}</p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-xs text-gray-500 mb-0.5">Alamat</p>
                            <p class="font-medium text-gray-900 leading-relaxed">{{ $order->shipping_address }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Kota</p>
                            <p class="font-medium text-gray-900">{{ $order->shipping_city }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Provinsi & Kode Pos</p>
                            <p class="font-medium text-gray-900">{{ $order->shipping_province }} {{ $order->shipping_postal_code }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<x-footer />
@endsection

@push('scripts')
@if($order->payment && $order->payment->isPaid())
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.JoudahAnalytics?.trackPurchaseOnce(@json(app(\App\Services\GoogleAnalyticsService::class)->buildPurchasePayload($order)));
});
</script>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ratingInputs = Array.from(document.querySelectorAll('input[name="rating"]'));
    if (!ratingInputs.length) return;

    const labels = ratingInputs.map(i => i.closest('label'));

    function applyVisual(selected) {
        labels.forEach(label => {
            const input = label.querySelector('input[name="rating"]');
            const val = Number(input.value);
            if (!isNaN(selected) && val <= selected) {
                label.classList.add('text-amber-500');
                label.classList.remove('text-gray-300');
            } else {
                label.classList.remove('text-amber-500');
                label.classList.add('text-gray-300');
            }
        });
    }

    const checked = document.querySelector('input[name="rating"]:checked');
    const current = checked ? Number(checked.value) : 0;
    applyVisual(current);

    labels.forEach(label => {
        const input = label.querySelector('input[name="rating"]');
        const val = Number(input.value);

        label.addEventListener('click', function () {
            input.checked = true;
            applyVisual(val);
        });

        label.addEventListener('mouseenter', function () {
            applyVisual(val);
        });

        label.addEventListener('mouseleave', function () {
            const sel = Number(document.querySelector('input[name="rating"]:checked')?.value || 0);
            applyVisual(sel);
        });
    });
});
</script>
@endpush
