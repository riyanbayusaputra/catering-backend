<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['items.menu', 'payment'])
            ->when($request->status, fn($q) =>
                $q->where('status', $request->status))
            ->latest('created_at')
            ->paginate(15);

        return response()->json($orders);
    }

    public function show(Order $order)
    {
        return response()->json($order->load(['items.menu', 'payment']));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'   => 'required|string|max:150',
            'phone'           => 'required|string|max:20',
            'address'         => 'required|string',
            'order_date'      => 'required|date|after_or_equal:today',
            'payment_method'  => 'required|in:transfer,midtrans',
            'items'           => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.qty'     => 'required|integer|min:1',
        ]);

        $order = DB::transaction(function () use ($request) {
            $totalPrice = 0;
            $itemsData  = [];

            foreach ($request->items as $item) {
                $menu       = Menu::findOrFail($item['menu_id']);
                $subtotal   = $menu->price * $item['qty'];
                $totalPrice += $subtotal;

                $itemsData[] = [
                    'menu_id'  => $menu->id,
                    'qty'      => $item['qty'],
                    'price'    => $menu->price,
                    'subtotal' => $subtotal,
                ];
            }

            $order = Order::create([
                'customer_name' => $request->customer_name,
                'phone'         => $request->phone,
                'address'       => $request->address,
                'order_date'    => $request->order_date,
                'total_price'   => $totalPrice,
                'status'        => 'pending',
            ]);

            $order->items()->createMany($itemsData);

            Payment::create([
                'order_id' => $order->id,
                'method'   => $request->payment_method,
                'status'   => 'pending',
            ]);

            return $order;
        });

        return response()->json($order->load(['items.menu', 'payment']), 201);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,diproses,dikirim,selesai',
        ]);

        $order->update(['status' => $request->status]);
        return response()->json($order);
    }
}