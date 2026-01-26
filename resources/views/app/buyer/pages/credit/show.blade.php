@extends('app.buyer.layouts.app')

@section('title', 'Detail Kredit - Dapur Tani')

@section('content')
    <section class="mb-8">
        <a href="{{ route('buyer.credit.index') }}"
            class="text-primary-600 font-semibold hover:underline flex items-center gap-1 mb-2">
            <i class='bx bx-arrow-back'></i>
            <span>Kembali ke daftar kredit</span>
        </a>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <h1 class="text-3xl font-extrabold text-dark">Detail Limit Kredit</h1>
            <span
                class="px-4 py-2 rounded-full text-sm font-bold
                @switch($credit->status->value)
                    @case('pending') bg-amber-100 text-amber-600 @break
                    @case('approved') bg-green-100 text-green-600 @break
                    @case('rejected') bg-red-100 text-red-600 @break
                    @case('suspended') bg-slate-100 text-slate-600 @break
                @endswitch
            ">
                {{ $credit->status->label() }}
            </span>
        </div>
    </section>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            {{-- Credit Summary --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Ringkasan Kredit</h2>
                <div class="grid sm:grid-cols-3 gap-4 mb-6">
                    <div class="p-4 bg-slate-50 rounded-xl text-center">
                        <p class="text-2xl font-bold text-dark">Rp {{ number_format($credit->credit_limit, 0, ',', '.') }}
                        </p>
                        <p class="text-slate-500 text-sm">Limit</p>
                    </div>
                    <div class="p-4 bg-red-50 rounded-xl text-center">
                        <p class="text-2xl font-bold text-red-600">Rp {{ number_format($credit->credit_used, 0, ',', '.') }}
                        </p>
                        <p class="text-slate-500 text-sm">Terpakai</p>
                    </div>
                    <div class="p-4 bg-green-50 rounded-xl text-center">
                        <p class="text-2xl font-bold text-green-600">Rp
                            {{ number_format($credit->getAvailableCredit(), 0, ',', '.') }}</p>
                        <p class="text-slate-500 text-sm">Tersedia</p>
                    </div>
                </div>
                <div class="mb-4">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-slate-600">Penggunaan</span>
                        <span class="font-bold text-primary-600">{{ $credit->getUsagePercentage() }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-3">
                        <div class="bg-primary-600 h-3 rounded-full transition-all"
                            style="width: {{ $credit->getUsagePercentage() }}%"></div>
                    </div>
                </div>
                <p class="text-slate-500 text-sm">Jatuh tempo pembayaran: <span
                        class="font-semibold">{{ $credit->credit_term_days }} hari</span> dari tanggal pembelian</p>
            </div>

            {{-- Transaction History --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-dark mb-4">Riwayat Transaksi</h2>
                @if ($credit->transactions->count() > 0)
                    <div class="space-y-4">
                        @foreach ($credit->transactions->sortByDesc('created_at') as $transaction)
                            <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="p-2 rounded-lg
                                        @if ($transaction->type->value === 'usage') bg-red-100 text-red-600
                                        @elseif ($transaction->type->value === 'payment') bg-green-100 text-green-600
                                        @else bg-blue-100 text-blue-600 @endif">
                                        @if ($transaction->type->value === 'usage')
                                            <i class='bx bx-minus text-xl'></i>
                                        @elseif ($transaction->type->value === 'payment')
                                            <i class='bx bx-plus text-xl'></i>
                                        @else
                                            <i class='bx bx-transfer text-xl'></i>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-semibold text-dark">{{ $transaction->type->label() }}</p>
                                        <p class="text-slate-500 text-sm">{{ $transaction->description }}</p>
                                        @if ($transaction->order)
                                            <a href="{{ route('buyer.orders.show', $transaction->order) }}"
                                                class="text-primary-600 text-xs hover:underline">
                                                Order #{{ $transaction->order->order_number }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p
                                        class="font-bold @if ($transaction->type->value === 'usage') text-red-600 @else text-green-600 @endif">
                                        @if ($transaction->type->value === 'usage')
                                        -@else+
                                        @endif
                                        Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                    </p>
                                    <p class="text-slate-500 text-xs">{{ $transaction->created_at->format('d M Y, H:i') }}
                                    </p>
                                    @if ($transaction->due_date && !$transaction->is_paid)
                                        <p
                                            class="text-xs @if ($transaction->isOverdue()) text-red-600 font-semibold @else text-amber-600 @endif">
                                            @if ($transaction->isOverdue())
                                                Jatuh tempo terlewat
                                            @else
                                                Jatuh tempo: {{ $transaction->due_date->format('d M Y') }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 text-slate-500">
                        <i class='bx bx-history text-4xl text-slate-300'></i>
                        <p class="mt-2">Belum ada transaksi.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-1 space-y-6">
            {{-- Supplier Info --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-dark mb-4">Supplier</h2>
                <div class="flex items-center gap-4">
                    <img src="{{ $credit->supplier->profile->profile_photo_path ? Storage::url($credit->supplier->profile->profile_photo_path) : 'https://i.pravatar.cc/60?u=' . urlencode($credit->supplier->name) }}"
                        alt="{{ $credit->supplier->name }}" class="w-14 h-14 rounded-full border-2 border-white shadow">
                    <div>
                        <a href="{{ route('supplier.profile', $credit->supplier) }}"
                            class="font-bold text-dark hover:text-primary-600 transition-colors">
                            {{ $credit->supplier->profile->business_name ?? $credit->supplier->name }}
                        </a>
                        <p class="text-slate-500 text-sm">
                            {{ $credit->supplier->profile->address ?? 'Alamat tidak tersedia' }}</p>
                    </div>
                </div>
            </div>

            {{-- Notes --}}
            @if ($credit->request_notes || $credit->supplier_notes)
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h2 class="text-lg font-bold text-dark mb-4">Catatan</h2>
                    @if ($credit->request_notes)
                        <div class="mb-4">
                            <p class="text-slate-500 text-sm mb-1">Catatan Anda</p>
                            <p class="text-dark">{{ $credit->request_notes }}</p>
                        </div>
                    @endif
                    @if ($credit->supplier_notes)
                        <div class="p-3 bg-blue-50 rounded-lg">
                            <p class="text-blue-600 text-sm mb-1 font-semibold">Catatan Supplier</p>
                            <p class="text-blue-800">{{ $credit->supplier_notes }}</p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Timeline --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-dark mb-4">Timeline</h2>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="w-3 h-3 rounded-full bg-primary-600 mt-1.5"></div>
                        <div>
                            <p class="font-semibold text-dark">Pengajuan Dibuat</p>
                            <p class="text-slate-500 text-sm">{{ $credit->created_at->format('d M Y, H:i') }}</p>
                        </div>
                    </div>
                    @if ($credit->approved_at)
                        <div class="flex gap-3">
                            <div class="w-3 h-3 rounded-full bg-green-600 mt-1.5"></div>
                            <div>
                                <p class="font-semibold text-dark">Disetujui</p>
                                <p class="text-slate-500 text-sm">{{ $credit->approved_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
