<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'company', 'subject', 'message', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public const SUBJECTS = [
        'Konsultasi Produk',
        'Permintaan Penawaran (RFQ)',
        'Status Pesanan',
        'Garansi & Purna Jual',
        'Kerja Sama / Proyek',
        'Lainnya',
    ];

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
