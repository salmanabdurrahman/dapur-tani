@extends('app.buyer.layouts.app')

@section('title', 'Kontrak Farming Saya - Dapur Tani')

@section('content')
    <section class="mb-8">
        <h1 class="text-3xl font-extrabold text-dark">Kontrak Farming</h1>
        <p class="text-slate-500 mt-1">Kelola kontrak jual-beli jangka panjang dengan supplier.</p>
    </section>
    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-6">
            <h2 class="text-xl font-bold text-dark">Daftar Kontrak</h2>
            <a href="{{ route('buyer.contracts.create') }}"
                class="bg-primary-600 text-white font-bold px-4 py-2.5 rounded-lg hover:bg-primary-700 transition-colors flex items-center gap-2">
                <i class='bx bx-plus-circle text-xl'></i>
                <span>Buat Kontrak Baru</span>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-sm text-slate-500 font-semibold border-b-2 border-slate-200">
                    <tr>
                        <th class="p-4">No. Kontrak</th>
                        <th class="p-4">Produk</th>
                        <th class="p-4">Supplier</th>
                        <th class="p-4">Total Kuantitas</th>
                        <th class="p-4">Harga</th>
                        <th class="p-4">Progress</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contracts as $contract)
                        <tr class="border-b border-slate-100 last:border-b-0">
                            <td class="p-4 font-semibold text-dark">{{ $contract->contract_number }}</td>
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ Storage::url($contract->product->main_image_path) }}"
                                        alt="{{ $contract->product->name }}" class="w-10 h-10 object-cover rounded-lg">
                                    <span class="text-slate-700">{{ $contract->product->name }}</span>
                                </div>
                            </td>
                            <td class="p-4 text-slate-600">
                                {{ $contract->supplier->profile->business_name ?? $contract->supplier->name }}</td>
                            <td class="p-4 text-slate-600">{{ number_format($contract->total_quantity) }}
                                {{ $contract->product->unit }}</td>
                            <td class="p-4 text-slate-600">Rp
                                {{ number_format($contract->agreed_price, 0, ',', '.') }}/{{ $contract->product->unit }}
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-24 bg-slate-200 rounded-full h-2">
                                        <div class="bg-primary-600 h-2 rounded-full"
                                            style="width: {{ $contract->getProgressPercentage() }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ $contract->getProgressPercentage() }}%</span>
                                </div>
                            </td>
                            <td class="p-4">
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold
                                    @switch($contract->status->value)
                                        @case('draft') bg-slate-100 text-slate-600 @break
                                        @case('pending_approval') bg-amber-100 text-amber-600 @break
                                        @case('approved') bg-blue-100 text-blue-600 @break
                                        @case('rejected') bg-red-100 text-red-600 @break
                                        @case('active') bg-primary-100 text-primary-600 @break
                                        @case('delivering') bg-cyan-100 text-cyan-600 @break
                                        @case('completed') bg-green-100 text-green-600 @break
                                        @case('cancelled') bg-red-100 text-red-600 @break
                                    @endswitch
                                ">
                                    {{ $contract->status->label() }}
                                </span>
                            </td>
                            <td class="p-4">
                                <a href="{{ route('buyer.contracts.show', $contract) }}"
                                    class="text-primary-600 font-semibold hover:underline">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center p-16 text-slate-500">
                                <div class="flex flex-col items-center">
                                    <i class='bx bx-file text-6xl text-slate-300'></i>
                                    <p class="mt-4 font-semibold">Belum ada kontrak farming.</p>
                                    <a href="{{ route('buyer.contracts.create') }}"
                                        class="mt-4 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors">
                                        Buat Kontrak Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @if ($contracts->hasPages())
                <nav class="mt-6 pt-6 border-t border-slate-200">
                    {{ $contracts->links() }}
                </nav>
            @endif
        </div>
    </section>
@endsection
