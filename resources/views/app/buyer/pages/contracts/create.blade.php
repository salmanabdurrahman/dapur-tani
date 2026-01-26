@extends('app.buyer.layouts.app')

@section('title', 'Buat Kontrak Farming - Dapur Tani')

@section('content')
    <section class="mb-8">
        <h1 class="text-3xl font-extrabold text-dark">Buat Kontrak Farming</h1>
        <p class="text-slate-500 mt-1">Ajukan kontrak jual-beli dengan harga terjamin kepada supplier.</p>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <form action="{{ route('buyer.contracts.store') }}" method="POST"
                class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                @csrf

                @if ($product)
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl mb-6">
                        <img src="{{ Storage::url($product->main_image_path) }}" alt="{{ $product->name }}"
                            class="w-20 h-20 object-cover rounded-lg">
                        <div>
                            <h3 class="font-bold text-dark text-lg">{{ $product->name }}</h3>
                            <p class="text-slate-500">
                                {{ $product->supplier->profile->business_name ?? $product->supplier->name }}</p>
                            <p class="text-primary-600 font-bold mt-1">Rp
                                {{ number_format($product->price, 0, ',', '.') }}/{{ $product->unit }}</p>
                        </div>
                    </div>
                @else
                    <div class="mb-6">
                        <p class="text-slate-600 mb-4">Pilih produk dari halaman produk untuk membuat kontrak.</p>
                        <a href="{{ route('products.index') }}" class="text-primary-600 font-semibold hover:underline">
                            → Jelajahi Produk
                        </a>
                    </div>
                @endif

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="total_quantity" class="block font-semibold text-dark mb-2">Total Kuantitas
                            Kontrak</label>
                        <input type="number" name="total_quantity" id="total_quantity"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            placeholder="Contoh: 1000" min="1" value="{{ old('total_quantity') }}" required>
                        @if ($product)
                            <p class="text-xs text-slate-500 mt-1">Satuan: {{ $product->unit }}</p>
                        @endif
                        @error('total_quantity')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="delivery_quantity" class="block font-semibold text-dark mb-2">Kuantitas per
                            Pengiriman</label>
                        <input type="number" name="delivery_quantity" id="delivery_quantity"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            placeholder="Contoh: 100" min="1" value="{{ old('delivery_quantity') }}" required>
                        @error('delivery_quantity')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="delivery_frequency" class="block font-semibold text-dark mb-2">Frekuensi
                            Pengiriman</label>
                        <select name="delivery_frequency" id="delivery_frequency"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            required>
                            <option value="">Pilih frekuensi</option>
                            <option value="weekly" {{ old('delivery_frequency') == 'weekly' ? 'selected' : '' }}>Mingguan
                            </option>
                            <option value="biweekly" {{ old('delivery_frequency') == 'biweekly' ? 'selected' : '' }}>2
                                Minggu Sekali</option>
                            <option value="monthly" {{ old('delivery_frequency') == 'monthly' ? 'selected' : '' }}>Bulanan
                            </option>
                        </select>
                        @error('delivery_frequency')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="agreed_price" class="block font-semibold text-dark mb-2">Harga yang Diajukan</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">Rp</span>
                            <input type="number" name="agreed_price" id="agreed_price"
                                class="w-full pl-12 pr-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                                placeholder="0" min="0" step="100"
                                value="{{ old('agreed_price', $product?->price) }}" required>
                        </div>
                        @if ($product)
                            <p class="text-xs text-slate-500 mt-1">Harga pasar saat ini: Rp
                                {{ number_format($product->price, 0, ',', '.') }}/{{ $product->unit }}</p>
                        @endif
                        @error('agreed_price')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="start_date" class="block font-semibold text-dark mb-2">Tanggal Mulai</label>
                        <input type="date" name="start_date" id="start_date"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            min="{{ now()->format('Y-m-d') }}" value="{{ old('start_date') }}" required>
                        @error('start_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_date" class="block font-semibold text-dark mb-2">Tanggal Selesai</label>
                        <input type="date" name="end_date" id="end_date"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            value="{{ old('end_date') }}" required>
                        @error('end_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6">
                    <label for="buyer_notes" class="block font-semibold text-dark mb-2">Catatan untuk Supplier
                        (Opsional)</label>
                    <textarea name="buyer_notes" id="buyer_notes" rows="3"
                        class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                        placeholder="Tulis catatan atau syarat khusus...">{{ old('buyer_notes') }}</textarea>
                    @error('buyer_notes')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-4 mt-8 pt-6 border-t border-slate-200">
                    <a href="{{ route('buyer.contracts.index') }}"
                        class="bg-slate-100 text-slate-600 font-bold px-6 py-3 rounded-lg hover:bg-slate-200 transition-colors">
                        Batal
                    </a>
                    <button type="submit" @if (!$product) disabled @endif
                        class="flex-1 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors @if (!$product) opacity-50 cursor-not-allowed @endif">
                        Simpan Draft Kontrak
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-blue-50 p-6 rounded-2xl border border-blue-200">
                <h3 class="font-bold text-blue-800 mb-4 flex items-center gap-2">
                    <i class='bx bx-info-circle text-xl'></i>
                    <span>Cara Kerja Kontrak</span>
                </h3>
                <ol class="space-y-3 text-blue-700 text-sm">
                    <li class="flex gap-2">
                        <span class="font-bold">1.</span>
                        <span>Buat draft kontrak dengan detail yang diinginkan</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="font-bold">2.</span>
                        <span>Submit kontrak ke supplier untuk persetujuan</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="font-bold">3.</span>
                        <span>Supplier review dan approve/reject kontrak</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="font-bold">4.</span>
                        <span>Setelah disetujui, pengiriman dimulai sesuai jadwal</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="font-bold">5.</span>
                        <span>Harga terkunci selama periode kontrak</span>
                    </li>
                </ol>
            </div>
        </div>
    </div>
@endsection
