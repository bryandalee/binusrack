<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'sku', 'category', 'short_description', 'description',
        'specifications', 'features', 'included',
        'height', 'width', 'depth', 'load_capacity', 'material', 'warranty',
        'price', 'stock', 'weight', 'image', 'images', 'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'weight' => 'decimal:2',
        'stock' => 'integer',
        'images' => 'array',
        'specifications' => 'array',
        'features' => 'array',
        'included' => 'array',
    ];

    public const CATEGORIES = [
        'wallmount-rack' => 'Wallmount Rack',
        'close-rack' => 'Close Rack',
        'open-rack' => 'Open Rack',
        'smart-pdu' => 'Smart PDU',
        'aisle-containment' => 'Aisle Containment',
        'accessories' => 'Aksesoris',
    ];

    /** Info tambahan tiap kategori untuk tampilan (tagline & gambar sampul). */
    public const CATEGORY_DETAILS = [
        'wallmount-rack' => ['tagline' => 'Rack dinding 4U–15U untuk jaringan, CCTV & SOHO', 'image' => 'images/products/wallmount-gray-2.jpg'],
        'close-rack' => ['tagline' => 'Rack server tertutup 20U–45U untuk ruang server', 'image' => 'images/products/close-rack-chassis-1.jpg'],
        'open-rack' => ['tagline' => 'Rack terbuka 2-post & 4-post, akses kabel maksimal', 'image' => 'images/products/open-rack-front-1.jpg'],
        'smart-pdu' => ['tagline' => 'Distribusi daya dengan monitoring & kontrol jarak jauh', 'image' => 'images/products/pdu-smart-1.jpg'],
        'aisle-containment' => ['tagline' => 'Pemisahan udara panas–dingin untuk efisiensi PUE', 'image' => 'images/products/containment-inrow-1.jpg'],
        'accessories' => ['tagline' => 'Shelf, patch panel, cable manager & fan tray', 'image' => 'images/products/accessory-patch-1.jpg'],
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%")
                ->orWhere('height', 'like', "%{$term}%");
        });
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('-', ' ', $this->category));
    }

    /** Semua URL gambar produk (gabungan kolom images & image lama). */
    public function getImageUrlsAttribute(): array
    {
        $paths = array_values(array_filter(array_merge($this->images ?? [], [$this->image])));

        return array_map(fn (string $path) => str_starts_with($path, 'http') ? $path : asset($path), array_unique($paths));
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_urls[0] ?? null;
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    /**
     * Lebar × kedalaman ringkas, mis. "600×1000 mm". Hanya bila keduanya berupa
     * angka mm sederhana (bukan "3.600 mm (6 rack)" atau "600–1000 mm").
     */
    public function getFootprintAttribute(): ?string
    {
        $pattern = '/^(\d{2,4})\s*mm$/';
        if (preg_match($pattern, trim((string) $this->width), $w) && preg_match($pattern, trim((string) $this->depth), $d)) {
            return "{$w[1]}×{$d[1]} mm";
        }

        return null;
    }

    /**
     * Data rack untuk Simulasi 3D: jumlah U, dimensi, ruang pasang (usable depth),
     * dan kapasitas beban hasil parsing kolom produk. Null bila bukan rack.
     */
    public function simulatorSpec(): ?array
    {
        $types = ['wallmount-rack' => 'wallmount', 'close-rack' => 'close', 'open-rack' => 'open4'];
        $units = (int) $this->height;

        if (! isset($types[$this->category]) || $units < 1) {
            return null;
        }

        $type = $types[$this->category];
        if ($type === 'open4' && str_contains($this->name, '2-Post')) {
            $type = 'open2';
        }

        preg_match_all('/\d+/', str_replace('.', '', (string) $this->depth), $m);
        $depth = $m[0] ? max(array_map('intval', $m[0])) : 600;
        $width = (int) preg_replace('/\D/', '', (string) $this->width) ?: 600;
        $load = (int) preg_replace('/\D/', '', strtok((string) $this->load_capacity, ' ')) ?: 100;

        // Ruang pasang = kedalaman rack dikurangi ruang pintu depan/belakang & kabel.
        $usable = match ($type) {
            'wallmount' => $depth - 100,
            'close' => $depth - 180,
            'open4' => $depth - 100,
            'open2' => 500,
        };

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category_label,
            'type' => $type,
            'door' => match ($type) {
                'wallmount' => 'glass',
                'close' => str_contains(strtolower($this->name), 'glass') ? 'glass' : 'perforated',
                default => null,
            },
            'units' => $units,
            'width' => max($width, 530),
            'depth' => $type === 'open2' ? 380 : $depth,
            'usableDepth' => $usable,
            'load' => $load,
            'price' => (float) $this->price,
            'priceLabel' => $this->formatted_price,
            'image' => $this->image_url,
            'url' => route('products.show', $this),
        ];
    }

    /** Format harga apa pun ke Rupiah. */
    public static function rupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
