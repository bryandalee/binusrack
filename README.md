# BinusRack

Website toko online rack server untuk tugas mata kuliah Pemrograman Web. Pembeli bisa melihat produk, belanja,
membayar, dan melacak pesanan, sedangkan admin mengelola produk dan pesanan. Kami juga menambahkan fitur simulasi
rack 3D untuk mengecek apakah server muat di rack yang dipilih sebelum membeli.

![Beranda](docs/screenshots/01-beranda.jpg)

## Anggota Kelompok

| Nama | NIM |
|---|---|
| Artika Nethania Joana Benedict Sompie | 2802455350 |
| Betrand Juniko | 2802426735 |
| Bryan Dale | 2802430146 |
| Clark Christopher Sompie | 2802520860 |
| David Fernando | 2802455584 |
| Nicholas | 2802424326 |

## Fitur

- Katalog produk dengan pencarian dan filter
- Keranjang, checkout, dan ongkos kirim otomatis
- Pembayaran VA / QRIS (simulasi) dan transfer bank dengan upload bukti
- Riwayat dan lacak pesanan
- Halaman admin untuk mengelola produk dan pesanan
- Simulasi rack 3D

Dibuat dengan Laravel 13, SQLite, Tailwind CSS, Alpine.js, dan Three.js.

## Cara Menjalankan

Butuh PHP 8.3 atau lebih baru (XAMPP juga bisa), Composer, dan Node.js 20.19 atau lebih baru. Pastikan extension
`pdo_sqlite`, `sqlite3`, `fileinfo`, dan `zip` aktif di `php.ini` (hapus tanda `;` di depannya).

```bash
git clone https://github.com/bryandalee/binusrack.git
cd binusrack
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Lalu buka http://127.0.0.1:8000. Di Mac/Linux, ganti `copy` dengan `cp`.

Database tidak perlu dibuat manual. Perintah `php artisan migrate:fresh --seed` otomatis membuat database SQLite
beserta data contohnya (produk, akun demo, dan beberapa pesanan). Kalau muncul pertanyaan
"Would you like to create it?", pilih **yes**.

Untuk menjalankan lagi di lain waktu cukup `php artisan serve`. Jalankan ulang `php artisan migrate:fresh --seed`
kalau ingin mengembalikan data ke kondisi awal.

### Kalau Ada Kendala

- **"could not find driver"**: extension `pdo_sqlite` atau `sqlite3` belum aktif. Aktifkan di `php.ini`, lalu buka
  terminal baru.
- **"Please provide a valid cache path"**: biasanya terjadi kalau project disalin tanpa folder `storage`. Buat folder
  `storage/framework/cache/data`, `storage/framework/sessions`, dan `storage/framework/views`.
- **Upload bukti pembayaran gagal**: batas upload bawaan XAMPP 2 MB (`upload_max_filesize` di `php.ini`). Foto
  otomatis diperkecil di browser, tetapi file PDF di atas 2 MB perlu dikecilkan dulu.
- **Ingin login admin dan pembeli bersamaan**: satu browser hanya bisa memakai satu akun per alamat. Buka admin di
  `http://127.0.0.1:8000` dan pembeli di `http://localhost:8000`, atau pakai jendela Incognito.
- **Pesanan yang lewat batas bayar tidak batal sendiri**: jalankan `php artisan schedule:work` di terminal lain.
  Tanpa itu, pesanan tetap dibatalkan saat halaman pesanannya dibuka.

## Pengaturan Tambahan

Bisa diubah di file `.env` (sudah tersedia di `.env.example`):

| Variabel | Fungsi | Bawaan |
|---|---|---|
| `BINUSRACK_WHATSAPP` | Nomor WhatsApp untuk tombol Chat CS (format `62812...`) | nomor contoh |
| `PAYMENT_SIMULATION` | Menampilkan tombol Bayar Sekarang (Simulasi) untuk VA dan QRIS | `true` |

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | admin@binusrack.test | password |
| Pembeli | budi@binusrack.test | password |

Login dengan akun admin langsung membuka halaman admin (`/admin`). Akun pembeli baru juga bisa dibuat lewat halaman
Daftar.

## Struktur Folder

| Folder / file | Isi |
|---|---|
| `app/Http/Controllers/` | Controller halaman pembeli |
| `app/Http/Controllers/Admin/` | Controller halaman admin |
| `app/Models/` | Model `Product`, `CartItem`, `Order`, `OrderItem`, `OrderTracking`, `User`, `ContactMessage` |
| `app/Services/ShippingCalculator.php` | Perhitungan ongkos kirim |
| `config/binusrack.php` | Data toko, metode pembayaran, tarif kurir, dan perangkat untuk simulasi rack |
| `database/seeders/` | Data contoh (produk, akun, pesanan) |
| `resources/views/` | Tampilan Blade |
| `resources/js/` | JavaScript: Alpine.js, simulasi rack 3D, animasi |
| `tests/Feature/` | Test otomatis |
| `docs/` | Dokumentasi, screenshot, dan flowchart |

## Testing

```bash
php artisan test
```

Ada 65 test otomatis untuk alur belanja, pembayaran, halaman admin, dan kasus-kasus seperti stok habis atau tombol
yang diklik dua kali.

## Dokumentasi

Penjelasan fitur, alur (flowchart), dan tiap halaman website ada di
[docs/Dokumentasi-BinusRack.pdf](docs/Dokumentasi-BinusRack.pdf) (versi Word:
[docs/Dokumentasi-BinusRack.docx](docs/Dokumentasi-BinusRack.docx)).

Foto produk diambil dari Wikimedia Commons dan Flickr (lisensi Creative Commons). Sumbernya ada di halaman
`/kredit-gambar`.
