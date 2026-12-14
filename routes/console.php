<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sapu bersih pesanan yang lewat batas waktu bayar, supaya status di admin selalu akurat
// walau tidak ada pelanggan yang membuka halaman pesanannya sendiri.
Schedule::command('orders:expire-unpaid')->hourly();
