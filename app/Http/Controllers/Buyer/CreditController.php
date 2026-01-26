<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\CreditStatus;
use App\Http\Controllers\Controller;
use App\Models\CreditLimit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CreditController extends Controller
{
    /**
     * Display credit dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();
        
        $creditLimits = $user->buyerCreditLimits()
            ->with('supplier.profile', 'transactions')
            ->orderByDesc('created_at')
            ->get();

        $totalLimit = $creditLimits->where('status', CreditStatus::APPROVED)->sum('credit_limit');
        $totalUsed = $creditLimits->where('status', CreditStatus::APPROVED)->sum('credit_used');
        $totalAvailable = $totalLimit - $totalUsed;

        return view('app.buyer.pages.credit.index', compact('creditLimits', 'totalLimit', 'totalUsed', 'totalAvailable'));
    }

    /**
     * Show the form for requesting credit limit.
     */
    public function create(Request $request): View
    {
        $buyerId = Auth::id();
        
        $suppliers = User::where('role', '=', 'supplier')
            ->with('profile')
            ->whereDoesntHave('supplierCreditLimits', function ($query) use ($buyerId) {
                $query->where('buyer_id', $buyerId);
            })
            ->get();

        $selectedSupplier = null;
        if ($request->has('supplier_id')) {
            $selectedSupplier = User::with('profile')->findOrFail($request->supplier_id);
        }

        return view('app.buyer.pages.credit.create', compact('suppliers', 'selectedSupplier'));
    }

    /**
     * Store a newly created credit request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:users,id',
            'requested_limit' => 'required|numeric|min:100000',
            'request_notes' => 'nullable|string|max:1000',
        ]);

        $existing = CreditLimit::where('buyer_id', Auth::id())
            ->where('supplier_id', $validated['supplier_id'])
            ->first();

        if ($existing) {
            return back()->with('error', 'Anda sudah memiliki pengajuan kredit ke supplier ini.');
        }

        CreditLimit::create([
            'buyer_id' => Auth::id(),
            'supplier_id' => $validated['supplier_id'],
            'credit_limit' => $validated['requested_limit'],
            'credit_term_days' => 30,
            'status' => CreditStatus::PENDING,
            'request_notes' => $validated['request_notes'],
        ]);

        return redirect()
            ->route('buyer.credit.index')
            ->with('success', 'Pengajuan kredit berhasil dikirim ke supplier!');
    }

    /**
     * Display credit transactions for a specific limit.
     */
    public function show(CreditLimit $credit): View|RedirectResponse
    {
        if ($credit->buyer_id !== Auth::id()) {
            return redirect()->route('buyer.credit.index')
                ->with('error', 'Anda tidak memiliki akses ke data ini.');
        }

        $credit->load('supplier.profile', 'transactions.order');

        return view('app.buyer.pages.credit.show', compact('credit'));
    }
}
