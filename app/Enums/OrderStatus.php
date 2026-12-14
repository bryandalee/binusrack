<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case WaitingVerification = 'waiting_verification';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::WaitingVerification => 'Verifikasi Pembayaran',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PendingPayment => 'Selesaikan pembayaran sebelum batas waktu agar pesanan diproses.',
            self::WaitingVerification => 'Bukti pembayaran sudah kami terima dan sedang diverifikasi tim finance.',
            self::Processing => 'Pembayaran terverifikasi. Pesanan sedang disiapkan dan dikemas di gudang.',
            self::Shipped => 'Pesanan dalam perjalanan bersama kurir.',
            self::Delivered => 'Pesanan sudah diterima. Terima kasih telah berbelanja di BinusRack!',
            self::Cancelled => 'Pesanan dibatalkan.',
        };
    }

    /** Kelas Tailwind untuk badge status. */
    public function badge(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::WaitingVerification => 'bg-sky-50 text-sky-800 ring-sky-600/20',
            self::Processing => 'bg-indigo-50 text-indigo-800 ring-indigo-600/20',
            self::Shipped => 'bg-primary-50 text-primary-800 ring-primary-600/20',
            self::Delivered => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
            self::Cancelled => 'bg-rose-50 text-rose-800 ring-rose-600/20',
        };
    }

    /** Warna titik/indikator (dipakai di admin & timeline). */
    public function dot(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-500',
            self::WaitingVerification => 'bg-sky-500',
            self::Processing => 'bg-indigo-500',
            self::Shipped => 'bg-primary-500',
            self::Delivered => 'bg-emerald-500',
            self::Cancelled => 'bg-rose-500',
        };
    }

    /** Urutan langkah di progress tracker (1–5). Dibatalkan = 0. */
    public function step(): int
    {
        return match ($this) {
            self::PendingPayment => 1,
            self::WaitingVerification => 2,
            self::Processing => 3,
            self::Shipped => 4,
            self::Delivered => 5,
            self::Cancelled => 0,
        };
    }

    /** Langkah yang ditampilkan di progress tracker pelanggan. */
    public static function trackerSteps(): array
    {
        return [
            1 => ['label' => 'Pesanan Dibuat', 'icon' => 'document-text'],
            2 => ['label' => 'Pembayaran', 'icon' => 'credit-card'],
            3 => ['label' => 'Diproses', 'icon' => 'archive-box'],
            4 => ['label' => 'Dikirim', 'icon' => 'truck'],
            5 => ['label' => 'Diterima', 'icon' => 'check-circle'],
        ];
    }
}
