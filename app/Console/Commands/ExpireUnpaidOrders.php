<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Batalkan pesanan yang masih menunggu pembayaran tapi sudah lewat batas waktu, lalu kembalikan stoknya.';

    public function handle(): int
    {
        $count = Order::expireOverdueBatch();

        $this->info($count === 1
            ? '1 pesanan kedaluwarsa dibatalkan dan stoknya dikembalikan.'
            : "{$count} pesanan kedaluwarsa dibatalkan dan stoknya dikembalikan.");

        return self::SUCCESS;
    }
}
