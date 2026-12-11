@extends('layouts.admin')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 space-y-6">
        <div>
            <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-amber-600 hover:text-amber-700 inline-flex items-center gap-2 mb-2">
                ← Kembali ke Daftar User
            </a>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-3xl font-bold text-gray-900">{{ $user->name }}</h1>
                @if($user->is_admin)
                    <span class="inline-flex items-center whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold border border-amber-200 bg-amber-100 text-amber-800">Admin</span>
                @else
                    <span class="inline-flex items-center whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold border border-gray-200 bg-gray-100 text-gray-700">Pelanggan</span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-1">
                Bergabung pada {{ $user->created_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}
            </p>
        </div>

        <!-- User Summary Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-5">
                <p class="text-xs font-medium text-gray-500">Total Pesanan</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $userStats['total_orders'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-5">
                <p class="text-xs font-medium text-gray-500">Pesanan Dibayar / Selesai</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ $userStats['paid_orders'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-5">
                <p class="text-xs font-medium text-gray-500">Total Belanja</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">Rp{{ number_format($userStats['total_spent'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Profile & Address Info -->
            <div class="lg:col-span-4 bg-white rounded-lg shadow p-6 space-y-4">
                <h2 class="text-lg font-bold text-gray-900 pb-3 border-b border-gray-100">Informasi Akun &amp; Alamat</h2>

                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-gray-500">Email</p>
                        <p class="font-medium text-gray-900 break-all">{{ $user->email }}</p>
                        @if($user->email_verified_at)
                            <span class="inline-flex items-center whitespace-nowrap mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border border-green-200 bg-green-100 text-green-800">
                                Terverifikasi ({{ $user->email_verified_at->format('d M Y') }})
                            </span>
                        @else
                            <span class="inline-flex items-center whitespace-nowrap mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border border-yellow-200 bg-yellow-100 text-yellow-800">
                                Belum Verifikasi
                            </span>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Nomor Telepon</p>
                        <p class="font-medium text-gray-900">{{ $user->phone ?: '-' }}</p>
                        @if($user->phone_verified_at)
                            <span class="inline-flex items-center whitespace-nowrap mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border border-green-200 bg-green-100 text-green-800">
                                WhatsApp Terverifikasi
                            </span>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Alamat Lengkap</p>
                        <p class="font-medium text-gray-900">{{ $user->address ?: '-' }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-xs text-gray-500">Kota</p>
                            <p class="font-medium text-gray-900">{{ $user->city ?: '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Provinsi &amp; Kode Pos</p>
                            <p class="font-medium text-gray-900">{{ trim(($user->province ?? '') . ' ' . ($user->postal_code ?? '')) ?: '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Orders Table -->
            <div class="lg:col-span-8 bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-900">Riwayat Pesanan User</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-600">No. Pesanan</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-600">Tanggal</th>
                                <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-600">Item</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-600">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-600">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($orders as $order)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 font-semibold text-amber-600 text-sm">{{ $order->order_number }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $order->created_at->format('d M Y H:i') }}</td>
                                    <td class="px-6 py-4 text-center text-sm text-gray-900">{{ $order->items_count }}</td>
                                    <td class="px-6 py-4 text-right font-semibold text-sm text-gray-900">
                                        Rp{{ number_format($order->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <x-admin.status-badge type="order" :status="$order->status" :label="$order->status_label" size="sm" />
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-amber-600 hover:text-amber-700 font-semibold text-sm">
                                            Lihat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        User ini belum memiliki pesanan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($orders->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
