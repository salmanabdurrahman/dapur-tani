@extends('app.buyer.layouts.app')

@section('title', 'Detail Kontrak {{ $contract->contract_number }} - Dapur Tani')

@section('content')
    <section class="mb-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <a href="{{ route('buyer.contracts.index') }}"
                    class="text-primary-600 font-semibold hover:underline flex items-center gap-1 mb-2">
                    <i class='bx bx-arrow-back'></i>
                    <span>Kembali ke daftar kontrak</span>
                </a>
                <h1 class="text-3xl font-extrabold text-dark">{{ $contract->contract_number }}</h1>
            </div>
            <span
                class="px-4 py-2 rounded-full text-sm font-bold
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
        </div>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            {{-- Product Info --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Produk</h2>
                <div class="flex items-center gap-4">
                    <img src="{{ Storage::url($contract->product->main_image_path) }}" alt="{{ $contract->product->name }}"
                        class="w-24 h-24 object-cover rounded-xl">
                    <div>
                        <a href="{{ route('products.show', $contract->product) }}"
                            class="font-bold text-dark text-lg hover:text-primary-600 transition-colors">
                            {{ $contract->product->name }}
                        </a>
                        <p class="text-slate-500">{{ $contract->product->category->name }}</p>
                        <p class="text-primary-600 font-bold mt-1">
                            Harga Pasar: Rp
                            {{ number_format($contract->product->price, 0, ',', '.') }}/{{ $contract->product->unit }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Contract Terms --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Detail Kontrak</h2>
                <dl class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-slate-500 text-sm">Total Kuantitas</dt>
                        <dd class="font-bold text-dark text-lg">{{ number_format($contract->total_quantity) }}
                            {{ $contract->product->unit }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-sm">Harga Kontrak</dt>
                        <dd class="font-bold text-primary-600 text-lg">Rp
                            {{ number_format($contract->agreed_price, 0, ',', '.') }}/{{ $contract->product->unit }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-sm">Kuantitas per Pengiriman</dt>
                        <dd class="font-bold text-dark">{{ number_format($contract->delivery_quantity) }}
                            {{ $contract->product->unit }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-sm">Frekuensi Pengiriman</dt>
                        <dd class="font-bold text-dark">{{ $contract->getFrequencyLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-sm">Periode Kontrak</dt>
                        <dd class="font-bold text-dark">{{ $contract->start_date->format('d M Y') }} -
                            {{ $contract->end_date->format('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-sm">Total Nilai Kontrak</dt>
                        <dd class="font-bold text-dark text-lg">Rp
                            {{ number_format($contract->getTotalValue(), 0, ',', '.') }}</dd>
                    </div>
                </dl>
                @if ($contract->buyer_notes)
                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <dt class="text-slate-500 text-sm mb-1">Catatan Anda</dt>
                        <dd class="text-dark">{{ $contract->buyer_notes }}</dd>
                    </div>
                @endif
                @if ($contract->supplier_notes)
                    <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                        <dt class="text-blue-600 text-sm mb-1 font-semibold">Catatan dari Supplier</dt>
                        <dd class="text-blue-800">{{ $contract->supplier_notes }}</dd>
                    </div>
                @endif
            </div>

            {{-- Progress --}}
            @if (in_array($contract->status->value, ['active', 'delivering', 'completed']))
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h2 class="text-xl font-bold text-dark mb-4">Progress Pengiriman</h2>
                    <div class="mb-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-slate-600">{{ number_format($contract->delivered_quantity) }} /
                                {{ number_format($contract->total_quantity) }} {{ $contract->product->unit }}</span>
                            <span class="font-bold text-primary-600">{{ $contract->getProgressPercentage() }}%</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-3">
                            <div class="bg-primary-600 h-3 rounded-full transition-all"
                                style="width: {{ $contract->getProgressPercentage() }}%"></div>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-4 text-center">
                        <div class="p-4 bg-slate-50 rounded-xl">
                            <p class="text-2xl font-bold text-dark">{{ $contract->deliveries_completed }}</p>
                            <p class="text-slate-500 text-sm">Pengiriman Selesai</p>
                        </div>
                        <div class="p-4 bg-slate-50 rounded-xl">
                            <p class="text-2xl font-bold text-dark">{{ $contract->getExpectedDeliveries() }}</p>
                            <p class="text-slate-500 text-sm">Total Pengiriman</p>
                        </div>
                        <div class="p-4 bg-slate-50 rounded-xl">
                            <p class="text-2xl font-bold text-primary-600">
                                {{ number_format($contract->getRemainingQuantity()) }}</p>
                            <p class="text-slate-500 text-sm">Sisa {{ $contract->product->unit }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="lg:col-span-1 space-y-6">
            {{-- Supplier Info --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Supplier</h2>
                <div class="flex items-center gap-4">
                    <img src="{{ $contract->supplier->profile->profile_photo_path ? Storage::url($contract->supplier->profile->profile_photo_path) : 'https://i.pravatar.cc/60?u=' . urlencode($contract->supplier->name) }}"
                        alt="{{ $contract->supplier->name }}" class="w-14 h-14 rounded-full border-2 border-white shadow">
                    <div>
                        <a href="{{ route('supplier.profile', $contract->supplier) }}"
                            class="font-bold text-dark hover:text-primary-600 transition-colors">
                            {{ $contract->supplier->profile->business_name ?? $contract->supplier->name }}
                        </a>
                        <p class="text-slate-500 text-sm">
                            {{ $contract->supplier->profile->address ?? 'Alamat tidak tersedia' }}</p>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            @if ($contract->status->value === 'draft')
                <div class="bg-amber-50 p-6 rounded-2xl border border-amber-200">
                    <h3 class="font-bold text-amber-800 mb-2">Kontrak Masih Draft</h3>
                    <p class="text-amber-700 text-sm mb-4">Kontrak ini belum diajukan ke supplier. Klik tombol di bawah
                        untuk mengajukan.</p>
                    <form action="{{ route('buyer.contracts.submit', $contract) }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="w-full bg-amber-600 text-white font-bold px-4 py-3 rounded-lg hover:bg-amber-700 transition-colors">
                            Ajukan ke Supplier
                        </button>
                    </form>
                </div>
            @endif

            @if ($contract->status->value === 'rejected')
                <div class="bg-red-50 p-6 rounded-2xl border border-red-200">
                    <h3 class="font-bold text-red-800 mb-2">Kontrak Ditolak</h3>
                    <p class="text-red-700 text-sm">Supplier menolak kontrak ini. Silakan buat kontrak baru dengan syarat
                        yang berbeda.</p>
                </div>
            @endif

            @if ($contract->status->value === 'pending_approval')
                <div class="bg-blue-50 p-6 rounded-2xl border border-blue-200">
                    <h3 class="font-bold text-blue-800 mb-2">Menunggu Persetujuan</h3>
                    <p class="text-blue-700 text-sm">Kontrak sedang direview oleh supplier. Anda akan mendapat notifikasi
                        saat ada update.</p>
                </div>
            @endif

            {{-- Timeline --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-dark mb-4">Timeline</h2>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="w-3 h-3 rounded-full bg-primary-600 mt-1.5"></div>
                        <div>
                            <p class="font-semibold text-dark">Kontrak Dibuat</p>
                            <p class="text-slate-500 text-sm">{{ $contract->created_at->format('d M Y, H:i') }}</p>
                        </div>
                    </div>
                    @if ($contract->approved_at)
                        <div class="flex gap-3">
                            <div class="w-3 h-3 rounded-full bg-green-600 mt-1.5"></div>
                            <div>
                                <p class="font-semibold text-dark">Disetujui Supplier</p>
                                <p class="text-slate-500 text-sm">{{ $contract->approved_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                    @if ($contract->rejected_at)
                        <div class="flex gap-3">
                            <div class="w-3 h-3 rounded-full bg-red-600 mt-1.5"></div>
                            <div>
                                <p class="font-semibold text-dark">Ditolak Supplier</p>
                                <p class="text-slate-500 text-sm">{{ $contract->rejected_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
