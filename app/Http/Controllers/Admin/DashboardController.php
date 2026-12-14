<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const PAID = ['processing', 'shipped', 'delivered'];

    public function __invoke()
    {
        // Batalkan dulu pesanan yang lewat batas bayar, supaya statistik di bawah akurat
        // walau jadwal `orders:expire-unpaid` belum sempat berjalan.
        Order::expireOverdueBatch();

        $stats = [
            'revenue' => Order::whereIn('status', self::PAID)->sum('total'),
            'revenue_month' => Order::whereIn('status', self::PAID)->where('created_at', '>=', now()->startOfMonth())->sum('total'),
            'orders' => Order::count(),
            'to_verify' => Order::where('status', OrderStatus::WaitingVerification)->count(),
            'to_ship' => Order::where('status', OrderStatus::Processing)->count(),
            'awaiting_payment' => Order::where('status', OrderStatus::PendingPayment)->count(),
            'customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'products' => Product::count(),
            'low_stock' => Product::where('stock', '<', 5)->count(),
            'unread' => ContactMessage::whereNull('read_at')->count(),
        ];

        // Grafik pendapatan 14 hari terakhir (pesanan yang sudah dibayar).
        $paidOrders = Order::whereIn('status', self::PAID)
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['total', 'created_at']);

        $chart = collect(range(13, 0))->map(function ($daysAgo) use ($paidOrders) {
            $day = Carbon::today()->subDays($daysAgo);

            return [
                'label' => $day->translatedFormat('d M'),
                'short' => $day->format('d'),
                'total' => (float) $paidOrders->filter(fn ($o) => $o->created_at->isSameDay($day))->sum('total'),
            ];
        });

        $statusBreakdown = collect(OrderStatus::cases())->map(fn (OrderStatus $s) => [
            'status' => $s,
            'total' => Order::where('status', $s)->count(),
        ]);

        $topProducts = OrderItem::selectRaw('product_name, product_sku, product_image, sum(quantity) as qty, sum(subtotal) as revenue')
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::PAID))
            ->groupBy('product_name', 'product_sku', 'product_image')
            ->orderByDesc('qty')->take(5)->get();

        $recentOrders = Order::with('user')->latest()->take(6)->get();
        $lowStock = Product::where('stock', '<', 5)->orderBy('stock')->take(5)->get();

        return view('admin.dashboard', compact('stats', 'chart', 'statusBreakdown', 'topProducts', 'recentOrders', 'lowStock'));
    }
}
