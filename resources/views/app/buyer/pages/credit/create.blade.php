@extends('app.buyer.layouts.app')

@section('title', 'Ajukan Kredit - Dapur Tani')

@section('content')
    <section class="mb-8">
        <a href="{{ route('buyer.credit.index') }}"
            class="text-primary-600 font-semibold hover:underline flex items-center gap-1 mb-2">
            <i class='bx bx-arrow-back'></i>
            <span>Kembali</span>
        </a>
        <h1 class="text-3xl font-extrabold text-dark">Ajukan Limit Kredit</h1>
        <p class="text-slate-500 mt-1">Ajukan kredit ke supplier untuk pembayaran tempo.</p>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <form action="{{ route('buyer.credit.store') }}" method="POST"
                class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                @csrf

                <div class="space-y-6">
                    @if ($selectedSupplier)
                        <input type="hidden" name="supplier_id" value="{{ $selectedSupplier->id }}">
                        <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl">
                            <img src="{{ $selectedSupplier->profile->profile_photo_path ? Storage::url($selectedSupplier->profile->profile_photo_path) : 'https://i.pravatar.cc/60?u=' . urlencode($selectedSupplier->name) }}"
                                alt="{{ $selectedSupplier->name }}" class="w-16 h-16 rounded-full">
                            <div>
                                <h3 class="font-bold text-dark text-lg">
                                    {{ $selectedSupplier->profile->business_name ?? $selectedSupplier->name }}</h3>
                                <p class="text-slate-500">
                                    {{ $selectedSupplier->profile->address ?? 'Alamat tidak tersedia' }}</p>
                            </div>
                        </div>
                    @else
                        <div>
                            <label for="supplier_id" class="block font-semibold text-dark mb-2">Pilih Supplier</label>
                            <select name="supplier_id" id="supplier_id"
                                class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                                required>
                                <option value="">-- Pilih Supplier --</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}"
                                        {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->profile->business_name ?? $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('supplier_id')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                            @if ($suppliers->isEmpty())
                                <p class="text-amber-600 text-sm mt-2">Anda sudah mengajukan kredit ke semua supplier yang
                                    tersedia.</p>
                            @endif
                        </div>
                    @endif

                    <div>
                        <label for="requested_limit" class="block font-semibold text-dark mb-2">Limit yang Diajukan</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">Rp</span>
                            <input type="number" name="requested_limit" id="requested_limit"
                                class="w-full pl-12 pr-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                                placeholder="0" min="100000" step="100000" value="{{ old('requested_limit', 1000000) }}"
                                required>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Minimal Rp 100.000</p>
                        @error('requested_limit')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="request_notes" class="block font-semibold text-dark mb-2">Catatan Pengajuan
                            (Opsional)</label>
                        <textarea name="request_notes" id="request_notes" rows="3"
                            class="w-full px-4 py-3 border-2 border-slate-200 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            placeholder="Jelaskan alasan pengajuan kredit...">{{ old('request_notes') }}</textarea>
                        @error('request_notes')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex gap-4 mt-8 pt-6 border-t border-slate-200">
                    <a href="{{ route('buyer.credit.index') }}"
                        class="bg-slate-100 text-slate-600 font-bold px-6 py-3 rounded-lg hover:bg-slate-200 transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                        class="flex-1 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors @if ($suppliers->isEmpty() && !$selectedSupplier) opacity-50 cursor-not-allowed @endif"
                        @if ($suppliers->isEmpty() && !$selectedSupplier) disabled @endif>
                        Ajukan Kredit
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-blue-50 p-6 rounded-2xl border border-blue-200">
                <h3 class="font-bold text-blue-800 mb-4 flex items-center gap-2">
                    <i class='bx bx-info-circle text-xl'></i>
                    <span>Tentang Limit Kredit</span>
                </h3>
                <ul class="space-y-3 text-blue-700 text-sm">
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Kredit memungkinkan pembelian dengan pembayaran tempo</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Jatuh tempo standar adalah 30 hari dari pembelian</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Supplier akan meninjau pengajuan Anda</span>
                    </li>
                    <li class="flex gap-2">
                        <i class='bx bx-check text-lg'></i>
                        <span>Limit dapat digunakan setelah disetujui</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
