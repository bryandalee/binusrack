<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id', 'status',
        'recipient_name', 'recipient_phone', 'address', 'city', 'province', 'postal_code', 'notes',
        'courier', 'courier_service', 'shipping_eta', 'total_weight', 'shipping_cost', 'tracking_number',
        'payment_method', 'payment_code', 'payment_proof', 'payment_note', 'payment_deadline',
        'subtotal', 'total', 'paid_at', 'shipped_at', 'delivered_at', 'cancelled_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'total_weight' => 'decimal:2',
        'payment_deadline' => 'datetime',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(OrderTracking::class)->orderByDesc('happened_at')->orderByDesc('id');
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'BR-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    /** Konfigurasi metode pembayaran dari config/binusrack.php. */
    public function paymentMethod(): array
    {
        return config("binusrack.payment_methods.{$this->payment_method}", ['label' => $this->payment_method, 'type' => 'transfer', 'steps' => []]);
    }

    public function courierInfo(): array
    {
        return config("binusrack.couriers.{$this->courier}", ['name' => $this->courier]);
    }

    public function getCourierLabelAttribute(): string
    {
        return ($this->courierInfo()['name'] ?? $this->courier).' · '.$this->courier_service;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::PendingPayment;
    }

    /** Judul riwayat yang dicatat saat pembayaran diterima otomatis (simulasi payment gateway). */
    public const AUTO_PAID_TITLE = 'Pembayaran diterima otomatis';

    /** VA & QRIS dikonfirmasi otomatis oleh sistem; transfer manual tetap dicek admin lewat bukti. */
    public function paysAutomatically(): bool
    {
        return in_array($this->paymentMethod()['type'] ?? null, ['va', 'qris'], true);
    }

    public function canSimulatePayment(): bool
    {
        return config('binusrack.payment_simulation') && $this->isAwaitingPayment() && $this->paysAutomatically();
    }

    public function wasPaidAutomatically(): bool
    {
        return $this->paid_at !== null && $this->trackings->contains('title', self::AUTO_PAID_TITLE);
    }

    public function isPaymentExpired(): bool
    {
        return $this->isAwaitingPayment() && $this->payment_deadline && $this->payment_deadline->isPast();
    }

    /** Batalkan pesanan ini karena batas waktu pembayaran terlewati, lalu kembalikan stok. */
    public function expireForNonPayment(): void
    {
        $this->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        $this->restock();
        $this->addTracking('Pesanan dibatalkan otomatis', 'Pembayaran tidak diterima hingga batas waktu.');
    }

    /**
     * Batalkan semua pesanan yang masih menunggu pembayaran tapi sudah lewat batas waktu.
     * Dipanggil oleh jadwal `orders:expire-unpaid` dan juga dari sisi admin, supaya status
     * pesanan selalu akurat walau penjadwal (scheduler) belum sempat berjalan.
     */
    public static function expireOverdueBatch(): int
    {
        $overdue = static::where('status', OrderStatus::PendingPayment)
            ->where('payment_deadline', '<', now())
            ->get();

        $overdue->each(fn (self $order) => $order->expireForNonPayment());

        return $overdue->count();
    }

    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [OrderStatus::PendingPayment, OrderStatus::WaitingVerification], true);
    }

    public function addTracking(string $title, ?string $description = null, ?string $location = null, ?OrderStatus $status = null): OrderTracking
    {
        return $this->trackings()->create([
            'status' => ($status ?? $this->status)?->value,
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'happened_at' => now(),
        ]);
    }

    /** Kembalikan stok produk (dipakai saat pesanan dibatalkan). */
    public function restock(): void
    {
        foreach ($this->items as $item) {
            $item->product?->increment('stock', $item->quantity);
        }
    }

    /** Nama penerima disamarkan untuk halaman lacak publik, mis. "Bu*** Sa***". */
    public function getMaskedRecipientAttribute(): string
    {
        return collect(explode(' ', $this->recipient_name))
            ->map(fn ($part) => mb_substr($part, 0, 2).str_repeat('*', max(mb_strlen($part) - 2, 1)))
            ->implode(' ');
    }
}
