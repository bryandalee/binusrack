<?php

namespace App\Services;

/**
 * Menghitung ongkos kirim berdasarkan zona tujuan & berat total pesanan.
 * Tarif diambil dari config/binusrack.php (couriers & zones).
 */
class ShippingCalculator
{
    public function zoneFor(?string $province, ?string $city = null): ?int
    {
        $zone = config('binusrack.provinces')[$province] ?? null;

        if ($zone === null) {
            return null;
        }

        // Bogor, Depok, Tangerang & Bekasi masuk zona Jabodetabek walau provinsinya Jawa Barat/Banten.
        if (in_array($province, ['Jawa Barat', 'Banten'], true) && $city) {
            foreach (config('binusrack.jabodetabek_keywords') as $keyword) {
                if (str_contains(mb_strtolower($city), $keyword)) {
                    return 0;
                }
            }
        }

        return $zone;
    }

    /**
     * Daftar pilihan kurir yang tersedia untuk berat & zona tertentu.
     *
     * @return array<int, array{code:string,name:string,service:string,cost:int,eta:string,note:?string}>
     */
    public function quotes(float $weightKg, int $zone): array
    {
        $quotes = [];

        foreach (config('binusrack.couriers') as $code => $courier) {
            if ($quote = $this->quote($code, $weightKg, $zone)) {
                $quotes[] = $quote;
            }
        }

        usort($quotes, fn ($a, $b) => $a['cost'] <=> $b['cost']);

        return $quotes;
    }

    public function quote(string $code, float $weightKg, int $zone): ?array
    {
        $courier = config("binusrack.couriers.{$code}");

        if (! $courier || ! array_key_exists($zone, $courier['per_kg'])) {
            return null;
        }

        if ($courier['max_kg'] !== null && $weightKg > $courier['max_kg']) {
            return null;
        }

        $chargeable = max((float) $courier['min_kg'], ceil($weightKg));
        $cost = (int) (ceil($chargeable * $courier['per_kg'][$zone] / 1000) * 1000);

        return [
            'code' => $code,
            'name' => $courier['name'],
            'service' => $courier['service'],
            'cost' => $cost,
            'eta' => $courier['eta'][$zone] ?? '-',
            'note' => $courier['note'] ?? null,
        ];
    }
}
