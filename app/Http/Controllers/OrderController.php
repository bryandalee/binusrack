<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        // Batalkan otomatis pesanan pengguna ini yang lewat batas bayar, sebelum ditampilkan.
        $request->user()->orders()->where('status', OrderStatus::PendingPayment)
            ->where('payment_deadline', '<', now())->get()
            ->each(fn (Order $order) => $order->expireForNonPayment());

        $orders = $request->user()->orders()
            ->with('items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $counts = $request->user()->orders()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('orders.index', compact('orders', 'status', 'counts'));
    }

    public function show(Request $request, Order $order)
    {
        self::authorizeOwner($request, $order);
        self::expireIfNeeded($order);

        return view('orders.show', ['order' => $order->load('items.product', 'trackings')]);
    }

    public function cancel(Request $request, Order $order)
    {
        self::authorizeOwner($request, $order);
        self::expireIfNeeded($order);

        // Halaman lama masih terbuka sementara status sudah berubah (sudah dibatalkan / sudah diproses admin).
        if (! $order->canBeCancelledByCustomer()) {
            return redirect()->route('orders.show', $order)->with('error', $order->status === OrderStatus::Cancelled
                ? 'Pesanan ini sudah dibatalkan sebelumnya.'
                : 'Pesanan sudah '.mb_strtolower($order->status->label()).', jadi tidak bisa dibatalkan lagi. Hubungi CS bila perlu bantuan.');
        }

        $paid = $order->status === OrderStatus::WaitingVerification;
        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        $order->restock();
        $order->addTracking('Pesanan dibatalkan', 'Dibatalkan oleh pembeli.'.($paid ? ' Dana yang sudah ditransfer akan dikembalikan.' : ''));

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan '.$order->order_number.' telah dibatalkan.'
            .($paid ? ' Dana yang sudah ditransfer akan dikembalikan tim finance dalam 3×24 jam kerja (simulasi).' : ''));
    }

    public function complete(Request $request, Order $order)
    {
        self::authorizeOwner($request, $order);

        if ($order->status !== OrderStatus::Shipped) {
            return redirect()->route('orders.show', $order)->with('error', $order->status === OrderStatus::Delivered
                ? 'Pesanan ini sudah dikonfirmasi diterima.'
                : 'Konfirmasi penerimaan hanya bisa dilakukan setelah pesanan dikirim.');
        }

        $order->update(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
        $order->addTracking('Pesanan diterima', 'Penerimaan dikonfirmasi oleh pembeli.', $order->city);

        return back()->with('success', 'Terima kasih! Pesanan telah dikonfirmasi diterima.');
    }

    /** Menampilkan bukti pembayaran (file privat) hanya untuk pemilik pesanan atau admin. */
    public function proof(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 404);
        abort_unless($order->payment_proof && Storage::disk('local')->exists($order->payment_proof), 404);

        return Storage::disk('local')->response($order->payment_proof);
    }

    public static function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }

    /** Batalkan otomatis pesanan yang melewati batas waktu pembayaran. */
    public static function expireIfNeeded(Order $order): void
    {
        if ($order->isPaymentExpired()) {
            $order->expireForNonPayment();
        }
    }
}
