<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;

class PaymentController extends Controller
{
    public function __construct()
    {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$clientKey    = config('services.midtrans.client_key');
        Config::$isProduction = config('services.midtrans.is_production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    // Buat Snap Token untuk Midtrans
    public function createSnapToken(Order $order)
    {
        $payment = $order->payment;

        $params = [
            'transaction_details' => [
                'order_id'     => 'ORDER-' . $order->id,
                'gross_amount' => (int) $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'phone'      => $order->phone,
            ],
            'item_details' => $order->items->map(fn($item) => [
                'id'       => $item->menu_id,
                'price'    => (int) $item->price,
                'quantity' => $item->qty,
                'name'     => $item->menu->name,
            ])->toArray(),
        ];

        $snapToken = Snap::getSnapToken($params);

        $payment->update(['midtrans_token' => $snapToken]);

        return response()->json([
            'snap_token' => $snapToken,
            'client_key' => config('services.midtrans.client_key'),
        ]);
    }

    // Customer upload bukti transfer
    public function uploadProof(Request $request, Payment $payment)
    {
        $request->validate([
            'proof_image' => 'required|image|mimes:jpg,jpeg,png|max:3072',
        ]);

        if ($payment->proof_image) {
            Storage::disk('public')->delete($payment->proof_image);
        }

        $path = $request->file('proof_image')->store('payment-proofs', 'public');

        $payment->update([
            'proof_image' => $path,
            'status'      => 'menunggu_verifikasi',
        ]);

        return response()->json([
            'message'   => 'Bukti pembayaran berhasil diunggah',
            'proof_url' => asset('storage/' . $path),
            'status'    => $payment->status,
        ]);
    }

    // Admin konfirmasi pembayaran manual
    public function verify(Request $request, Payment $payment)
    {
        $payment->update([
            'status'       => 'lunas',
            'verified_by'  => $request->user()->id,
            'payment_date' => now(),
        ]);

        $payment->order->update(['status' => 'diproses']);

        return response()->json(['message' => 'Pembayaran berhasil dikonfirmasi']);
    }

    // Admin tolak pembayaran
    public function reject(Request $request, Payment $payment)
    {
        $payment->update([
            'status'      => 'gagal',
            'verified_by' => $request->user()->id,
        ]);

        return response()->json(['message' => 'Pembayaran ditolak']);
    }

    // Webhook otomatis dari Midtrans
    public function midtransWebhook(Request $request)
    {
        $notification = new Notification();

        $serverKey   = config('services.midtrans.server_key');
        $orderId     = $notification->order_id;
        $statusCode  = $notification->status_code;
        $grossAmount = $notification->gross_amount;

        // Verifikasi signature
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if ($signature !== $notification->signature_key) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Ambil ID order dari string "ORDER-{id}"
        $realOrderId = str_replace('ORDER-', '', $orderId);
        $payment     = Payment::where('order_id', $realOrderId)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $transactionStatus = $notification->transaction_status;
        $paymentType       = $notification->payment_type;

        if ($transactionStatus === 'settlement' || $transactionStatus === 'capture') {
            $payment->update([
                'status'                  => 'lunas',
                'midtrans_transaction_id' => $notification->transaction_id,
                'payment_date'            => now(),
            ]);
            $payment->order->update(['status' => 'diproses']);

        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $payment->update(['status' => 'gagal']);
        }

        return response()->json(['message' => 'OK']);
    }
}