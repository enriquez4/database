<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return Order::where('user_id', $request->user()->id)->with('items.product')->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:COD,GCash,Card',
            'courier_id' => 'nullable|exists:users,id',
        ]);

        $user = $request->user();
        $cartItems = CartItem::where('user_id', $user->id)->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        return DB::transaction(function () use ($user, $cartItems, $request) {
            $totalAmount = $cartItems->sum(function ($item) {
                return $item->product->price * $item->quantity;
            });

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalAmount,
                'status' => 'pending',
                'order_date' => now(),
                'payment_method' => $request->input('payment_method'),
                'courier_id' => $request->input('courier_id'),
            ]);

            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->product->price,
                ]);

                // Update stock
                $item->product->decrement('stock', $item->quantity);
            }

            // Clear cart
            CartItem::where('user_id', $user->id)->delete();

            return response()->json(['message' => 'Order placed successfully', 'order' => $order]);
        });
    }

    public function courierOrders(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'logistics') {
            return response()->json(['message' => 'Forbidden. Logistics access only.'], 403);
        }

        return Order::where('courier_id', $user->id)
            ->with(['items.product', 'user'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:shipped,delivered',
        ]);

        $user = $request->user();
        $order = Order::where('id', $id)->where('courier_id', $user->id)->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found or not assigned to you'], 404);
        }

        $order->status = $request->input('status');
        $order->save();

        return response()->json(['message' => 'Order status updated', 'order' => $order]);
    }
}
