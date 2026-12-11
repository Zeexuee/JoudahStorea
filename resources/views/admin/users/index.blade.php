@extends('layouts.admin')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-amber-600 hover:text-amber-700 inline-flex items-center gap-2 mb-2">
                    ← Kembali ke Dashboard
                </a>
                <h1 class="text-3xl font-bold text-gray-900">Daftar Semua User</h1>
                <p class="text-gray-600 mt-1">Lihat akun pelanggan terdaftar, status verifikasi, dan ringkasan transaksinya.</p>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-4">
                <p class="text-xs font-medium text-gray-500">Total User</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $summary['total_users'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-4">
                <p class="text-xs font-medium text-gray-500">Email Terverifikasi</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ $summary['verified_users'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-4">
                <p class="text-xs font-medium text-gray-500">Pernah Bertransaksi</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $summary['customers_with_orders'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow-xs border border-gray-100 p-4">
                <p class="text-xs font-medium text-gray-500">Akun Admin</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ $summary['admin_users'] }}</p>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="p-6">
                <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Cari User</label>
                        <input type="text" name="search" id="search"
                            value="{{ request('search') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent"
                            placeholder="Nama, email, telepon, atau kota">
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-2">Peran</label>
                        <select name="role" id="role"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                            <option value="">Semua Peran</option>
                            <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Pelanggan</option>
                            <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                    </div>

                    <div>
                        <label for="verified" class="block text-sm font-medium text-gray-700 mb-2">Verifikasi Email</label>
                        <select name="verified" id="verified"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            <option value="verified" {{ request('verified') === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                            <option value="unverified" {{ request('verified') === 'unverified' ? 'selected' : '' }}>Belum Verifikasi</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium transition cursor-pointer">
                            Filter
                        </button>
                        <a href="{{ route('admin.users.index') }}" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 px-4 py-2 rounded-lg font-medium transition text-center">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">User</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Kontak</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Lokasi</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Pesanan</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Total Belanja</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Bergabung</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($users as $user)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900">{{ $user->name }}</span>
                                        @if($user->is_admin)
                                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[11px] font-semibold border border-amber-200 bg-amber-100 text-amber-800">
                                                Admin
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    {{ $user->phone ?: '-' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    @if($user->city || $user->province)
                                        {{ collect([$user->city, $user->province])->filter()->implode(', ') }}
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($user->email_verified_at)
                                        <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium border border-green-200 bg-green-100 text-green-800">
                                            Email Terverifikasi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium border border-yellow-200 bg-yellow-100 text-yellow-800">
                                            Belum Verifikasi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-semibold text-gray-900">
                                    {{ $user->orders_count }}
                                </td>
                                <td class="px-6 py-4 text-right text-sm font-semibold text-gray-900">
                                    Rp{{ number_format((int) ($user->total_spent ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $user->created_at?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-amber-600 hover:text-amber-700 font-semibold text-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                                    Tidak ada user yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
