@extends('app.buyer.layouts.app')

@section('title', 'Detail Negosiasi - Dapur Tani')

@section('content')
    <section class="mb-8">
        <a href="{{ route('buyer.negotiations.index') }}"
            class="text-primary-600 font-semibold hover:underline flex items-center gap-1 mb-2">
            <i class='bx bx-arrow-back'></i>
            <span>Kembali ke daftar negosiasi</span>
        </a>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <h1 class="text-3xl font-extrabold text-dark">Detail Negosiasi</h1>
            <span
                class="px-4 py-2 rounded-full text-sm font-bold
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
        </div>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            {{-- Product Info --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Produk</h2>
                <div class="flex items-center gap-4">
                    <img src="{{ $negotiation->product->thumbnail ? Storage::url($negotiation->product->thumbnail) : asset('images/placeholder.png') }}"
                        alt="{{ $negotiation->product->name }}" class="w-20 h-20 rounded-lg object-cover">
                    <div class="flex-1">
                        <a href="{{ route('products.show', $negotiation->product) }}"
                            class="font-bold text-dark text-lg hover:text-primary-600 transition-colors">
                            {{ $negotiation->product->name }}
                        </a>
                        <p class="text-slate-500">
                            {{ $negotiation->supplier->profile->business_name ?? $negotiation->supplier->name }}</p>
                        <p class="text-slate-600 mt-1">Harga Normal: <span class="font-bold">Rp
                                {{ number_format($negotiation->original_price, 0, ',', '.') }} /
                                {{ $negotiation->product->unit }}</span></p>
                    </div>
                </div>
            </div>

            {{-- Negotiation Details --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Detail Negosiasi</h2>
                <div class="space-y-4">
                    {{-- Buyer Request --}}
                    <div class="p-4 bg-slate-50 rounded-xl">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="px-2 py-0.5 bg-primary-100 text-primary-600 text-xs font-bold rounded">Permintaan
                                Anda</span>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <p class="text-slate-500 text-sm">Quantity</p>
                                <p class="font-bold text-dark">{{ number_format($negotiation->requested_quantity) }}
                                    {{ $negotiation->product->unit }}</p>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm">Harga Diminta</p>
                                <p class="font-bold text-primary-600">Rp
                                    {{ number_format($negotiation->requested_price, 0, ',', '.') }}</p>
                                <p class="text-xs text-green-600">Diskon
                                    {{ round((($negotiation->original_price - $negotiation->requested_price) / $negotiation->original_price) * 100, 1) }}%
                                </p>
                            </div>
                        </div>
                        @if ($negotiation->buyer_notes)
                            <div class="mt-3 pt-3 border-t border-slate-200">
                                <p class="text-slate-500 text-sm">Catatan:</p>
                                <p class="text-dark">{{ $negotiation->buyer_notes }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Counter Offer --}}
                    @if ($negotiation->counter_price)
                        <div class="p-4 bg-blue-50 rounded-xl border border-blue-200">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-600 text-xs font-bold rounded">Penawaran
                                    Supplier</span>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-blue-600 text-sm">Min. Quantity</p>
                                    <p class="font-bold text-dark">
                                        {{ number_format($negotiation->counter_min_quantity ?? $negotiation->requested_quantity) }}
                                        {{ $negotiation->product->unit }}</p>
                                </div>
                                <div>
                                    <p class="text-blue-600 text-sm">Harga Ditawarkan</p>
                                    <p class="font-bold text-blue-700">Rp
                                        {{ number_format($negotiation->counter_price, 0, ',', '.') }}</p>
                                    <p class="text-xs text-green-600">Diskon
                                        {{ round((($negotiation->original_price - $negotiation->counter_price) / $negotiation->original_price) * 100, 1) }}%
                                    </p>
                                </div>
                            </div>
                            @if ($negotiation->supplier_notes)
                                <div class="mt-3 pt-3 border-t border-blue-200">
                                    <p class="text-blue-600 text-sm">Catatan Supplier:</p>
                                    <p class="text-blue-800">{{ $negotiation->supplier_notes }}</p>
                                </div>
                            @endif

                            @if ($negotiation->status->value === 'countered')
                                <div class="flex gap-3 mt-4 pt-4 border-t border-blue-200">
                                    <form action="{{ route('buyer.negotiations.accept', $negotiation) }}" method="POST"
                                        class="flex-1">
                                        @csrf
                                        <button type="submit"
                                            class="w-full bg-green-600 text-white font-bold py-2.5 rounded-lg hover:bg-green-700 transition-colors">
                                            <i class='bx bx-check'></i> Terima Penawaran
                                        </button>
                                    </form>
                                    <form action="{{ route('buyer.negotiations.reject', $negotiation) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="bg-slate-100 text-slate-600 font-bold px-6 py-2.5 rounded-lg hover:bg-slate-200 transition-colors">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Final Deal --}}
                    @if ($negotiation->final_price && $negotiation->isValid())
                        <div class="p-4 bg-green-50 rounded-xl border border-green-200">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2 py-0.5 bg-green-100 text-green-600 text-xs font-bold rounded">Harga
                                    Disepakati</span>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <p class="text-green-600 text-sm">Min. Quantity</p>
                                    <p class="font-bold text-dark">{{ number_format($negotiation->min_quantity) }}
                                        {{ $negotiation->product->unit }}</p>
                                </div>
                                <div>
                                    <p class="text-green-600 text-sm">Harga Final</p>
                                    <p class="font-bold text-green-700 text-xl">Rp
                                        {{ number_format($negotiation->final_price, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-green-600 text-sm">Berlaku Hingga</p>
                                    <p class="font-bold text-dark">{{ $negotiation->valid_until->format('d M Y') }}</p>
                                    <p class="text-xs text-green-600">{{ $negotiation->getDaysRemaining() }} hari lagi</p>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-green-200">
                                <a href="{{ route('products.show', $negotiation->product) }}"
                                    class="inline-flex items-center gap-2 bg-green-600 text-white font-bold px-6 py-2.5 rounded-lg hover:bg-green-700 transition-colors">
                                    <i class='bx bx-cart-add'></i>
                                    Beli dengan Harga Khusus
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="lg:col-span-1 space-y-6">
            {{-- Timeline --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-dark mb-4">Timeline</h2>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="w-3 h-3 rounded-full bg-primary-600 mt-1.5"></div>
                        <div>
                            <p class="font-semibold text-dark">Permintaan Dikirim</p>
                            <p class="text-slate-500 text-sm">{{ $negotiation->created_at->format('d M Y, H:i') }}</p>
                        </div>
                    </div>
                    @if ($negotiation->counter_price)
                        <div class="flex gap-3">
                            <div class="w-3 h-3 rounded-full bg-blue-600 mt-1.5"></div>
                            <div>
                                <p class="font-semibold text-dark">Penawaran Balik</p>
                                <p class="text-slate-500 text-sm">{{ $negotiation->updated_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                    @if ($negotiation->status->value === 'accepted' || $negotiation->status->value === 'approved')
                        <div class="flex gap-3">
                            <div class="w-3 h-3 rounded-full bg-green-600 mt-1.5"></div>
                            <div>
                                <p class="font-semibold text-dark">Disepakati</p>
                                <p class="text-slate-500 text-sm">{{ $negotiation->updated_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Savings --}}
            @if ($negotiation->final_price)
                <div class="bg-green-50 p-6 rounded-2xl border border-green-200">
                    <h2 class="text-lg font-bold text-green-800 mb-2">Penghematan Anda</h2>
                    <p class="text-3xl font-bold text-green-600">{{ $negotiation->getDiscountPercentage() }}%</p>
                    <p class="text-green-700 text-sm mt-1">Hemat Rp
                        {{ number_format($negotiation->original_price - $negotiation->final_price, 0, ',', '.') }} per
                        {{ $negotiation->product->unit }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection
