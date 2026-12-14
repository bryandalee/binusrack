<div align="center">

<img src="public/images/logo.png" alt="BinusRack" height="72">

# BinusRack: Network Cabinet Solutions

Toko online rack server dan perlengkapan data center, lengkap dengan **simulasi rack 3D**<br>
untuk mengecek apakah server muat sebelum membeli.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-3D-000000?logo=threedotjs&logoColor=white)
![Tests](https://img.shields.io/badge/tests-65%20passed-2ea44f)

Tugas kelompok mata kuliah **Pemrograman Web**

</div>

![Beranda BinusRack](docs/screenshots/01-beranda.jpg)

> Data perusahaan, produk, harga, dan transaksi di aplikasi ini adalah simulasi untuk keperluan tugas kuliah.
> Pembayaran tidak terhubung ke bank sungguhan.

## Daftar isi

- [Tentang proyek](#tentang-proyek)
- [Anggota kelompok](#anggota-kelompok)
- [Fitur](#fitur)
- [Tampilan](#tampilan)
- [Teknologi](#teknologi)
- [Menjalankan di komputer sendiri](#menjalankan-di-komputer-sendiri)
- [Akun demo](#akun-demo)
- [Alur pesanan](#alur-pesanan)
- [Struktur database](#struktur-database)
- [Struktur folder](#struktur-folder)
- [Pengujian](#pengujian)
- [Konfigurasi](#konfigurasi)
- [Batasan](#batasan)
- [Kredit gambar](#kredit-gambar)

## Tentang proyek

BinusRack terinspirasi dari perusahaan penyedia rack server tempat salah satu anggota kelompok magang. Pelanggan
perusahaan seperti ini biasanya bertanya lewat chat sebelum membeli: rack mana yang cocok, apakah servernya muat,
berapa ongkirnya. Kami membuat toko online yang menjawab pertanyaan itu sendiri:

- Katalog dengan spesifikasi teknis lengkap (bahan, ketebalan plat, kapasitas beban, dimensi).
- Keranjang, checkout dengan ongkir otomatis per kurir, pembayaran, dan pelacakan pesanan.
- Panel admin untuk mengelola produk, memverifikasi pembayaran, dan mengirim pesanan.
- **Simulasi Rack 3D** sebagai inovasi: pelanggan menyusun perangkatnya sendiri di dalam rack, lalu aplikasi
  memeriksa slot U, kedalaman, dan beban, dan merekomendasikan rack lain kalau tidak muat.

## Anggota kelompok

| Nama | NIM |
|---|---|
| Artika Nethania Joana Benedict Sompie | 2802455350 |
| Betrand Juniko | 2802426735 |
| Bryan Dale | 2802430146 |
| Clark Christopher Sompie | 2802520860 |
| David Fernando | 2802455584 |
| Nicholas | 2802424326 |

Dokumentasi singkat proyek ada di [`docs/Dokumentasi-BinusRack.pdf`](docs/Dokumentasi-BinusRack.pdf).

## Fitur

### Pelanggan

- **Katalog**: pencarian, filter kategori, rentang harga, stok tersedia, dan pengurutan.
- **Detail produk**: galeri foto dengan zoom, spesifikasi bahan dan kekuatan, keunggulan, isi paket, garansi.
- **Akun**: daftar, masuk (dibatasi 5 percobaan per menit), ubah profil dan kata sandi.
- **Keranjang dan Beli Sekarang**: jumlah dibatasi stok, gambar produk "terbang" ke ikon keranjang tanpa reload.
- **Checkout**: ongkir dihitung otomatis dari provinsi, kota, dan berat untuk 6 pilihan kurir
  (Armada BinusRack gratis di Jabodetabek, Deliveree, JNE Trucking, J&T Cargo, SiCepat GOKIL, JNE REG).
- **Pembayaran (simulasi)**: Virtual Account BCA, Mandiri, BNI, BRI, QRIS, dan transfer manual, dengan hitung mundur
  batas bayar 24 jam.
  - VA dan QRIS: tombol **Bayar Sekarang (Simulasi)** meniru konfirmasi otomatis dari bank, pesanan langsung diproses.
  - Transfer manual: unggah bukti (foto besar diperkecil otomatis di browser), lalu diverifikasi admin.
- **Pesanan Saya** dan **Lacak Pesanan** (bisa tanpa login, pakai nomor pesanan atau nomor resi) dengan timeline.
- **Chat CS** ke WhatsApp; di halaman produk pesan otomatis menyebut nama produknya.
- **Kalkulator ukuran rack** di beranda.

### Inovasi: Simulasi Rack 3D (`/simulasi-rack`)

- Pilih rack dari katalog, tambahkan perangkat (server 1U/2U, server GPU 4U, storage, switch, patch panel, UPS, PDU,
  dan lain-lain) atau perangkat custom.
- Model 3D interaktif (Three.js): putar dan zoom, 5 sudut pandang, buka-tutup pintu, mode X-Ray, geser perangkat ke
  slot U lain.
- Pengecekan otomatis: slot U, kedalaman perangkat terhadap ruang pasang rack, total berat terhadap kapasitas beban,
  kebutuhan daya, PDU, dan panas (BTU/jam).
- Hasil **MUAT**, **MUAT DENGAN CATATAN**, atau **TIDAK MUAT**, plus rekomendasi rack lain yang muat.
- Simpan konfigurasi, bagikan lewat link, unduh gambar PNG, dan masukkan rack beserta aksesorisnya ke keranjang
  sekaligus.

### Admin (`/admin`)

- **Dashboard**: pendapatan, grafik 14 hari, jumlah pesanan per status, produk terlaris, stok menipis.
- **Produk**: tambah, edit, hapus, unggah sampai 6 foto, spesifikasi dengan format `Label: Nilai`.
- **Pesanan**: verifikasi atau tolak bukti bayar, input nomor resi, tambah update tracking, tandai selesai, batalkan
  (stok kembali otomatis).
- **Pelanggan** dan **pesan masuk** dari formulir kontak.

### Hal kecil yang sudah ditangani

Beberapa contoh kasus yang sering dicoba saat pengujian:

- Dua pembeli membeli unit terakhir bersamaan: hanya satu yang berhasil, stok tidak pernah minus.
- Tombol "Buat Pesanan" atau "Bayar" diklik dua kali: pesanan dan pembayaran tetap tercatat sekali.
- Pesanan yang tidak dibayar dalam 24 jam batal otomatis dan stoknya kembali.
- Pelanggan membuka pesanan orang lain atau halaman admin lewat URL: ditolak (404 / 403).
- Email dengan huruf besar, nomor HP dengan spasi atau `+62`: tetap diterima dan dirapikan.
- Nama produk diganti: alamat produk ikut berubah dan admin langsung diarahkan ke alamat baru.
- Produk dihapus: riwayat pesanan lama tetap utuh beserta fotonya.

## Tampilan

| | |
|---|---|
| ![Katalog](docs/screenshots/02-katalog.jpg) **Katalog** | ![Detail produk](docs/screenshots/03-detail-produk.jpg) **Detail produk** |
| ![Simulasi Rack 3D](docs/screenshots/04-simulasi-rack-3d.jpg) **Simulasi Rack 3D** | ![Lacak pesanan](docs/screenshots/05-lacak-pesanan.jpg) **Lacak pesanan** |
| ![Keranjang](docs/screenshots/06-keranjang.jpg) **Keranjang** | ![Checkout](docs/screenshots/07-checkout.jpg) **Checkout** |
| ![Pembayaran](docs/screenshots/08-pembayaran.jpg) **Pembayaran** | ![Simulasi bayar](docs/screenshots/08b-simulasi-bayar.jpg) **Konfirmasi otomatis (simulasi)** |
| ![Detail pesanan](docs/screenshots/09-detail-pesanan.jpg) **Detail pesanan** | ![Dashboard admin](docs/screenshots/10-admin-dashboard.jpg) **Dashboard admin** |
| ![Verifikasi pembayaran](docs/screenshots/11-admin-verifikasi-pembayaran.jpg) **Admin: verifikasi pembayaran** | ![Kelola produk](docs/screenshots/12-admin-produk.jpg) **Admin: kelola produk** |

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 13 (PHP 8.3+), Eloquent ORM, validasi form, rate limiting, task scheduler |
| Database | SQLite (bisa diganti MySQL lewat `.env`) |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js |
| 3D dan animasi | Three.js (simulasi rack), GSAP (animasi beranda, keranjang, pelacak pesanan) |
| Build | Vite |
| Pengujian | PHPUnit (feature test) |

## Menjalankan di komputer sendiri

Yang dibutuhkan: **PHP 8.3+** (XAMPP juga bisa), **Composer**, dan **Node.js 20+**.

```bash
git clone https://github.com/bryandalee/binusrack.git
cd binusrack

composer install
cp .env.example .env            # Windows CMD: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

npm install
npm run build

php artisan serve
```

Buka **http://127.0.0.1:8000**.

Perintah `migrate:fresh --seed` membuat database SQLite berisi 28 produk, 7 akun, dan 10 contoh pesanan dengan
berbagai status. Jalankan ulang perintah ini sebelum demo, karena pesanan contoh yang belum dibayar otomatis batal
setelah 24 jam.

<details>
<summary><b>Kalau ada kendala</b></summary>

- **`Please provide a valid cache path`**: buat folder `storage/framework/cache/data`, `storage/framework/sessions`,
  dan `storage/framework/views`.
- **Upload bukti gagal untuk file besar**: batas upload bawaan XAMPP 2 MB (`upload_max_filesize` di `php.ini`).
  Foto otomatis diperkecil di browser, tetapi PDF di atas 2 MB perlu dikecilkan dulu.
- **Ingin membuka akun admin dan pembeli bersamaan**: satu browser hanya menyimpan satu login per alamat. Buka admin di
  `http://127.0.0.1:8000` dan pembeli di `http://localhost:8000`, atau pakai jendela Incognito.
- **Pesanan kedaluwarsa tidak batal sendiri tanpa dibuka**: jalankan `php artisan schedule:work` di terminal lain.
  Tanpa itu, pesanan tetap dibatalkan saat halamannya dibuka pembeli atau admin.

</details>

## Akun demo

Dibuat oleh `database/seeders/DatabaseSeeder.php`. Kata sandi semua akun: `password`.

| Peran | Email |
|---|---|
| Admin | `admin@binusrack.test` |
| Pelanggan | `budi@binusrack.test` |

Akun baru juga bisa dibuat lewat halaman **Daftar**.

## Alur pesanan

```mermaid
stateDiagram-v2
    direction LR
    state "Menunggu Pembayaran" as MP
    state "Verifikasi Pembayaran" as VP
    state "Diproses" as DP
    state "Dikirim" as DK
    state "Selesai" as SL
    state "Dibatalkan" as BT
    [*] --> MP: Checkout
    MP --> DP: Bayar VA atau QRIS (simulasi)
    MP --> VP: Unggah bukti transfer
    VP --> DP: Admin verifikasi
    VP --> MP: Admin tolak bukti
    DP --> DK: Admin input resi
    DK --> SL: Konfirmasi diterima
    MP --> BT: Dibatalkan atau lewat 24 jam
    VP --> BT: Dibatalkan
    DP --> BT: Admin batalkan
```

Stok berkurang saat pesanan dibuat dan kembali otomatis setiap kali pesanan dibatalkan. Harga dan nama produk disalin
ke pesanan, jadi riwayat tidak berubah walaupun produk diedit atau dihapus.

## Struktur database

```mermaid
erDiagram
    users ||--o{ cart_items : punya
    users ||--o{ orders : membuat
    products ||--o{ cart_items : "ada di"
    products ||--o{ order_items : "dibeli sebagai"
    orders ||--|{ order_items : berisi
    orders ||--o{ order_trackings : "riwayat status"

    users {
        string name
        string email
        string phone
        string role
    }
    products {
        string name
        string slug
        string sku
        string category
        decimal price
        int stock
        decimal weight
        json images
        json specifications
    }
    cart_items {
        int user_id
        int product_id
        int quantity
    }
    orders {
        string order_number
        string status
        string courier
        string payment_method
        decimal total
        timestamp payment_deadline
    }
    order_items {
        string product_name
        decimal price
        int quantity
        decimal subtotal
    }
    order_trackings {
        string status
        string title
        string location
        timestamp happened_at
    }
```

Tabel `contact_messages` menyimpan pesan dari formulir kontak.

## Struktur folder

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers/` | Controller pelanggan (katalog, keranjang, checkout, pembayaran, pesanan, lacak) |
| `app/Http/Controllers/Admin/` | Controller panel admin |
| `app/Models/` | Model Eloquent: `Product`, `CartItem`, `Order`, `OrderItem`, `OrderTracking`, `User`, `ContactMessage` |
| `app/Enums/OrderStatus.php` | Status pesanan beserta label, warna, dan langkah tracker |
| `app/Services/ShippingCalculator.php` | Perhitungan ongkos kirim per zona, berat, dan kurir |
| `app/Console/Commands/ExpireUnpaidOrders.php` | Membatalkan pesanan yang lewat batas bayar (dijadwalkan tiap jam) |
| `config/binusrack.php` | Data perusahaan, metode pembayaran, tarif kurir, perangkat simulator |
| `database/seeders/` | Data contoh: produk, akun, pesanan |
| `resources/views/` | Tampilan Blade (`admin/`, `orders/`, `checkout/`, `simulator/`, dan lain-lain) |
| `resources/js/app.js` | Komponen Alpine.js (checkout, countdown, upload, kalkulator rack) |
| `resources/js/rack-simulator.js`, `rack-scene.js` | Logika dan tampilan 3D simulasi rack |
| `resources/js/animations.js` | Animasi GSAP |
| `tests/Feature/` | Feature test |

## Pengujian

```bash
php artisan test
```

65 test otomatis, antara lain:

| File | Yang diuji |
|---|---|
| `ShoppingFlowTest` | Alur lengkap keranjang, checkout, pembayaran, verifikasi, pengiriman, dan pembatalan |
| `CustomerEdgeCaseTest` | 26 kasus tepi pembeli: stok, input aneh, klik ganda, batas waktu, akses data orang lain |
| `PaymentSimulationTest` | Pembayaran otomatis VA/QRIS dan transfer manual |
| `AdminProductTest`, `AdminOrderActionTest` | Kelola produk dan aksi pesanan di panel admin |
| `SmokeTest` | Membuka setiap halaman sebagai tamu, pelanggan, dan admin |
| `AuthTest`, `SimulatorTest` | Login, daftar, dan halaman simulasi rack |

## Konfigurasi

Pengaturan tambahan di file `.env`:

| Variabel | Fungsi | Bawaan |
|---|---|---|
| `BINUSRACK_WHATSAPP` | Nomor WhatsApp tujuan tombol Chat CS (format `62812...`) | nomor contoh |
| `PAYMENT_SIMULATION` | Tampilkan tombol Bayar Sekarang (Simulasi) untuk VA dan QRIS | `true` |

## Batasan

- Pembayaran tidak terhubung ke bank atau payment gateway. Nomor VA dan kode QRIS dibuat aplikasi, dan tombol simulasi
  meniru pemberitahuan pembayaran yang di toko sungguhan dikirim otomatis oleh bank.
- Ongkir memakai tarif per kilogram dan zona yang kami tentukan, bukan API kurir. Nomor resi juga contoh.
- Nomor WhatsApp CS masih nomor contoh.

## Kredit gambar

Foto produk diambil dari Wikimedia Commons dan Flickr dengan lisensi Creative Commons atau domain publik. Daftar
pembuat dan lisensinya ada di halaman **/kredit-gambar** (data: `resources/data/image-credits.json`).
