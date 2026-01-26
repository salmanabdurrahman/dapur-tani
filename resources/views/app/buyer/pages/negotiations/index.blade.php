@extends('app.buyer.layouts.app')

@section('title', 'Negosiasi Harga - Dapur Tani')

@section('content')
    <section class="mb-8">
        <h1 class="text-3xl font-extrabold text-dark">Negosiasi Harga</h1>
        <p class="text-slate-500 mt-1">Kelola permintaan harga khusus untuk pembelian volume besar.</p>
    </section>

    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-6">
            <h2 class="text-xl font-bold text-dark">Daftar Negosiasi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-sm text-slate-500 font-semibold border-b-2 border-slate-200">
                    <tr>
                        <th class="p-4">Produk</th>
                        <th class="p-4">Supplier</th>
                        <th class="p-4">Qty</th>
                        <th class="p-4">Harga Normal</th>
                        <th class="p-4">Harga Diminta</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($negotiations as $negotiation)
                        <tr class="border-b border-slate-100 last:border-b-0">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $negotiation->product->thumbnail ? Storage::url($negotiation->product->thumbnail) : asset('images/placeholder.png') }}"
                                        alt="{{ $negotiation->product->name }}" class="w-12 h-12 rounded-lg object-cover">
                                    <span
                                        class="font-semibold text-dark">{{ Str::limit($negotiation->product->name, 30) }}</span>
                                </div>
                            </td>
                            <td class="p-4 text-slate-600">
                                {{ $negotiation->supplier->profile->business_name ?? $negotiation->supplier->name }}</td>
                            <td class="p-4 text-slate-600">{{ number_format($negotiation->requested_quantity) }}
                                {{ $negotiation->product->unit }}</td>
                            <td class="p-4 text-slate-600">Rp {{ number_format($negotiation->original_price, 0, ',', '.') }}
                            </td>
                            <td class="p-4">
                                @if ($negotiation->final_price)
                                    <span class="font-bold text-green-600">Rp
                                        {{ number_format($negotiation->final_price, 0, ',', '.') }}</span>
                                @elseif ($negotiation->counter_price)
                                    <span class="font-bold text-blue-600">Rp
                                        {{ number_format($negotiation->counter_price, 0, ',', '.') }}</span>
                                @else
                                    <span class="font-bold text-primary-600">Rp
                                        {{ number_format($negotiation->requested_price, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold
                                    @switch($negotiation->status->value)
                                        @case('pending') bg-amber-100 text-amber-600 @break
                                        @case('countered') bg-blue-100 text-blue-600 @break
                                        @case('approved') bg-green-100 text-green-600 @break
                                        @case('accepted') bg-green-100 text-green-600 @break
                                        @case('rejected') bg-red-100 text-red-600 @break
                                        @case('expired') bg-slate-100 text-slate-600 @break
                                    @endswitch
                                ">
                                    {{ $negotiation->status->label() }}
                                </span>
                            </td>
                            <td class="p-4">
                                <a href="{{ route('buyer.negotiations.show', $negotiation) }}"
                                    class="text-primary-600 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center p-16 text-slate-500">
                                <div class="flex flex-col items-center">
                                    <i class='bx bx-conversation text-6xl text-slate-300'></i>
                                    <p class="mt-4 font-semibold">Belum ada negosiasi harga.</p>
                                    <p class="text-sm mt-1">Minta harga khusus dari halaman produk.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($negotiations->hasPages())
            <div class="mt-6">
                {{ $negotiations->links() }}
            </div>
        @endif
    </section>
@endsection
