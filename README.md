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

Butuh PHP 8.3, Composer, dan Node.js.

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

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | admin@binusrack.test | password |
| Pembeli | budi@binusrack.test | password |

## Testing

```bash
php artisan test
```

## Dokumentasi

Penjelasan tiap halaman website ada di [docs/Dokumentasi-BinusRack.pdf](docs/Dokumentasi-BinusRack.pdf).

Foto produk diambil dari Wikimedia Commons dan Flickr (lisensi Creative Commons). Sumbernya ada di halaman
`/kredit-gambar`.
