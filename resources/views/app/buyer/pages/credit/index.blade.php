@extends('app.buyer.layouts.app')

@section('title', 'Limit Kredit - Dapur Tani')

@section('content')
    <section class="mb-8">
        <h1 class="text-3xl font-extrabold text-dark">Limit Kredit</h1>
        <p class="text-slate-500 mt-1">Kelola limit kredit Anda untuk pembelian dengan pembayaran tempo.</p>
    </section>

    {{-- Summary Cards --}}
    <div class="grid sm:grid-cols-3 gap-6 mb-8">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 rounded-xl">
                    <i class='bx bx-wallet text-2xl text-primary-600'></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm">Total Limit</p>
                    <p class="text-2xl font-bold text-dark">Rp {{ number_format($totalLimit, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-red-100 rounded-xl">
                    <i class='bx bx-credit-card text-2xl text-red-600'></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm">Terpakai</p>
                    <p class="text-2xl font-bold text-red-600">Rp {{ number_format($totalUsed, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-green-100 rounded-xl">
                    <i class='bx bx-check-circle text-2xl text-green-600'></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm">Tersedia</p>
                    <p class="text-2xl font-bold text-green-600">Rp {{ number_format($totalAvailable, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Credit Limits List --}}
    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-6">
            <h2 class="text-xl font-bold text-dark">Daftar Limit Kredit</h2>
            <a href="{{ route('buyer.credit.create') }}"
                class="bg-primary-600 text-white font-bold px-4 py-2.5 rounded-lg hover:bg-primary-700 transition-colors flex items-center gap-2">
                <i class='bx bx-plus-circle text-xl'></i>
                <span>Ajukan Kredit Baru</span>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-sm text-slate-500 font-semibold border-b-2 border-slate-200">
                    <tr>
                        <th class="p-4">Supplier</th>
                        <th class="p-4">Limit</th>
                        <th class="p-4">Terpakai</th>
                        <th class="p-4">Tersedia</th>
                        <th class="p-4">Tempo</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($creditLimits as $credit)
                        <tr class="border-b border-slate-100 last:border-b-0">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $credit->supplier->profile->profile_photo_path ? Storage::url($credit->supplier->profile->profile_photo_path) : 'https://i.pravatar.cc/40?u=' . urlencode($credit->supplier->name) }}"
                                        alt="{{ $credit->supplier->name }}" class="w-10 h-10 rounded-full">
                                    <span
                                        class="font-semibold text-dark">{{ $credit->supplier->profile->business_name ?? $credit->supplier->name }}</span>
                                </div>
                            </td>
                            <td class="p-4 font-semibold text-dark">Rp
                                {{ number_format($credit->credit_limit, 0, ',', '.') }}</td>
                            <td class="p-4 text-red-600">Rp {{ number_format($credit->credit_used, 0, ',', '.') }}</td>
                            <td class="p-4 text-green-600 font-semibold">Rp
                                {{ number_format($credit->getAvailableCredit(), 0, ',', '.') }}</td>
                            <td class="p-4 text-slate-600">{{ $credit->credit_term_days }} hari</td>
                            <td class="p-4">
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold
                                    @switch($credit->status->value)
                                        @case('pending') bg-amber-100 text-amber-600 @break
                                        @case('approved') bg-green-100 text-green-600 @break
                                        @case('rejected') bg-red-100 text-red-600 @break
                                        @case('suspended') bg-slate-100 text-slate-600 @break
                                    @endswitch
                                ">
                                    {{ $credit->status->label() }}
                                </span>
                            </td>
                            <td class="p-4">
                                <a href="{{ route('buyer.credit.show', $credit) }}"
                                    class="text-primary-600 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center p-16 text-slate-500">
                                <div class="flex flex-col items-center">
                                    <i class='bx bx-wallet text-6xl text-slate-300'></i>
                                    <p class="mt-4 font-semibold">Belum ada limit kredit.</p>
                                    <p class="text-sm mt-1">Ajukan kredit ke supplier untuk pembayaran tempo.</p>
                                    <a href="{{ route('buyer.credit.create') }}"
                                        class="mt-4 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors">
                                        Ajukan Kredit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
