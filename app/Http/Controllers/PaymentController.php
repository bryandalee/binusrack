<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Input;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function show(Request $request, Order $order)
    {
        OrderController::authorizeOwner($request, $order);
        $wasPending = $order->isAwaitingPayment();
        OrderController::expireIfNeeded($order);

        if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::WaitingVerification], true)) {
            $redirect = redirect()->route('orders.show', $order);

            return $wasPending
                ? $redirect->with('error', 'Batas waktu pembayaran sudah lewat, jadi pesanan dibatalkan otomatis dan stok dikembalikan.')
                : $redirect;
        }

        return view('orders.payment', ['order' => $order->load('items')]);
    }

    public function store(Request $request, Order $order)
    {
        OrderController::authorizeOwner($request, $order);
        $wasPending = $order->isAwaitingPayment();
        OrderController::expireIfNeeded($order);

        if (! $order->isAwaitingPayment()) {
            return $this->notAwaitingPayment($order, $wasPending);
        }

        $limit = Input::uploadLimitLabel();
        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.Input::uploadLimitKb()],
        ], [
            'proof.required' => 'Unggah bukti pembayaran terlebih dahulu.',
            'proof.uploaded' => "File gagal diunggah. Pastikan ukurannya tidak lebih dari {$limit}.",
            'proof.mimes' => 'Bukti pembayaran harus berupa gambar (JPG/PNG/WEBP) atau PDF.',
            'proof.max' => "Ukuran file maksimal {$limit}.",
        ]);

        // Disimpan di disk privat (storage/app/private), hanya bisa dibuka pemilik & admin.
        $path = $request->file('proof')->store('payment-proofs', 'local');

        $order->update([
            'payment_proof' => $path,
            'status' => OrderStatus::WaitingVerification,
            'payment_note' => null,
        ]);
        $order->addTracking('Bukti pembayaran diunggah', 'Pembayaran sedang diverifikasi tim finance (maks. 1×24 jam kerja).', 'Online');

        return redirect()->route('orders.show', $order)->with('success', 'Terima kasih! Bukti pembayaran sudah kami terima dan akan segera diverifikasi.');
    }

    /**
     * Simulasi payment gateway untuk VA & QRIS.
     * Di toko sungguhan, bank/penyedia QRIS mengirim notifikasi (webhook) ke server begitu dana masuk,
     * lalu server menandai pesanan lunas. Tombol di halaman pembayaran meniru notifikasi itu.
     */
    public function simulate(Request $request, Order $order)
    {
        OrderController::authorizeOwner($request, $order);
        abort_unless(config('binusrack.payment_simulation'), 404);
        $wasPending = $order->isAwaitingPayment();
        OrderController::expireIfNeeded($order);

        if (! $order->isAwaitingPayment()) {
            return $this->notAwaitingPayment($order, $wasPending);
        }

        if (! $order->paysAutomatically()) {
            return redirect()->route('orders.payment', $order)
                ->with('error', 'Transfer bank manual dicek oleh admin, jadi tetap perlu unggah bukti transfer.');
        }

        // Update bersyarat: kalau tombol terklik dua kali, permintaan kedua tidak memproses ulang.
        $updated = Order::whereKey($order->id)
            ->where('status', OrderStatus::PendingPayment->value)
            ->update(['status' => OrderStatus::Processing->value, 'paid_at' => now(), 'payment_note' => null, 'updated_at' => now()]);

        if (! $updated) {
            return redirect()->route('orders.show', $order)->with('info', 'Pembayaran pesanan ini sudah diterima.');
        }

        $order->refresh();
        $order->addTracking(
            Order::AUTO_PAID_TITLE,
            "Pembayaran {$order->paymentMethod()['label']} terkonfirmasi otomatis oleh sistem (simulasi payment gateway). Pesanan diteruskan ke gudang untuk dikemas.",
            'Online',
        );

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pembayaran berhasil! Pesanan langsung diproses tanpa perlu unggah bukti.');
    }

    private function notAwaitingPayment(Order $order, bool $wasPending)
    {
        $message = match (true) {
            $wasPending => 'Batas waktu pembayaran sudah lewat, jadi pesanan dibatalkan otomatis dan stok dikembalikan. Silakan pesan ulang.',
            $order->status === OrderStatus::WaitingVerification => 'Bukti pembayaran sudah kami terima dan sedang diverifikasi. Tidak perlu mengunggah lagi.',
            $order->paid_at !== null => 'Pembayaran pesanan ini sudah diterima.',
            default => 'Pesanan ini tidak sedang menunggu pembayaran.',
        };

        return redirect()->route('orders.show', $order)->with($wasPending ? 'error' : 'info', $message);
    }
}
