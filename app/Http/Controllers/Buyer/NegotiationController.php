<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\NegotiationStatus;
use App\Http\Controllers\Controller;
use App\Models\PriceNegotiation;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NegotiationController extends Controller
{
    /**
     * Display list of negotiations.
     */
    public function index(): View
    {
        $negotiations = PriceNegotiation::where('buyer_id', Auth::id())
            ->with('product', 'supplier.profile')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('app.buyer.pages.negotiations.index', compact('negotiations'));
    }

    /**
     * Show the form for requesting price negotiation.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $product = Product::with('supplier.profile')->findOrFail($request->product_id);

        // Check for existing pending/active negotiation
        $existing = PriceNegotiation::where('buyer_id', Auth::id())
            ->where('product_id', $product->id)
            ->whereIn('status', [
                NegotiationStatus::PENDING,
                NegotiationStatus::COUNTERED,
                NegotiationStatus::APPROVED,
                NegotiationStatus::ACCEPTED,
            ])
            ->first();

        if ($existing) {
            return redirect()->route('buyer.negotiations.show', $existing)
                ->with('info', 'Anda sudah memiliki negosiasi aktif untuk produk ini.');
        }

        return view('app.buyer.pages.negotiations.create', compact('product'));
    }

    /**
     * Store a newly created negotiation request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'requested_quantity' => 'required|integer|min:1',
            'requested_price' => 'required|numeric|min:0',
            'buyer_notes' => 'nullable|string|max:1000',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Validate requested price is lower than original
        if ($validated['requested_price'] >= $product->price) {
            return back()->withInput()->with('error', 'Harga yang diminta harus lebih rendah dari harga normal.');
        }

        PriceNegotiation::create([
            'buyer_id' => Auth::id(),
            'supplier_id' => $product->supplier_id,
            'product_id' => $product->id,
            'requested_quantity' => $validated['requested_quantity'],
            'original_price' => $product->price,
            'requested_price' => $validated['requested_price'],
            'buyer_notes' => $validated['buyer_notes'],
            'status' => NegotiationStatus::PENDING,
        ]);

        return redirect()
            ->route('buyer.negotiations.index')
            ->with('success', 'Permintaan harga khusus berhasil dikirim ke supplier!');
    }

    /**
     * Display negotiation detail.
     */
    public function show(PriceNegotiation $negotiation): View|RedirectResponse
    {
        if ($negotiation->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.negotiations.index')
                ->with('error', 'Anda tidak memiliki akses ke data ini.');
        }

        $negotiation->load('product', 'supplier.profile');

        return view('app.buyer.pages.negotiations.show', compact('negotiation'));
    }

    /**
     * Accept counter offer from supplier.
     */
    public function accept(PriceNegotiation $negotiation): RedirectResponse
    {
        if ($negotiation->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.negotiations.index')
                ->with('error', 'Anda tidak memiliki akses ke data ini.');
        }

        if ($negotiation->status !== NegotiationStatus::COUNTERED) {
            return back()->with('error', 'Negosiasi ini tidak bisa diterima.');
        }

        $negotiation->update([
            'status' => NegotiationStatus::ACCEPTED,
            'final_price' => $negotiation->counter_price,
            'min_quantity' => $negotiation->counter_min_quantity,
            'valid_until' => now()->addDays(30),
        ]);

        return redirect()->route('buyer.negotiations.show', $negotiation)
            ->with('success', 'Penawaran diterima! Harga khusus berlaku 30 hari.');
    }

    /**
     * Reject counter offer from supplier.
     */
    public function reject(PriceNegotiation $negotiation): RedirectResponse
    {
        if ($negotiation->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.negotiations.index')
                ->with('error', 'Anda tidak memiliki akses ke data ini.');
        }

        if ($negotiation->status !== NegotiationStatus::COUNTERED) {
            return back()->with('error', 'Negosiasi ini tidak bisa ditolak.');
        }

        $negotiation->update([
            'status' => NegotiationStatus::REJECTED,
        ]);

        return redirect()->route('buyer.negotiations.index')
            ->with('success', 'Penawaran ditolak.');
    }
}
