<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Toko BinusRack
|--------------------------------------------------------------------------
| Semua data perusahaan, metode pembayaran, dan kurir dikumpulkan di sini
| supaya mudah diganti tanpa menyentuh controller atau view.
| Seluruh data bersifat demo untuk tugas kuliah Pemrograman Web.
*/

return [

    'company' => [
        'name' => 'BinusRack',
        'legal_name' => 'PT BinusRack Solusi Indonesia',
        'tagline' => 'Network Cabinet Solutions',
        'phone' => '(021) 5000-1234',
        'email' => 'halo@binusrack.test',
        // Nomor WhatsApp format internasional tanpa "+" (ganti dengan nomor asli bila ada).
        'whatsapp' => env('BINUSRACK_WHATSAPP', '6281200000000'),
        'whatsapp_display' => '0812-0000-0000',
        'address' => 'Jl. Contoh Teknologi No. 88, Kebayoran Baru, Jakarta Selatan 12120',
        'hours' => 'Senin–Jumat 08.00–17.00 · Sabtu 08.00–13.00',
        'branches' => ['Jakarta', 'Bandung', 'Surabaya', 'Medan', 'Denpasar'],
    ],

    // Batas waktu pembayaran setelah pesanan dibuat (jam).
    'payment_deadline_hours' => 24,

    // Simulasi payment gateway: VA & QRIS bisa "dibayar" lewat tombol di halaman pembayaran
    // dan langsung lunas tanpa unggah bukti. Matikan dengan PAYMENT_SIMULATION=false di .env.
    'payment_simulation' => env('PAYMENT_SIMULATION', true),

    'payment_methods' => [
        'bca_va' => [
            'label' => 'BCA Virtual Account',
            'short' => 'BCA',
            'group' => 'Virtual Account',
            'type' => 'va',
            'prefix' => '39012',
            'steps' => [
                'Buka aplikasi BCA mobile lalu pilih m-Transfer › BCA Virtual Account.',
                'Masukkan nomor Virtual Account di atas, lalu pilih Send.',
                'Pastikan nama dan nominal sudah sesuai, kemudian masukkan PIN m-BCA.',
                'Pembayaran terkonfirmasi otomatis dalam beberapa detik, tidak perlu unggah bukti.',
            ],
        ],
        'mandiri_va' => [
            'label' => 'Mandiri Virtual Account',
            'short' => 'Mandiri',
            'group' => 'Virtual Account',
            'type' => 'va',
            'prefix' => '89508',
            'steps' => [
                'Buka Livin\' by Mandiri lalu pilih Bayar › Buat Pembayaran Baru › Multipayment.',
                'Pilih penyedia jasa BinusRack dan masukkan nomor Virtual Account.',
                'Periksa detail tagihan, lalu konfirmasi dengan PIN.',
                'Pembayaran terkonfirmasi otomatis dalam beberapa detik, tidak perlu unggah bukti.',
            ],
        ],
        'bni_va' => [
            'label' => 'BNI Virtual Account',
            'short' => 'BNI',
            'group' => 'Virtual Account',
            'type' => 'va',
            'prefix' => '98809',
            'steps' => [
                'Buka BNI Mobile Banking lalu pilih Transfer › Virtual Account Billing.',
                'Masukkan nomor Virtual Account di atas.',
                'Periksa nominal, lalu masukkan password transaksi.',
                'Pembayaran terkonfirmasi otomatis dalam beberapa detik, tidak perlu unggah bukti.',
            ],
        ],
        'bri_va' => [
            'label' => 'BRI Virtual Account',
            'short' => 'BRI',
            'group' => 'Virtual Account',
            'type' => 'va',
            'prefix' => '26215',
            'steps' => [
                'Buka BRImo lalu pilih BRIVA.',
                'Masukkan nomor BRIVA di atas, lalu pilih Lanjutkan.',
                'Periksa detail pembayaran dan masukkan PIN.',
                'Pembayaran terkonfirmasi otomatis dalam beberapa detik, tidak perlu unggah bukti.',
            ],
        ],
        'qris' => [
            'label' => 'QRIS',
            'short' => 'QRIS',
            'group' => 'QRIS & E-Wallet',
            'type' => 'qris',
            'description' => 'GoPay, OVO, DANA, ShopeePay, LinkAja · konfirmasi otomatis',
            'steps' => [
                'Buka aplikasi e-wallet atau m-Banking yang mendukung QRIS.',
                'Pindai kode QR yang tampil di halaman ini.',
                'Pastikan nominal sesuai, lalu selesaikan pembayaran.',
                'Pembayaran terkonfirmasi otomatis setelah berhasil, tidak perlu unggah bukti.',
            ],
        ],
        'transfer' => [
            'label' => 'Transfer Bank (Cek Manual)',
            'short' => 'Transfer',
            'group' => 'Transfer Manual',
            'type' => 'transfer',
            'bank' => 'Bank BCA',
            'account_number' => '123 456 7890',
            'account_name' => 'PT BinusRack Solusi Indonesia',
            'steps' => [
                'Transfer sesuai total tagihan ke rekening di atas (bisa dari bank mana pun).',
                'Gunakan nomor pesanan sebagai berita transfer.',
                'Unggah bukti transfer pada halaman ini.',
                'Tim kami memverifikasi pembayaran maksimal 1×24 jam kerja.',
            ],
        ],
    ],

    /*
    | Zona pengiriman dari gudang Jakarta. Ongkir = berat (kg, dibulatkan ke atas,
    | minimal min_kg) × tarif per kg sesuai zona, lalu dibulatkan ke ribuan.
    */
    'zones' => [
        0 => 'Jabodetabek',
        1 => 'Pulau Jawa',
        2 => 'Sumatera, Bali & Kalimantan',
        3 => 'Sulawesi & Nusa Tenggara',
        4 => 'Maluku & Papua',
    ],

    // Kota di Jawa Barat / Banten yang masuk zona Jabodetabek.
    'jabodetabek_keywords' => ['bogor', 'depok', 'tangerang', 'bekasi'],

    'provinces' => [
        'Aceh' => 2, 'Sumatera Utara' => 2, 'Sumatera Barat' => 2, 'Riau' => 2, 'Kepulauan Riau' => 2,
        'Jambi' => 2, 'Sumatera Selatan' => 2, 'Kepulauan Bangka Belitung' => 2, 'Bengkulu' => 2, 'Lampung' => 2,
        'DKI Jakarta' => 0, 'Banten' => 1, 'Jawa Barat' => 1, 'Jawa Tengah' => 1, 'DI Yogyakarta' => 1, 'Jawa Timur' => 1,
        'Bali' => 2, 'Nusa Tenggara Barat' => 3, 'Nusa Tenggara Timur' => 3,
        'Kalimantan Barat' => 2, 'Kalimantan Tengah' => 2, 'Kalimantan Selatan' => 2, 'Kalimantan Timur' => 2, 'Kalimantan Utara' => 2,
        'Sulawesi Utara' => 3, 'Gorontalo' => 3, 'Sulawesi Tengah' => 3, 'Sulawesi Barat' => 3, 'Sulawesi Selatan' => 3, 'Sulawesi Tenggara' => 3,
        'Maluku' => 4, 'Maluku Utara' => 4, 'Papua' => 4, 'Papua Barat' => 4, 'Papua Barat Daya' => 4,
        'Papua Tengah' => 4, 'Papua Pegunungan' => 4, 'Papua Selatan' => 4,
    ],

    'couriers' => [
        'binusrack' => [
            'name' => 'Armada BinusRack',
            'service' => 'Antar + Instalasi',
            'per_kg' => [0 => 0],
            'min_kg' => 0,
            'max_kg' => null,
            'eta' => [0 => '1–2 hari kerja'],
            'note' => 'Gratis ongkir & instalasi oleh teknisi kami',
            'tracking_prefix' => 'BRX',
        ],
        'deliveree' => [
            'name' => 'Deliveree',
            'service' => 'Pickup / Truk',
            'per_kg' => [0 => 2500, 1 => 4000],
            'min_kg' => 20,
            'max_kg' => null,
            'eta' => [0 => 'Hari yang sama', 1 => '1–2 hari'],
            'note' => 'Cocok untuk rack berukuran besar',
            'tracking_prefix' => 'DLV',
        ],
        'jne_trucking' => [
            'name' => 'JNE Trucking',
            'service' => 'JTR',
            'per_kg' => [0 => 3000, 1 => 4500, 2 => 8000, 3 => 11500, 4 => 17000],
            'min_kg' => 10,
            'max_kg' => null,
            'eta' => [0 => '2–3 hari', 1 => '3–5 hari', 2 => '5–8 hari', 3 => '7–10 hari', 4 => '10–14 hari'],
            'note' => 'Kargo darat & laut, dikemas dengan kayu',
            'tracking_prefix' => 'JT',
        ],
        'jnt_cargo' => [
            'name' => 'J&T Cargo',
            'service' => 'Reguler',
            'per_kg' => [0 => 2800, 1 => 4200, 2 => 7600, 3 => 11000, 4 => 16500],
            'min_kg' => 10,
            'max_kg' => null,
            'eta' => [0 => '2–4 hari', 1 => '3–6 hari', 2 => '5–9 hari', 3 => '7–11 hari', 4 => '10–15 hari'],
            'note' => 'Hemat untuk kiriman berat',
            'tracking_prefix' => 'JTC',
        ],
        'sicepat_gokil' => [
            'name' => 'SiCepat GOKIL',
            'service' => 'Kargo',
            'per_kg' => [0 => 2900, 1 => 4300, 2 => 7800, 3 => 11200, 4 => 16800],
            'min_kg' => 10,
            'max_kg' => null,
            'eta' => [0 => '2–3 hari', 1 => '3–5 hari', 2 => '5–8 hari', 3 => '7–10 hari', 4 => '9–14 hari'],
            'note' => 'Kargo cepat ke kota besar',
            'tracking_prefix' => 'SCG',
        ],
        'jne_reg' => [
            'name' => 'JNE',
            'service' => 'REG',
            'per_kg' => [0 => 10000, 1 => 14000, 2 => 24000, 3 => 32000, 4 => 48000],
            'min_kg' => 1,
            'max_kg' => 30,
            'eta' => [0 => '1–2 hari', 1 => '2–3 hari', 2 => '3–5 hari', 3 => '4–6 hari', 4 => '5–8 hari'],
            'note' => 'Untuk aksesoris & PDU (maks. 30 kg)',
            'tracking_prefix' => 'JNE',
        ],
    ],

    /*
    | Simulasi Rack 3D: katalog perangkat (ukuran umum di pasaran) & skenario contoh.
    | depth = kedalaman bodi (mm), weight = kg, power = watt rata-rata.
    | sku = produk BinusRack yang bisa langsung dimasukkan ke keranjang.
    */
    'simulator' => [
        'devices' => [
            'server-1u' => ['name' => 'Server 1U', 'type' => 'server', 'group' => 'Komputasi', 'u' => 1, 'depth' => 750, 'weight' => 17, 'power' => 450],
            'server-2u' => ['name' => 'Server 2U', 'type' => 'server', 'group' => 'Komputasi', 'u' => 2, 'depth' => 720, 'weight' => 27, 'power' => 750],
            'gpu-4u' => ['name' => 'Server GPU / AI 4U', 'type' => 'gpu', 'group' => 'Komputasi', 'u' => 4, 'depth' => 870, 'weight' => 52, 'power' => 2800],
            'storage-2u' => ['name' => 'Storage / NAS 2U', 'type' => 'storage', 'group' => 'Komputasi', 'u' => 2, 'depth' => 650, 'weight' => 24, 'power' => 350],
            'kvm-1u' => ['name' => 'KVM Console 1U', 'type' => 'kvm', 'group' => 'Komputasi', 'u' => 1, 'depth' => 600, 'weight' => 11, 'power' => 30],
            'switch-1u' => ['name' => 'Switch 48 Port', 'type' => 'switch', 'group' => 'Jaringan', 'u' => 1, 'depth' => 300, 'weight' => 4, 'power' => 70],
            'router-1u' => ['name' => 'Router / Firewall', 'type' => 'router', 'group' => 'Jaringan', 'u' => 1, 'depth' => 280, 'weight' => 3, 'power' => 40],
            'patch-1u' => ['name' => 'Patch Panel 24 Port', 'type' => 'patch', 'group' => 'Jaringan', 'u' => 1, 'depth' => 100, 'weight' => 1.2, 'power' => 0, 'sku' => 'BR-PP24C6'],
            'cable-1u' => ['name' => 'Cable Manager 1U', 'type' => 'cable', 'group' => 'Jaringan', 'u' => 1, 'depth' => 60, 'weight' => 0.8, 'power' => 0, 'sku' => 'BR-CM1U'],
            'nvr-2u' => ['name' => 'NVR CCTV di Shelf', 'type' => 'shelf', 'group' => 'Jaringan', 'u' => 2, 'depth' => 300, 'weight' => 5, 'power' => 40],
            'ups-2u' => ['name' => 'UPS 2 kVA (2U)', 'type' => 'ups', 'group' => 'Daya & Pendingin', 'u' => 2, 'depth' => 560, 'weight' => 28, 'power' => 60],
            'ups-3u' => ['name' => 'UPS 3 kVA (3U)', 'type' => 'ups', 'group' => 'Daya & Pendingin', 'u' => 3, 'depth' => 650, 'weight' => 42, 'power' => 90],
            'pdu-1u' => ['name' => 'PDU 8 Outlet 1U', 'type' => 'pdu', 'group' => 'Daya & Pendingin', 'u' => 1, 'depth' => 45, 'weight' => 1.5, 'power' => 0, 'sku' => 'BR-PDU8U'],
            'fan-1u' => ['name' => 'Fan Tray 4 Kipas', 'type' => 'fan', 'group' => 'Daya & Pendingin', 'u' => 1, 'depth' => 300, 'weight' => 3, 'power' => 80, 'sku' => 'BR-FAN4T'],
            'blank-1u' => ['name' => 'Blanking Panel 1U', 'type' => 'blank', 'group' => 'Daya & Pendingin', 'u' => 1, 'depth' => 20, 'weight' => 0.3, 'power' => 0],
        ],

        'scenarios' => [
            'kantor' => [
                'label' => 'Kantor kecil & CCTV',
                'desc' => 'Switch, router, patch panel, dan NVR',
                'rack' => 'BR-WM945',
                'devices' => ['patch-1u', 'cable-1u', 'switch-1u', 'router-1u', 'nvr-2u', 'pdu-1u'],
            ],
            'ukm' => [
                'label' => 'Ruang server UKM',
                'desc' => '3 server, storage, UPS, jaringan',
                'rack' => 'BR-CR32610',
                'devices' => ['patch-1u', 'cable-1u', 'switch-1u', 'patch-1u', 'cable-1u', 'switch-1u', 'router-1u', 'kvm-1u', 'server-1u', 'server-1u', 'server-2u', 'storage-2u', 'ups-2u', 'pdu-1u'],
            ],
            'ai' => [
                'label' => 'Cluster GPU / AI',
                'desc' => '4 server GPU 4U, cek kedalaman!',
                'rack' => 'BR-CR42610',
                'devices' => ['patch-1u', 'cable-1u', 'switch-1u', 'switch-1u', 'gpu-4u', 'gpu-4u', 'gpu-4u', 'gpu-4u', 'server-2u', 'server-2u', 'storage-2u', 'storage-2u', 'ups-3u', 'ups-3u'],
            ],
        ],
    ],

];
