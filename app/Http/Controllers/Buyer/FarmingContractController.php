<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Models\FarmingContract;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmingContractController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $contracts = Auth::user()
            ->buyerContracts()
            ->with('product', 'supplier.profile')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('app.buyer.pages.contracts.index', compact('contracts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $product = null;
        if ($request->has('product_id')) {
            $product = Product::with('supplier.profile')->findOrFail($request->product_id);
        }

        return view('app.buyer.pages.contracts.create', compact('product'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'total_quantity' => 'required|integer|min:1',
            'delivery_quantity' => 'required|integer|min:1',
            'delivery_frequency' => 'required|in:weekly,biweekly,monthly',
            'agreed_price' => 'required|numeric|min:0',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'buyer_notes' => 'nullable|string|max:1000',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        $contract = Auth::user()->buyerContracts()->create([
            'supplier_id' => $product->supplier_id,
            'product_id' => $validated['product_id'],
            'total_quantity' => $validated['total_quantity'],
            'delivery_quantity' => $validated['delivery_quantity'],
            'delivery_frequency' => $validated['delivery_frequency'],
            'agreed_price' => $validated['agreed_price'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'buyer_notes' => $validated['buyer_notes'],
            'status' => ContractStatus::DRAFT,
        ]);

        return redirect()
            ->route('buyer.contracts.show', $contract)
            ->with('success', 'Draft kontrak berhasil dibuat!');
    }

    /**
     * Display the specified resource.
     */
    public function show(FarmingContract $contract): View|RedirectResponse
    {
        if ($contract->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.contracts.index')
                ->with('error', 'Anda tidak memiliki akses ke kontrak ini.');
        }

        $contract->load('product', 'supplier.profile');

        return view('app.buyer.pages.contracts.show', compact('contract'));
    }

    /**
     * Submit contract for supplier approval.
     */
    public function submit(FarmingContract $contract): RedirectResponse
    {
        if ($contract->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.contracts.index')
                ->with('error', 'Anda tidak memiliki akses ke kontrak ini.');
        }

        if ($contract->status !== ContractStatus::DRAFT) {
            return back()->with('error', 'Kontrak sudah diajukan atau tidak dalam status draft.');
        }

        $contract->update([
            'status' => ContractStatus::PENDING_APPROVAL,
        ]);

        return back()->with('success', 'Kontrak berhasil diajukan ke supplier untuk persetujuan!');
    }
}
