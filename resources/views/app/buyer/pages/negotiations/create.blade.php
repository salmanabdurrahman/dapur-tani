@extends('app.buyer.layouts.app')

@section('title', 'Minta Harga Khusus - Dapur Tani')

@section('content')
    <section class="mb-8">
        <a href="{{ route('products.show', $product) }}"
            class="text-primary-600 font-semibold hover:underline flex items-center gap-1 mb-2">
            <i class='bx bx-arrow-back'></i>
            <span>Kembali ke Produk</span>
        </a>
        <h1 class="text-3xl font-extrabold text-dark">Minta Harga Khusus</h1>
        <p class="text-slate-500 mt-1">Ajukan harga khusus untuk pembelian volume besar.</p>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <form action="{{ route('buyer.negotiations.store') }}" method="POST"
                class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                {{-- Product Info --}}
                <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl mb-6">
                    <img src="{{ $product->thumbnail ? Storage::url($product->thumbnail) : asset('images/placeholder.png') }}"
                        alt="{{ $product->name }}" class="w-20 h-20 rounded-lg object-cover">
                    <div class="flex-1">
                        <h3 class="font-bold text-dark text-lg">{{ $product->name }}</h3>
                        <p class="text-slate-500">
                            {{ $product->supplier->profile->business_name ?? $product->supplier->name }}</p>
                        <p class="text-primary-600 font-bold mt-1">Rp {{ number_format($product->price, 0, ',', '.') }} /
                            {{ $product->unit }}</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <div>
                        <label for="requested_quantity" class="block font-semibold text-dark mb-2">Jumlah Pembelian</label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="requested_quantity" id="requested_quantity"
                                class="flex-1 px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                                placeholder="0" min="1" value="{{ old('requested_quantity', $product->moq ?? 100) }}"
                                required>
                            <span class="text-slate-500 font-semibold">{{ $product->unit }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Semakin besar quantity, semakin besar kemungkinan diterima.
                        </p>
                        @error('requested_quantity')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="requested_price" class="block font-semibold text-dark mb-2">Harga yang
                            Diinginkan</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">Rp</span>
                            <input type="number" name="requested_price" id="requested_price"
                                class="w-full pl-12 pr-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                                placeholder="0" min="0" step="100" value="{{ old('requested_price') }}"
                                required>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Harga normal: Rp
                            {{ number_format($product->price, 0, ',', '.') }} / {{ $product->unit }}</p>
                        @error('requested_price')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="buyer_notes" class="block font-semibold text-dark mb-2">Catatan (Opsional)</label>
                        <textarea name="buyer_notes" id="buyer_notes" rows="3"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            placeholder="Jelaskan kebutuhan Anda, misalnya frekuensi pembelian, durasi kerjasama, dll.">{{ old('buyer_notes') }}</textarea>
                        @error('buyer_notes')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex gap-4 mt-8 pt-6 border-t border-slate-200">
                    <a href="{{ route('products.show', $product) }}"
                        class="bg-slate-100 text-slate-600 font-bold px-6 py-3 rounded-lg hover:bg-slate-200 transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                        class="flex-1 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors">
                        Ajukan Harga
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-blue-50 p-6 rounded-2xl border border-blue-200">
                <h3 class="font-bold text-blue-800 mb-4 flex items-center gap-2">
                    <i class='bx bx-info-circle text-xl'></i>
                    <span>Tips Negosiasi</span>
                </h3>
                <ul class="space-y-3 text-blue-700 text-sm">
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Ajukan quantity yang realistis dan besar</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Berikan alasan yang jelas di catatan</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Supplier bisa menawar balik dengan harga berbeda</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Harga yang disetujui berlaku selama 30 hari</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
