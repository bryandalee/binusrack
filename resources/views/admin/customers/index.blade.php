@extends('layouts.admin')

@section('title', 'Pelanggan')

@section('content')
    <form method="GET" class="flex gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau nomor HP…" aria-label="Cari pelanggan" class="form-input max-w-md">
        <button class="btn btn-dark">Cari</button>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto p-2">
            <table class="table-admin">
                <thead><tr><th>Pelanggan</th><th>Kontak</th><th class="text-center">Pesanan</th><th class="text-right">Total belanja</th><th>Bergabung</th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td><div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $customer->initials }}</span><span class="font-semibold text-ink-900">{{ $customer->name }}</span></div></td>
                            <td>{{ $customer->email }}<p class="text-xs text-slate-500">{{ $customer->phone ?? 'Belum ada' }}</p></td>
                            <td class="text-center font-mono font-semibold">{{ $customer->orders_count }}</td>
                            <td class="text-right font-semibold whitespace-nowrap">{{ \App\Models\Product::rupiah($customer->total_spent ?? 0) }}</td>
                            <td class="text-slate-500">{{ $customer->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $customers->links('partials.pagination') }}</div>
@endsection
