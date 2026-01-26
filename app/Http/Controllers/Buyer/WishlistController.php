<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WishlistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $wishlists = Auth::user()
            ->wishlists()
            ->with('product.supplier.profile', 'product.category')
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('app.buyer.pages.wishlist.index', compact('wishlists'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $user = Auth::user();
        $productId = $request->input('product_id');

        // Check if already in wishlist
        $exists = $user->wishlists()->where('product_id', $productId)->exists();

        if ($exists) {
            return back()->with('info', 'Produk sudah ada di wishlist Anda.');
        }

        $user->wishlists()->create([
            'product_id' => $productId,
        ]);

        return back()->with('success', 'Produk berhasil ditambahkan ke wishlist!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): RedirectResponse
    {
        $user = Auth::user();
        $wishlist = $user->wishlists()->findOrFail($id);
        $wishlist->delete();

        return back()->with('success', 'Produk berhasil dihapus dari wishlist.');
    }
}
