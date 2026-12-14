<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        // Batalkan dulu pesanan yang lewat batas bayar, supaya daftar di bawah akurat
        // walau jadwal `orders:expire-unpaid` belum sempat berjalan.
        Order::expireOverdueBatch();

        $status = OrderStatus::tryFrom((string) $request->status);

        $orders = Order::with('user', 'items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->search, function ($q, $term) {
                $q->where(fn ($q) => $q->where('order_number', 'like', "%{$term}%")
                    ->orWhere('recipient_name', 'like', "%{$term}%")
                    ->orWhere('tracking_number', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(15)->withQueryString();

        $counts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'status', 'counts'));
    }

    public function show(Order $order)
    {
        $order->load('user', 'items.product', 'trackings');
        $suggestedResi = config("binusrack.couriers.{$order->courier}.tracking_prefix", 'BR')
            .now()->format('ymd').str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

        return view('admin.orders.show', compact('order', 'suggestedResi'));
    }

    public function verify(Order $order)
    {
        if (! in_array($order->status, [OrderStatus::WaitingVerification, OrderStatus::PendingPayment], true)) {
            return $this->stale($order, 'diverifikasi');
        }

        $order->update(['status' => OrderStatus::Processing, 'paid_at' => now(), 'payment_note' => null]);
        $order->addTracking('Pembayaran terverifikasi', 'Pesanan diteruskan ke gudang untuk dikemas.', 'Gudang BinusRack, Jakarta');

        return back()->with('success', 'Pembayaran diverifikasi. Pesanan masuk tahap diproses.');
    }

    public function reject(Request $request, Order $order)
    {
        if ($order->status !== OrderStatus::WaitingVerification) {
            return $this->stale($order, 'ditolak pembayarannya');
        }
        $data = $request->validate(['payment_note' => ['required', 'string', 'max:255']]);

        $order->update([
            'status' => OrderStatus::PendingPayment,
            'payment_note' => $data['payment_note'],
            'payment_deadline' => now()->addHours(config('binusrack.payment_deadline_hours')),
        ]);
        $order->addTracking('Bukti pembayaran ditolak', $data['payment_note'], 'Online');

        return back()->with('success', 'Bukti pembayaran ditolak. Pembeli diminta mengunggah ulang.');
    }

    public function ship(Request $request, Order $order)
    {
        if ($order->status !== OrderStatus::Processing) {
            return $this->stale($order, 'dikirim');
        }
        $data = $request->validate(['tracking_number' => ['required', 'string', 'max:50']]);

        $order->update(['status' => OrderStatus::Shipped, 'tracking_number' => $data['tracking_number'], 'shipped_at' => now()]);
        $order->addTracking('Pesanan dikirim', "Diserahkan ke {$order->courier_label} dengan nomor resi {$data['tracking_number']}.", 'Gudang BinusRack, Jakarta');

        return back()->with('success', 'Status diubah menjadi Dikirim.');
    }

    public function track(Request $request, Order $order)
    {
        if ($order->status !== OrderStatus::Shipped) {
            return $this->stale($order, 'diberi update pengiriman');
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $order->addTracking($data['title'], $data['description'] ?? null, $data['location'] ?? null);

        return back()->with('success', 'Update tracking ditambahkan.');
    }

    public function deliver(Order $order)
    {
        if ($order->status !== OrderStatus::Shipped) {
            return $this->stale($order, 'ditandai diterima');
        }

        $order->update(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
        $order->addTracking('Pesanan diterima', 'Diterima oleh '.$order->recipient_name.'.', $order->city);

        return back()->with('success', 'Pesanan ditandai selesai.');
    }

    public function cancel(Request $request, Order $order)
    {
        if (in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
            return $this->stale($order, 'dibatalkan');
        }
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:255']])['reason'] ?? 'Dibatalkan oleh admin.';

        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        $order->restock();
        $order->addTracking('Pesanan dibatalkan', $reason);

        return back()->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }

    /**
     * Status pesanan sudah berubah (tombol diklik dua kali, atau pembeli membatalkan di tab lain).
     * Tampilkan pesan yang jelas, bukan halaman error 422.
     */
    private function stale(Order $order, string $action)
    {
        return redirect()->route('admin.orders.show', $order)->with('error',
            "Pesanan ini tidak bisa {$action} karena statusnya sekarang {$order->status->label()}. Halaman sudah dimuat ulang dengan status terbaru.");
    }
}
