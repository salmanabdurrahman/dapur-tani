<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\NewOrderNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;

class MidtransWebhookController extends Controller
{
    public function __construct()
    {
        // Initialize Midtrans Config
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = config('services.midtrans.is_production', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function handle(Request $request)
    {
        $payload = $request->all();
        $serverKey = config('services.midtrans.server_key');

        try {
            // Verify signature
            $signature = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $serverKey);

            if ($signature !== $payload['signature_key']) {
                Log::error('Midtrans Webhook: Invalid signature key.');

                return response()->json([
                    'message' => 'Invalid signature'
                ], 403);
            }

            $orderId = $payload['order_id'];
            $transactionStatus = $payload['transaction_status'];
            $fraudStatus = $payload['fraud_status'] ?? 'accept';

            $order = Order::where('order_number', $orderId)->first();

            if (!$order) {
                Log::warning("Webhook Ignored: Order not found for order_id {$orderId}");

                return response()->json([
                    'message' => 'Order not found'
                ], 404);
            }

            // Idempotency check - if already processed, return success
            if ($this->isAlreadyProcessed($order, $transactionStatus)) {
                Log::info("Webhook: Order {$orderId} already processed with status {$order->status->value}");
                
                return response()->json([
                    'message' => 'Webhook already processed'
                ]);
            }

            // Only process if order is in pending_payment status
            if ($order->status->value !== 'pending_payment') {
                Log::info("Webhook Ignored: Order {$orderId} status is {$order->status->value}, not pending payment.");

                return response()->json([
                    'message' => 'Order status is not pending payment'
                ]);
            }

            // Handle different transaction statuses
            if ($transactionStatus == 'settlement' || ($transactionStatus == 'capture' && $fraudStatus == 'accept')) {
                // Payment successful
                $order->update([
                    'status' => OrderStatus::PROCESSING->value
                ]);

                $this->notifySuppliers($order);

                Log::info("Webhook Success: Order {$orderId} status updated to PROCESSING.");
                
            } elseif ($transactionStatus == 'pending') {
                // Payment pending (e.g., bank transfer, convenience store)
                // Keep order in pending_payment status
                Log::info("Webhook: Order {$orderId} payment is still pending.");
                
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                // Payment failed/cancelled - restore stock
                $this->restoreStock($order);
                
                $order->update([
                    'status' => OrderStatus::CANCELLED->value
                ]);

                Log::info("Webhook Success: Order {$orderId} cancelled and stock restored.");
                
            } else {
                // Unknown status
                Log::warning("Webhook: Unknown transaction status '{$transactionStatus}' for order {$orderId}");
            }

            return response()->json([
                'message' => 'Webhook processed successfully'
            ]);

        } catch (\Exception $e) {
            Log::error("Midtrans Webhook Error: " . $e->getMessage(), ['payload' => $payload]);
            return response()->json([
                'message' => 'Error processing webhook'
            ], 500);
        }
    }

    protected function isAlreadyProcessed(Order $order, string $transactionStatus): bool
    {
        // If order is already PROCESSING and transaction is settlement/capture
        if ($order->status->value === 'processing' && in_array($transactionStatus, ['settlement', 'capture'])) {
            return true;
        }

        // If order is already CANCELLED and transaction is cancel/deny/expire
        if ($order->status->value === 'cancelled' && in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            return true;
        }

        return false;
    }

    protected function restoreStock(Order $order): void
    {
        $order->load('items.product');
        
        foreach ($order->items as $item) {
            $product = $item->product;
            if ($product) {
                $product->increment('stock_quantity', $item->quantity);
                Log::info("Stock restored: Product #{$product->id} (+{$item->quantity})");
            }
        }
    }

    protected function notifySuppliers(Order $order): void
    {
        $order->load('items.product.supplier');
        $suppliers = $order->items->map(fn($item) => $item->product->supplier)->unique('id');

        foreach ($suppliers as $supplier) {
            if ($supplier) {
                $supplier->notify(new NewOrderNotification($order));
            }
        }
    }
}
