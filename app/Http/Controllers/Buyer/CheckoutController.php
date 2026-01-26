<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\CreditStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\StoreCheckoutRequest;
use App\Models\CreditLimit;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): RedirectResponse|View
    {
        $cartItems = Cart::content();
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        // Validate MOQ for all cart items
        $errors = [];
        foreach ($cartItems as $item) {
            $product = Product::find($item->id);
            if ($product) {
                $validation = $product->validateQuantity($item->qty);
                if (!$validation['valid']) {
                    $errors[] = $validation['message'];
                }
            }
        }

        if (!empty($errors)) {
            $errorMessage = 'Beberapa produk tidak memenuhi minimal pembelian:<br>' . implode('<br>', $errors);
            return redirect()->route('cart.index')->with('error', $errorMessage);
        }

        // Calculate totals per supplier and check credit availability
        $user = auth()->user();
        $supplierTotals = [];
        
        foreach ($cartItems as $item) {
            $product = Product::with('supplier.profile')->find($item->id);
            if ($product) {
                $supplierId = $product->supplier_id;
                if (!isset($supplierTotals[$supplierId])) {
                    $supplierTotals[$supplierId] = [
                        'supplier' => $product->supplier,
                        'total' => 0,
                        'credit_available' => 0,
                        'credit_limit' => null,
                        'can_use_credit' => false,
                    ];
                    
                    // Check if buyer has approved credit with this supplier
                    $creditLimit = $user->getCreditLimitForSupplier($supplierId);
                    if ($creditLimit) {
                        $supplierTotals[$supplierId]['credit_limit'] = $creditLimit;
                        $supplierTotals[$supplierId]['credit_available'] = $creditLimit->getAvailableCredit();
                    }
                }
                $supplierTotals[$supplierId]['total'] += $item->price * $item->qty;
            }
        }
        
        // Determine if credit can be used for each supplier
        foreach ($supplierTotals as $supplierId => &$data) {
            $data['can_use_credit'] = $data['credit_limit'] && $data['credit_available'] >= $data['total'];
        }

        return view('app.frontend.pages.checkout.index', compact('cartItems', 'supplierTotals'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCheckoutRequest $request): RedirectResponse|View
    {
        DB::beginTransaction();

        try {
            $user = $request->user();
            $paymentMethod = $request->input('payment_method', 'midtrans');
            $creditSuppliers = $request->input('credit_suppliers', []);

            // Re-validate MOQ before processing
            $errors = [];
            foreach (Cart::content() as $item) {
                $product = Product::find($item->id);
                if ($product) {
                    $validation = $product->validateQuantity($item->qty);
                    if (!$validation['valid']) {
                        $errors[] = $validation['message'];
                    }
                }
            }

            if (!empty($errors)) {
                DB::rollBack();
                $errorMessage = 'Beberapa produk tidak memenuhi minimal pembelian:<br>' . implode('<br>', $errors);
                return redirect()->route('cart.index')->with('error', $errorMessage);
            }

            // Calculate supplier totals for credit validation
            $supplierTotals = [];
            foreach (Cart::content() as $item) {
                $product = Product::find($item->id);
                if ($product) {
                    $supplierId = $product->supplier_id;
                    if (!isset($supplierTotals[$supplierId])) {
                        $supplierTotals[$supplierId] = 0;
                    }
                    $supplierTotals[$supplierId] += $item->price * $item->qty;
                }
            }

            // Validate credit availability for selected suppliers
            $creditUsages = [];
            foreach ($creditSuppliers as $supplierId) {
                $creditLimit = $user->getCreditLimitForSupplier($supplierId);
                if (!$creditLimit || !$creditLimit->canUseCredit($supplierTotals[$supplierId])) {
                    DB::rollBack();
                    return redirect()->route('buyer.checkout.index')
                        ->with('error', 'Kredit tidak mencukupi untuk salah satu supplier.');
                }
                $creditUsages[$supplierId] = [
                    'credit_limit' => $creditLimit,
                    'amount' => $supplierTotals[$supplierId],
                ];
            }

            // Calculate amounts
            $totalAmount = (float) Cart::total(0, '', '');
            $creditAmount = array_sum(array_column($creditUsages, 'amount'));
            $midtransAmount = $totalAmount - $creditAmount;

            // Determine order status based on payment method
            $orderStatus = $midtransAmount > 0 ? OrderStatus::PENDING_PAYMENT : OrderStatus::PROCESSING;

            $order = Order::create([
                'buyer_id' => $user->id,
                'order_number' => 'INV-' . strtoupper(uniqid()),
                'total_amount' => $totalAmount,
                'status' => $orderStatus->value,
                'shipping_address' => $user->profile->address,
            ]);

            foreach (Cart::content() as $item) {
                $order->items()->create([
                    'product_id' => $item->id,
                    'product_name' => $item->name,
                    'price_per_unit' => $item->price,
                    'quantity' => $item->qty,
                ]);

                $product = Product::find($item->id);
                if ($product) {
                    $product->decrement('stock_quantity', $item->qty);
                }
            }

            // Process credit usage
            foreach ($creditUsages as $supplierId => $usage) {
                $usage['credit_limit']->useCredit(
                    $usage['amount'],
                    $order->id,
                    'Pembelian via checkout - Order #' . $order->order_number
                );
            }

            // Only create Midtrans token if there's amount to pay
            $snapToken = null;
            if ($midtransAmount > 0) {
                $params = [
                    'transaction_details' => [
                        'order_id' => $order->order_number,
                        'gross_amount' => (int) $midtransAmount
                    ],
                    'customer_details' => [
                        'first_name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->profile->phone_number,
                    ],
                ];

                $snapToken = Snap::getSnapToken($params);
                $order->update(['snap_token' => $snapToken]);
            }

            // Notify suppliers
            $supplierIds = [];
            foreach (Cart::content() as $item) {
                $product = Product::find($item->id);
                if ($product) {
                    $supplierIds[$product->supplier_id] = true;
                }
            }
            $suppliers = User::find(array_keys($supplierIds));

            foreach ($suppliers as $supplier) {
                $supplier->notify(new NewOrderNotification($order));
            }

            DB::commit();
            Cart::destroy();

            // If fully paid with credit, show success without payment
            if ($midtransAmount <= 0) {
                return view('app.frontend.pages.checkout.credit-success', compact('order', 'creditAmount'))
                    ->with('success', 'Pesanan berhasil dibuat dengan pembayaran kredit!');
            }

            return view('app.frontend.pages.checkout.success', compact('order', 'snapToken', 'creditAmount', 'midtransAmount'))
                ->with('success', 'Checkout berhasil. Silakan selesaikan pembayaran.');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Checkout error: ', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('cart.index')->with('error', 'Terjadi kesalahan saat memproses checkout. Silakan coba lagi.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

