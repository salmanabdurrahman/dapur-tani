@extends('app.buyer.layouts.app')

@section('title', 'Wishlist Saya - Dapur Tani')

@section('content')
    <section class="mb-8">
        <h1 class="text-3xl font-extrabold text-dark">Wishlist Saya</h1>
        <p class="text-slate-500 mt-1">Produk favorit yang Anda simpan untuk dibeli nanti.</p>
    </section>
    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-4">
            <h2 class="text-xl font-bold text-dark">Daftar Wishlist</h2>
            <a href="{{ route('products.index') }}"
                class="bg-primary-600 text-white font-bold px-4 py-2.5 rounded-lg hover:bg-primary-700 transition-colors flex items-center gap-2">
                <i class='bx bx-search text-xl'></i>
                <span>Jelajahi Produk</span>
            </a>
        </div>
        @if ($wishlists->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($wishlists as $wishlist)
                    <div
                        class="bg-slate-50 rounded-xl overflow-hidden border border-slate-200 group hover:shadow-lg transition-all">
                        <a href="{{ route('products.show', $wishlist->product) }}" class="block">
                            <div class="relative">
                                <img src="{{ Storage::url($wishlist->product->main_image_path) }}"
                                    alt="{{ $wishlist->product->name }}"
                                    class="w-full h-48 object-cover transition-transform duration-500 group-hover:scale-105"
                                    loading="lazy">
                                @if ($wishlist->product->stock_quantity <= 0)
                                    <div
                                        class="absolute top-2 right-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                        HABIS
                                    </div>
                                @endif
                            </div>
                        </a>
                        <div class="p-4">
                            <a href="{{ route('products.show', $wishlist->product) }}" class="block">
                                <h3
                                    class="text-lg font-bold text-dark mb-1 truncate hover:text-primary-600 transition-colors">
                                    {{ $wishlist->product->name }}
                                </h3>
                            </a>
                            <p class="text-slate-500 text-sm mb-2 truncate">
                                {{ $wishlist->product->category->name }}
                            </p>
                            <p class="text-lg font-extrabold text-primary-600 mb-4">
                                Rp {{ number_format($wishlist->product->price, 0, ',', '.') }}
                                <span class="text-sm font-medium text-slate-500">/ {{ $wishlist->product->unit }}</span>
                            </p>
                            <div class="flex gap-2">
                                <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $wishlist->product->id }}">
                                    <input type="hidden" name="quantity" value="{{ $wishlist->product->min_order_qty }}">
                                    <button type="submit"
                                        class="w-full bg-primary-600 text-white font-semibold px-3 py-2 rounded-lg hover:bg-primary-700 transition-colors flex items-center justify-center gap-2 @if ($wishlist->product->stock_quantity <= 0) opacity-50 cursor-not-allowed @endif"
                                        @if ($wishlist->product->stock_quantity <= 0) disabled @endif>
                                        <i class='bx bx-cart-add'></i>
                                        <span>Keranjang</span>
                                    </button>
                                </form>
                                <form action="{{ route('buyer.wishlists.destroy', $wishlist) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="bg-red-100 text-red-600 font-semibold px-3 py-2 rounded-lg hover:bg-red-200 transition-colors"
                                        title="Hapus dari wishlist">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($wishlists->hasPages())
                <nav class="mt-6 pt-6 border-t border-slate-200">
                    {{ $wishlists->links() }}
                </nav>
            @endif
        @else
            <div class="text-center py-16 text-slate-500">
                <div class="flex flex-col items-center">
                    <i class='bx bx-heart text-6xl text-slate-300'></i>
                    <p class="mt-4 font-semibold">Wishlist Anda masih kosong.</p>
                    <p class="text-sm mt-1">Tambahkan produk favorit Anda untuk memudahkan pembelian nanti.</p>
                    <a href="{{ route('products.index') }}"
                        class="mt-6 bg-primary-600 text-white font-bold px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors">
                        Jelajahi Produk
                    </a>
                </div>
            </div>
        @endif
    </section>
@endsection
