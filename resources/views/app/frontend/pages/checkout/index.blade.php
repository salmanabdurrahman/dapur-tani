@extends('app.frontend.layouts.app')

@section('title', 'Proses Checkout - Dapur Tani')

@section('content')
    <main class="py-12 md:py-20 my-20">
        <section class="container mx-auto px-4">
            <h1 class="text-4xl md:text-5xl font-extrabold text-dark tracking-tight mb-10">Proses Checkout</h1>
            <form action="{{ route('buyer.checkout.store') }}" method="POST">
                @csrf
                <div class="grid lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-7 space-y-8">
                        {{-- Alamat Pengiriman --}}
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                            <h2 class="text-xl font-bold text-dark mb-4">Alamat Pengiriman</h2>
                            <div class="text-slate-600 leading-relaxed">
                                <p class="font-semibold">{{ auth()->user()->name }}</p>
                                <p>{{ auth()->user()->profile->phone_number ?? 'Nomor HP belum diisi' }}</p>
                                <p>{{ auth()->user()->profile->address ?? 'Alamat belum diisi' }}</p>
                            </div>
                            <a href="{{ route('buyer.settings.edit', ['tab' => 'profile']) }}"
                                class="text-sm font-semibold text-primary-600 hover:underline mt-2 inline-block">Lengkapi
                                Data Diri</a>
                        </div>

                        {{-- Metode Pembayaran per Supplier --}}
                        @if (count($supplierTotals) > 0)
                            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                                <h2 class="text-xl font-bold text-dark mb-4">Metode Pembayaran</h2>
                                <div class="space-y-4">
                                    @foreach ($supplierTotals as $supplierId => $data)
                                        <div class="p-4 bg-slate-50 rounded-xl">
                                            <div class="flex items-center justify-between mb-3">
                                                <div class="flex items-center gap-3">
                                                    <img src="{{ $data['supplier']->profile->profile_photo_path ? Storage::url($data['supplier']->profile->profile_photo_path) : 'https://i.pravatar.cc/40?u=' . urlencode($data['supplier']->name) }}"
                                                        alt="{{ $data['supplier']->name }}" class="w-10 h-10 rounded-full">
                                                    <div>
                                                        <p class="font-semibold text-dark">
                                                            {{ $data['supplier']->profile->business_name ?? $data['supplier']->name }}
                                                        </p>
                                                        <p class="text-sm text-slate-500">Subtotal: Rp
                                                            {{ number_format($data['total'], 0, ',', '.') }}</p>
                                                    </div>
                                                </div>
                                            </div>

                                            @if ($data['can_use_credit'])
                                                <div
                                                    class="flex items-center gap-3 p-3 bg-green-50 border border-green-200 rounded-lg">
                                                    <input type="checkbox" name="credit_suppliers[]"
                                                        value="{{ $supplierId }}" id="credit_{{ $supplierId }}"
                                                        class="w-5 h-5 text-green-600 border-slate-300 rounded focus:ring-green-500">
                                                    <label for="credit_{{ $supplierId }}" class="flex-1 cursor-pointer">
                                                        <span class="font-semibold text-green-700">Bayar dengan
                                                            Kredit</span>
                                                        <p class="text-sm text-green-600">
                                                            Kredit tersedia: Rp
                                                            {{ number_format($data['credit_available'], 0, ',', '.') }}
                                                            (Limit: Rp
                                                            {{ number_format($data['credit_limit']->credit_limit, 0, ',', '.') }})
                                                        </p>
                                                    </label>
                                                </div>
                                            @elseif ($data['credit_limit'])
                                                <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                                    <p class="text-amber-700 text-sm">
                                                        <i class='bx bx-info-circle'></i>
                                                        Kredit tidak mencukupi. Tersedia: Rp
                                                        {{ number_format($data['credit_available'], 0, ',', '.') }}
                                                    </p>
                                                </div>
                                            @else
                                                <div class="p-3 bg-slate-100 rounded-lg">
                                                    <p class="text-slate-500 text-sm">
                                                        <i class='bx bx-credit-card'></i>
                                                        Pembayaran via Midtrans
                                                    </p>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                <p class="text-xs text-slate-500 mt-4">
                                    <i class='bx bx-info-circle'></i>
                                    Produk tanpa kredit akan dibayar melalui Midtrans.
                                </p>
                            </div>
                        @endif
                    </div>
                    <div class="lg:col-span-5">
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 lg:sticky lg:top-28">
                            <h2 class="text-xl font-bold text-dark mb-4">Ringkasan Pesanan</h2>
                            <div class="space-y-3 text-slate-600">
                                <div class="flex justify-between"><span>Subtotal</span><span
                                        class="font-semibold text-dark">Rp
                                        {{ Gloudemans\Shoppingcart\Facades\Cart::total(0, ',', '.') }}</span>
                                </div>
                                <div
                                    class="flex justify-between pt-4 border-t border-slate-200 text-lg font-bold text-dark">
                                    <span>Total</span><span>Rp
                                        {{ Gloudemans\Shoppingcart\Facades\Cart::total(0, ',', '.') }}</span>
                                </div>
                            </div>
                            <button type="submit"
                                class="mt-6 w-full block text-center bg-primary-600 text-white py-3.5 rounded-lg text-lg font-bold hover:bg-primary-700 transition-colors">Buat
                                Pesanan & Bayar</button>
                        </div>
                    </div>
                </div>
            </form>
        </section>
    </main>
@endsection
