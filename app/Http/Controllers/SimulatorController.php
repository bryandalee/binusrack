<?php

namespace App\Http\Controllers;

use App\Models\Product;

/**
 * Simulasi Rack 3D: pelanggan memilih rack dari katalog lalu menyusun perangkatnya
 * sendiri untuk mengecek apakah muat (slot U, kedalaman, berat, dan daya).
 * Semua perhitungan berjalan di browser (resources/js/rack-simulator.js);
 * controller ini hanya menyiapkan data rack & perangkat.
 */
class SimulatorController extends Controller
{
    public function index()
    {
        $racks = Product::whereIn('category', ['wallmount-rack', 'close-rack', 'open-rack'])
            ->orderByRaw("CASE category WHEN 'wallmount-rack' THEN 1 WHEN 'close-rack' THEN 2 ELSE 3 END")
            ->orderBy('price')
            ->get()
            ->map(fn (Product $p) => $p->simulatorSpec())
            ->filter()
            ->values();

        $devices = config('binusrack.simulator.devices');

        // Produk BinusRack yang terkait perangkat simulasi (patch panel, PDU, dll.) agar bisa langsung dibeli.
        $accessories = Product::whereIn('sku', collect($devices)->pluck('sku')->filter()->unique())
            ->get()
            ->mapWithKeys(fn (Product $p) => [$p->sku => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'inStock' => $p->in_stock,
            ]]);

        $scenarios = collect(config('binusrack.simulator.scenarios'))
            ->map(function (array $s) use ($racks) {
                $rack = $racks->firstWhere('sku', $s['rack']);

                return [...$s, 'rack' => $rack['slug'] ?? $racks->first()['slug'], 'rackName' => $rack['name'] ?? null];
            });

        return view('simulator.index', [
            'racks' => $racks,
            'racksByCategory' => $racks->groupBy('category'),
            'devices' => $devices,
            'deviceGroups' => collect($devices)->groupBy('group', preserveKeys: true),
            'accessories' => $accessories,
            'scenarios' => $scenarios,
        ]);
    }
}
