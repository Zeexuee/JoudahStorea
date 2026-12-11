@extends('layouts.admin')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Daftar Pesanan</h1>
            <p class="text-gray-600">Pantau status order, pembayaran, dan pengiriman.</p>
        </div>

        <div class="bg-white rounded-lg shadow-xs border border-gray-200 mb-6">
            <div class="p-6">
                <form action="{{ route('admin.orders.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                            Cari
                        </label>
                        <input type="text" name="search" id="search"
                            value="{{ request('search') }}"
                            class="w-full px-4 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent"
                            placeholder="No. pesanan atau nama pelanggan">
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            Status Pesanan
                        </label>
                        <select name="status" id="status" 
                            class="w-full px-4 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-2">
                            Status Pembayaran
                        </label>
                        <select name="payment_status" id="payment_status"
                            class="w-full px-4 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                            <option value="">Semua Pembayaran</option>
                            @foreach($paymentStatuses as $key => $label)
                                <option value="{{ $key }}" {{ request('payment_status') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="shipping_status" class="block text-sm font-medium text-gray-700 mb-2">
                            Status Pengiriman
                        </label>
                        <select name="shipping_status" id="shipping_status"
                            class="w-full px-4 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                            <option value="">Semua Pengiriman</option>
                            @foreach($shippingStatuses as $key => $label)
                                <option value="{{ $key }}" {{ request('shipping_status') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium transition cursor-pointer">
                            Filter
                        </button>
                        <a href="{{ route('admin.orders.index') }}" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 px-4 py-2 rounded-lg font-medium transition text-center">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-xs border border-gray-200 overflow-hidden">
            @if($orders->count())
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Order</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Pelanggan</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Tanggal</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Total</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Pesanan</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Pembayaran</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Pengiriman</th>
                                <th class="px-6 py-3 text-center text-sm font-semibold text-gray-900">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                <tr class="border-b border-gray-200 hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-amber-600">{{ $order->order_number }}</div>
                                        <div class="text-xs text-gray-500">#{{ $order->id }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $order->shipping_name }}</p>
                                            <p class="text-sm text-gray-600">{{ $order->user->email ?? '-' }}</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $order->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-gray-900">
                                        Rp{{ number_format($order->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <x-admin.status-badge type="order" :status="$order->status" :label="$statuses[$order->status] ?? $order->status" size="sm" />
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($order->payment)
                                            <x-admin.status-badge type="payment" :status="$order->payment->status" :label="$order->payment->status_label" size="sm" />
                                        @else
                                            <span class="text-gray-500 text-sm">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($order->shipping)
                                            <x-admin.status-badge type="shipping" :status="$order->shipping->status" :label="$order->shipping->status_label" size="sm" />
                                        @else
                                            <span class="text-gray-500 text-sm">Belum dibuat</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" 
                                            class="text-amber-600 hover:text-amber-700 font-medium">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $orders->links() }}
                </div>
            @else
                <div class="p-12 text-center text-gray-600">
                    Tidak ada data pesanan.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
