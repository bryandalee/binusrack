@extends('layouts.admin')

@section('title', 'Pesanan')

@section('content')
    <div class="scrollbar-none flex gap-2 overflow-x-auto">
        <a href="{{ route('admin.orders.index', request()->except('status', 'page')) }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1', 'bg-ink-900 text-white ring-ink-900' => ! $status, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $status])>Semua <span class="font-mono text-[11px] opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (\App\Enums\OrderStatus::cases() as $s)
            <a href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['status' => $s->value])) }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === $s, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $status !== $s])>
                <span class="size-1.5 rounded-full {{ $s->dot() }}"></span> {{ $s->label() }} <span class="font-mono text-[11px] opacity-60">{{ $counts[$s->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mt-4 flex gap-2">
        @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
        <input name="search" value="{{ request('search') }}" placeholder="Cari no. pesanan, nama penerima, atau resi…" aria-label="Cari pesanan" class="form-input max-w-md">
        <button class="btn btn-dark">Cari</button>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto p-2">
            <table class="table-admin">
                <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Produk</th><th>Kurir</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="hover:bg-slate-50">
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold text-ink-900 hover:text-primary-700">{{ $order->order_number }}</a><p class="text-xs text-slate-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</p></td>
                            <td>{{ $order->recipient_name }}<p class="text-xs text-slate-500">{{ $order->city }}, {{ $order->province }}</p></td>
                            <td class="max-w-56"><p class="line-clamp-1">{{ $order->items->first()?->product_name }}</p><p class="text-xs text-slate-500">{{ $order->items->sum('quantity') }} item</p></td>
                            <td class="text-slate-600">{{ $order->courierInfo()['name'] ?? $order->courier }}<p class="font-mono text-xs text-slate-500">{{ $order->tracking_number ?? 'Belum ada' }}</p></td>
                            <td class="text-right font-semibold whitespace-nowrap">{{ \App\Models\Product::rupiah($order->total) }}</td>
                            <td><x-status-badge :status="$order->status" /></td>
                            <td class="text-right"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">Kelola</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-slate-500">Tidak ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $orders->links('partials.pagination') }}</div>
@endsection
