<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    /** Lacak pesanan publik dengan nomor pesanan atau nomor resi. */
    public function index(Request $request)
    {
        $query = trim((string) $request->query('q'));
        $order = null;

        if ($query !== '') {
            // Toleran terhadap huruf kecil & spasi, mis. "br-261214-ab12 " tetap ketemu.
            $needle = mb_strtoupper(preg_replace('/\s+/', '', $query));
            $order = Order::with('trackings', 'items')
                ->whereRaw('upper(order_number) = ?', [$needle])
                ->orWhereRaw('upper(tracking_number) = ?', [$needle])
                ->first();
        }

        return view('tracking.index', compact('query', 'order'));
    }
}
