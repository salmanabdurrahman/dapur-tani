@extends('app.frontend.layouts.app')

@section('title', 'Pesanan Berhasil - Dapur Tani')

@section('content')
    <main class="py-12 md:py-20 my-20">
        <section class="container mx-auto px-4">
            <div class="max-w-2xl mx-auto text-center">
                <div class="w-24 h-24 bg-green-100 rounded-full mx-auto flex items-center justify-center mb-6">
                    <i class='bx bx-check text-5xl text-green-600'></i>
                </div>
                <h1 class="text-4xl font-extrabold text-dark mb-4">Pesanan Berhasil Dibuat!</h1>
                <p class="text-slate-600 text-lg mb-8">
                    Pesanan Anda dengan nomor <span class="font-bold text-primary-600">{{ $order->order_number }}</span>
                    telah berhasil dibuat dan dibayar dengan kredit.
                </p>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 text-left mb-8">
                    <h2 class="text-xl font-bold text-dark mb-4">Detail Pembayaran</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between text-slate-600">
                            <span>Total Pesanan</span>
                            <span class="font-semibold text-dark">Rp
                                {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-green-600">
                            <span>Dibayar dengan Kredit</span>
                            <span class="font-semibold">Rp {{ number_format($creditAmount, 0, ',', '.') }}</span>
                        </div>
                        <div class="pt-3 border-t border-slate-200">
                            <div class="flex items-center gap-2 text-green-600">
                                <i class='bx bx-check-circle text-xl'></i>
                                <span class="font-semibold">Pembayaran Lunas via Kredit</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-amber-50 p-4 rounded-xl border border-amber-200 mb-8">
                    <p class="text-amber-800 text-sm">
                        <i class='bx bx-info-circle text-lg'></i>
                        Kredit akan jatuh tempo sesuai ketentuan masing-masing supplier. Pastikan untuk melakukan pembayaran
                        tepat waktu.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('buyer.orders.show', $order) }}"
                        class="bg-primary-600 text-white px-8 py-3 rounded-lg font-bold hover:bg-primary-700 transition-colors">
                        Lihat Detail Pesanan
                    </a>
                    <a href="{{ route('products.index') }}"
                        class="bg-slate-100 text-slate-700 px-8 py-3 rounded-lg font-bold hover:bg-slate-200 transition-colors">
                        Lanjut Belanja
                    </a>
                </div>
            </div>
        </section>
    </main>
@endsection
