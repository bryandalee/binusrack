<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Katalog produk demo yang realistis (harga, dimensi, material, dan kekuatan
 * mengikuti kisaran produk network cabinet di pasar Indonesia).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->products() as $data) {
            $data['slug'] = Str::slug($data['name']);
            $data['image'] = $data['images'][0] ?? null;
            Product::updateOrCreate(['sku' => $data['sku']], $data);
        }
    }

    private function products(): array
    {
        return [
            ...$this->wallmountRacks(),
            ...$this->closeRacks(),
            ...$this->openRacks(),
            ...$this->smartPdus(),
            ...$this->aisleContainments(),
            ...$this->accessories(),
        ];
    }

    // ------------------------------------------------------------------ WALLMOUNT

    private function wallmountRacks(): array
    {
        $base = fn (string $height, string $depth, int $load, string $door, string $fan) => [
            'Standar' => 'EIA-310-D 19 inci',
            'Material' => 'Baja canai dingin SPCC',
            'Ketebalan Plat' => 'Mounting profile 1,5 mm · Panel 1,0 mm',
            'Finishing' => 'Powder coating hitam bertekstur (RAL 9005), tahan karat',
            'Kapasitas Beban Statis' => "{$load} kg",
            'Pintu Depan' => $door,
            'Panel Samping' => 'Dapat dilepas, dilengkapi kunci',
            'Ventilasi' => $fan,
            'Jalur Kabel' => 'Atas & bawah dengan knock-out',
            'Proteksi' => 'IP20 (indoor)',
            'Warna' => 'Hitam',
        ];

        $features = [
            'Rangka las presisi, kokoh dipasang di dinding beton maupun bata',
            'Pintu kaca tempered dengan kunci untuk keamanan perangkat',
            'Panel samping lepas-pasang memudahkan instalasi kabel',
            'Lubang ventilasi & kipas atas menjaga suhu perangkat tetap stabil',
            'Mounting rail dapat diatur kedalamannya',
        ];

        return [
            [
                'name' => 'Wallmount Rack 4U Depth 400 mm',
                'sku' => 'BR-WM404',
                'category' => 'wallmount-rack',
                'short_description' => 'Rack dinding ringkas untuk switch kecil, modem, dan NVR CCTV di kantor atau toko.',
                'description' => "Wallmount Rack 4U BinusRack dirancang untuk kebutuhan jaringan skala kecil seperti toko, klinik, atau rumah kantor. Ukurannya yang ringkas memungkinkan rack dipasang di dinding tanpa memakan ruang lantai.\n\nRangka terbuat dari baja SPCC dengan finishing powder coating sehingga tahan karat dan tetap rapi bertahun-tahun. Pintu kaca tempered 5 mm dilengkapi kunci, sehingga perangkat terlindungi dari akses yang tidak diinginkan namun lampu indikator tetap terlihat.",
                'height' => '4U', 'width' => '530 mm', 'depth' => '400 mm', 'load_capacity' => '40 kg',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '2 Tahun',
                'price' => 875000, 'stock' => 42, 'weight' => 8,
                'specifications' => $base('4U', '400 mm', 40, 'Kaca tempered 5 mm + kunci', 'Slot ventilasi atas & samping'),
                'features' => $features,
                'included' => ['Kunci pintu 2 pcs', 'Cage nut & baut M6 (12 set)', 'Fixing set dinding', 'Grounding cable'],
                'images' => ['images/products/wallmount-gray-1.jpg', 'images/products/wallmount-interior-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Wallmount Rack 6U Depth 450 mm Supreme Single Door',
                'sku' => 'BR-WM645',
                'category' => 'wallmount-rack',
                'short_description' => 'Pilihan paling populer untuk switch 24 port, patch panel, dan NVR dengan kipas bawaan.',
                'description' => "Seri Supreme 6U adalah wallmount rack terlaris kami. Kedalaman 450 mm cukup untuk switch managed 24/48 port, patch panel, hingga NVR 8 channel dalam satu kabinet.\n\nSudah termasuk 1 kipas 220V di bagian atas yang membuang panas keluar kabinet. Mounting rail dapat digeser maju-mundur sehingga perangkat dengan kedalaman berbeda tetap terpasang rapi.",
                'height' => '6U', 'width' => '530 mm', 'depth' => '450 mm', 'load_capacity' => '60 kg',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '2 Tahun',
                'price' => 1150000, 'stock' => 35, 'weight' => 11,
                'specifications' => $base('6U', '450 mm', 60, 'Kaca tempered 5 mm + kunci', '1 kipas 220V di atap + slot ventilasi'),
                'features' => $features,
                'included' => ['1 unit kipas 220V', 'Kunci pintu 2 pcs', 'Cage nut & baut M6 (16 set)', 'Fixing set dinding', 'Grounding cable'],
                'images' => ['images/products/wallmount-gray-2.jpg', 'images/products/wallmount-interior-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Wallmount Rack 9U Depth 450 mm Supreme Single Door',
                'sku' => 'BR-WM945',
                'category' => 'wallmount-rack',
                'short_description' => 'Ruang lebih lega untuk switch, router, patch panel, dan UPS 1U dalam satu kabinet.',
                'description' => "Wallmount Rack 9U cocok untuk kantor kecil–menengah yang membutuhkan beberapa perangkat jaringan sekaligus. Kapasitas 9U memberi ruang untuk switch, router, patch panel, cable manager, dan UPS rackmount 1U.\n\nKonstruksi baja SPCC dengan ketebalan profil 1,5 mm memastikan rack tetap kokoh ketika dipasang di dinding dengan beban penuh hingga 60 kg.",
                'height' => '9U', 'width' => '530 mm', 'depth' => '450 mm', 'load_capacity' => '60 kg',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '2 Tahun',
                'price' => 1425000, 'stock' => 28, 'weight' => 14,
                'specifications' => $base('9U', '450 mm', 60, 'Kaca tempered 5 mm + kunci', '1 kipas 220V di atap + slot ventilasi'),
                'features' => $features,
                'included' => ['1 unit kipas 220V', 'Kunci pintu 2 pcs', 'Cage nut & baut M6 (20 set)', 'Fixing set dinding', 'Grounding cable'],
                'images' => ['images/products/wallmount-gray-1.jpg', 'images/products/wallmount-gray-2.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Wallmount Rack 12U Depth 500 mm Double Door',
                'sku' => 'BR-WM1250D',
                'category' => 'wallmount-rack',
                'short_description' => 'Desain double section: bagian belakang bisa dibuka untuk akses kabel tanpa melepas rack.',
                'description' => "Wallmount Rack 12U Double Door memiliki dua bagian: bagian belakang terpasang permanen di dinding, sedangkan bagian depan berengsel dan dapat dibuka seperti pintu. Teknisi bisa mengakses sisi belakang perangkat tanpa harus melepas rack dari dinding.\n\nKedalaman 500 mm mendukung switch PoE dan perangkat firewall. Tersedia 2 kipas atap untuk sirkulasi udara yang lebih baik.",
                'height' => '12U', 'width' => '600 mm', 'depth' => '500 mm', 'load_capacity' => '80 kg',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '2 Tahun',
                'price' => 2150000, 'stock' => 18, 'weight' => 22,
                'specifications' => $base('12U', '500 mm', 80, 'Kaca tempered 5 mm + kunci, section belakang berengsel', '2 kipas 220V di atap + slot ventilasi'),
                'features' => [...$features, 'Double section berengsel untuk akses belakang perangkat'],
                'included' => ['2 unit kipas 220V', 'Kunci pintu 2 pcs', 'Cage nut & baut M6 (24 set)', 'Fixing set dinding', 'Grounding cable'],
                'images' => ['images/products/wallmount-gray-2.jpg', 'images/products/accessory-patch-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Wallmount Rack 15U Depth 600 mm Double Door',
                'sku' => 'BR-WM1560D',
                'category' => 'wallmount-rack',
                'short_description' => 'Wallmount terbesar kami untuk server 1U–2U short depth dan perangkat jaringan lengkap.',
                'description' => "Untuk ruang server mini yang tidak memiliki lantai cukup, Wallmount Rack 15U dengan kedalaman 600 mm mampu menampung server short-depth 1U–2U, switch core, dan UPS dalam satu kabinet dinding.\n\nKapasitas beban statis hingga 80 kg dengan double section berengsel. Dilengkapi 2 kipas dan fixed shelf 1U agar perangkat non-rackmount tetap tertata.",
                'height' => '15U', 'width' => '600 mm', 'depth' => '600 mm', 'load_capacity' => '80 kg',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '2 Tahun',
                'price' => 2850000, 'stock' => 12, 'weight' => 28,
                'specifications' => $base('15U', '600 mm', 80, 'Kaca tempered 5 mm + kunci, section belakang berengsel', '2 kipas 220V di atap + slot ventilasi'),
                'features' => [...$features, 'Double section berengsel untuk akses belakang perangkat'],
                'included' => ['2 unit kipas 220V', '1 fixed shelf 1U', 'Kunci pintu 2 pcs', 'Cage nut & baut M6 (32 set)', 'Fixing set dinding'],
                'images' => ['images/products/wallmount-gray-1.jpg', 'images/products/wallmount-interior-1.jpg', 'images/products/accessory-patch-1.jpg'],
                'is_featured' => false,
            ],
        ];
    }

    // ------------------------------------------------------------------ CLOSE RACK

    private function closeRacks(): array
    {
        $base = fn (int $static, string $front) => [
            'Standar' => 'EIA-310-D, ANSI/EIA RS-310-D, DIN 41491, IEC 60297-2',
            'Material' => 'Baja canai dingin SPCC',
            'Ketebalan Plat' => 'Mounting profile 2,0 mm · Rangka 1,5 mm · Panel 1,0 mm',
            'Finishing' => 'Degreasing, fosfat, powder coating (RAL 9005)',
            'Kapasitas Beban Statis' => "{$static} kg",
            'Kapasitas Beban Dinamis' => '500 kg (dengan roda castor)',
            'Pintu Depan' => $front,
            'Pintu Belakang' => 'Double door perforated hexagonal',
            'Kunci' => 'Swing handle lock untuk pintu depan, belakang & samping',
            'Ventilasi' => '4 kipas 220V di atap + airflow pintu > 75%',
            'Jalur Kabel' => 'Atas & bawah dengan brush entry',
            'Kaki' => '4 roda castor + 4 leveling feet',
            'Proteksi' => 'IP20 (indoor), grounding kit',
        ];

        $features = [
            'Rangka modular dibaut, mudah dibongkar & dirakit ulang di lokasi',
            'Pintu perforated hexagonal dengan area terbuka > 75% untuk airflow maksimal',
            'Mounting profile 2,0 mm dengan penanda U, dapat diatur kedalamannya',
            'Roda castor + leveling feet: mudah dipindah, stabil saat diam',
            'Semua pintu & panel samping terkunci dan dapat dilepas',
        ];

        $included = ['4 unit kipas 220V + fan tray', '1 fixed shelf 1U', 'PDU 6 outlet', 'Cage nut & baut M6 (40 set)', 'Grounding kit', 'Kunci 2 set'];

        return [
            [
                'name' => 'Close Rack 20U 600×800 mm Perforated Door',
                'sku' => 'BR-CR2068',
                'category' => 'close-rack',
                'short_description' => 'Rack berdiri setinggi meja untuk ruang server kecil dan lemari jaringan antar lantai.',
                'description' => "Close Rack 20U adalah rack berdiri setinggi meja kerja, ideal untuk ruang server kecil atau titik distribusi jaringan antar lantai. Kedalaman 800 mm mendukung server 1U–2U standar.\n\nPintu depan perforated hexagonal memberi aliran udara maksimal tanpa mengorbankan keamanan, sementara roda castor memudahkan rack dipindahkan saat perawatan.",
                'height' => '20U', 'width' => '600 mm', 'depth' => '800 mm', 'load_capacity' => '800 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '3 Tahun',
                'price' => 4650000, 'stock' => 15, 'weight' => 55,
                'specifications' => $base(800, 'Perforated hexagonal (airflow > 75%)'),
                'features' => $features,
                'included' => $included,
                'images' => ['images/products/close-rack-black-2.jpg', 'images/products/close-rack-door-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Close Rack 27U 600×800 mm Tempered Glass Door',
                'sku' => 'BR-CR2768G',
                'category' => 'close-rack',
                'short_description' => 'Pintu kaca tempered memamerkan perangkat Anda, favorit untuk ruang server kantor & bank.',
                'description' => "Close Rack 27U dengan pintu depan kaca tempered 5 mm cocok untuk ruang server yang sering dikunjungi tamu atau auditor: lampu indikator perangkat tetap terlihat tanpa membuka pintu.\n\nRack ini banyak dipakai pada proyek kantor cabang bank dan gedung perkantoran karena tampilannya rapi dan profesional.",
                'height' => '27U', 'width' => '600 mm', 'depth' => '800 mm', 'load_capacity' => '800 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '3 Tahun',
                'price' => 5450000, 'stock' => 14, 'weight' => 68,
                'specifications' => $base(800, 'Kaca tempered 5 mm dengan rangka baja'),
                'features' => [...array_slice($features, 0, 1), 'Pintu kaca tempered 5 mm, perangkat terlihat tanpa membuka pintu', ...array_slice($features, 2)],
                'included' => $included,
                'images' => ['images/products/close-rack-glass-1.jpg', 'images/products/close-rack-black-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Close Rack 32U 600×1000 mm Perforated Door',
                'sku' => 'BR-CR32610',
                'category' => 'close-rack',
                'short_description' => 'Kedalaman 1000 mm untuk server rackmount penuh, dengan tinggi yang tetap ramah ruangan.',
                'description' => "Close Rack 32U memadukan kedalaman 1000 mm (cukup untuk server rackmount full-depth) dengan tinggi yang tetap aman untuk ruangan berplafon rendah.\n\nRangka modular dengan mounting profile 2,0 mm sanggup menahan beban statis hingga 800 kg.",
                'height' => '32U', 'width' => '600 mm', 'depth' => '1000 mm', 'load_capacity' => '800 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '3 Tahun',
                'price' => 6550000, 'stock' => 10, 'weight' => 82,
                'specifications' => $base(800, 'Perforated hexagonal (airflow > 75%)'),
                'features' => $features,
                'included' => $included,
                'images' => ['images/products/close-rack-black-1.jpg', 'images/products/close-rack-door-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Close Rack 42U 600×1000 mm Perforated Hexagonal',
                'sku' => 'BR-CR42610',
                'category' => 'close-rack',
                'short_description' => 'Standar ruang server & data center: 42U full-depth dengan airflow pintu lebih dari 75%.',
                'description' => "Close Rack 42U 600×1000 mm adalah standar industri untuk ruang server dan data center. Kedalaman 1000 mm menampung server rackmount, storage, dan perangkat jaringan core dalam satu kabinet.\n\nPintu depan dan belakang perforated hexagonal dengan area terbuka lebih dari 75% memastikan udara dingin dari cold aisle mengalir optimal melewati perangkat. Kapasitas beban statis mencapai 1.000 kg.",
                'height' => '42U', 'width' => '600 mm', 'depth' => '1000 mm', 'load_capacity' => '1000 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '3 Tahun',
                'price' => 8950000, 'stock' => 20, 'weight' => 105,
                'specifications' => $base(1000, 'Perforated hexagonal (airflow > 75%)'),
                'features' => $features,
                'included' => $included,
                'images' => ['images/products/close-rack-chassis-1.jpg', 'images/products/close-rack-black-1.jpg', 'images/products/close-rack-door-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Close Rack 42U 800×1000 mm Network Cabinet',
                'sku' => 'BR-CR42810',
                'category' => 'close-rack',
                'short_description' => 'Lebar 800 mm memberi ruang manajemen kabel vertikal untuk switch core berkepadatan tinggi.',
                'description' => "Versi lebar 800 mm dari rack 42U kami, dirancang khusus untuk network cabinet. Ruang tambahan di kiri-kanan mounting profile dipakai untuk cable manager vertikal, sehingga ratusan patch cord tetap rapi.\n\nSangat direkomendasikan untuk core switch, patch panel fiber, dan area MDF gedung.",
                'height' => '42U', 'width' => '800 mm', 'depth' => '1000 mm', 'load_capacity' => '1000 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '3 Tahun',
                'price' => 10750000, 'stock' => 8, 'weight' => 122,
                'specifications' => [...$base(1000, 'Perforated hexagonal (airflow > 75%)'), 'Manajemen Kabel' => '2 cable manager vertikal 42U'],
                'features' => [...$features, 'Lebar 800 mm dengan 2 cable manager vertikal'],
                'included' => [...$included, '2 cable manager vertikal'],
                'images' => ['images/products/close-rack-black-2.jpg', 'images/products/close-rack-chassis-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Close Rack 45U 800×1100 mm Heavy Duty',
                'sku' => 'BR-CR45811',
                'category' => 'close-rack',
                'short_description' => 'Rack heavy duty berkapasitas 1.500 kg untuk server GPU/AI dan storage berdensitas tinggi.',
                'description' => "Close Rack 45U Heavy Duty dibuat untuk beban paling berat di data center modern: server GPU untuk AI, blade chassis, dan storage array. Rangka diperkuat dengan mounting profile 2,5 mm dan kapasitas beban statis hingga 1.500 kg.\n\nKedalaman 1100 mm dan lebar 800 mm memberi ruang untuk PDU 0U vertikal di kedua sisi serta manajemen kabel daya yang aman.",
                'height' => '45U', 'width' => '800 mm', 'depth' => '1100 mm', 'load_capacity' => '1500 kg',
                'material' => 'Baja SPCC 2,5 mm', 'warranty' => '5 Tahun',
                'price' => 13900000, 'stock' => 6, 'weight' => 148,
                'specifications' => [...$base(1500, 'Perforated hexagonal (airflow > 78%)'), 'Ketebalan Plat' => 'Mounting profile 2,5 mm · Rangka 2,0 mm · Panel 1,2 mm', 'Kapasitas Beban Dinamis' => '800 kg (dengan roda castor heavy duty)'],
                'features' => ['Rangka diperkuat untuk beban statis hingga 1.500 kg', ...array_slice($features, 1), 'Siap untuk 2 PDU 0U vertikal'],
                'included' => [...$included, 'Bracket PDU 0U 2 set'],
                'images' => ['images/products/close-rack-black-1.jpg', 'images/products/close-rack-black-2.jpg', 'images/products/close-rack-door-1.jpg'],
                'is_featured' => true,
            ],
        ];
    }

    // ------------------------------------------------------------------ OPEN RACK

    private function openRacks(): array
    {
        $base = fn (string $type, int $static, string $depth) => [
            'Standar' => 'EIA-310-D 19 inci',
            'Tipe' => $type,
            'Material' => 'Baja SPCC',
            'Ketebalan Plat' => 'Post 2,0 mm · Base 2,5 mm',
            'Finishing' => 'Powder coating hitam (RAL 9005)',
            'Kapasitas Beban Statis' => "{$static} kg",
            'Kedalaman' => $depth,
            'Manajemen Kabel' => 'Cable ring vertikal di kedua post',
            'Kaki' => 'Base plate dengan lubang anchor lantai',
        ];

        $features = [
            'Desain terbuka: akses kabel dari segala arah & airflow alami',
            'Penanda nomor U di setiap post untuk instalasi cepat',
            'Base plate tebal dengan lubang anchor ke lantai',
            'Cable ring vertikal untuk patch cord yang rapi',
        ];

        return [
            [
                'name' => 'Open Rack 2-Post 42U',
                'sku' => 'BR-OR2P42',
                'category' => 'open-rack',
                'short_description' => 'Relay rack 2 tiang untuk patch panel, switch, dan perangkat telekomunikasi.',
                'description' => "Open Rack 2-Post (relay rack) adalah solusi paling hemat untuk ruang telekomunikasi dan MDF/IDF gedung. Dua tiang vertikal menyediakan 42U untuk patch panel, switch, dan perangkat ringan lainnya.\n\nDesain terbuka memudahkan teknisi melakukan patching dari depan maupun belakang.",
                'height' => '42U', 'width' => '530 mm', 'depth' => '380 mm (base)', 'load_capacity' => '400 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '2 Tahun',
                'price' => 2350000, 'stock' => 16, 'weight' => 24,
                'specifications' => $base('2-Post (relay rack)', 400, 'Base 380 mm'),
                'features' => $features,
                'included' => ['Cage nut & baut M6 (40 set)', 'Anchor bolt 4 pcs', 'Grounding lug'],
                'images' => ['images/products/open-rack-rear-1.jpg', 'images/products/open-rack-front-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Open Rack 4-Post 27U Adjustable Depth',
                'sku' => 'BR-OR4P27',
                'category' => 'open-rack',
                'short_description' => 'Rack terbuka 4 tiang dengan kedalaman 600–1000 mm untuk lab dan ruang server kecil.',
                'description' => "Open Rack 4-Post 27U cocok untuk laboratorium jaringan kampus dan ruang server kecil yang membutuhkan akses cepat ke perangkat. Kedalaman dapat diatur dari 600 hingga 1000 mm mengikuti panjang server.\n\nEmpat tiang memberi dukungan depan-belakang sehingga server berat terpasang aman.",
                'height' => '27U', 'width' => '600 mm', 'depth' => '600–1000 mm', 'load_capacity' => '600 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '2 Tahun',
                'price' => 3450000, 'stock' => 11, 'weight' => 36,
                'specifications' => $base('4-Post, kedalaman dapat diatur', 600, '600–1000 mm (adjustable)'),
                'features' => [...$features, 'Kedalaman dapat diatur 600–1000 mm'],
                'included' => ['Cage nut & baut M6 (40 set)', 'Anchor bolt 4 pcs', 'Roda castor opsional'],
                'images' => ['images/products/open-rack-front-1.jpg', 'images/products/open-rack-row-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Open Rack 4-Post 42U Adjustable Depth',
                'sku' => 'BR-OR4P42',
                'category' => 'open-rack',
                'short_description' => 'Open rack ukuran penuh untuk lab, colocation cage, dan ruang telekomunikasi.',
                'description' => "Open Rack 4-Post 42U adalah pilihan utama untuk lingkungan laboratorium, colocation cage, dan ruang telekomunikasi yang membutuhkan kepadatan perangkat tinggi dengan akses kabel tanpa hambatan.\n\nRak ini sudah termasuk PDU 7 outlet dan cable manager horizontal 1U sehingga siap pakai sejak hari pertama.",
                'height' => '42U', 'width' => '600 mm', 'depth' => '600–1000 mm', 'load_capacity' => '800 kg',
                'material' => 'Baja SPCC 2,0 mm', 'warranty' => '2 Tahun',
                'price' => 4250000, 'stock' => 13, 'weight' => 46,
                'specifications' => $base('4-Post, kedalaman dapat diatur', 800, '600–1000 mm (adjustable)'),
                'features' => [...$features, 'Termasuk PDU 7 outlet & cable manager 1U'],
                'included' => ['PDU 7 outlet', 'Cable manager horizontal 1U', 'Cage nut & baut M6 (50 set)', 'Anchor bolt 4 pcs'],
                'images' => ['images/products/open-rack-row-1.jpg', 'images/products/open-rack-rear-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Open Rack 45U Heavy Duty + Vertical Cable Manager',
                'sku' => 'BR-OR4P45',
                'category' => 'open-rack',
                'short_description' => 'Open rack 45U diperkuat dengan cable manager vertikal lebar untuk patching berdensitas tinggi.',
                'description' => "Versi heavy duty dari open rack kami dengan tinggi 45U, base plate 3 mm, dan cable manager vertikal lebar di kedua sisi. Dirancang untuk patching berdensitas tinggi di data center dan ruang telekomunikasi operator.\n\nKapasitas beban statis 1.000 kg membuatnya aman untuk switch chassis dan perangkat transmisi.",
                'height' => '45U', 'width' => '800 mm', 'depth' => '600–1000 mm', 'load_capacity' => '1000 kg',
                'material' => 'Baja SPCC 2,5 mm', 'warranty' => '3 Tahun',
                'price' => 5650000, 'stock' => 7, 'weight' => 62,
                'specifications' => [...$base('4-Post heavy duty', 1000, '600–1000 mm (adjustable)'), 'Ketebalan Plat' => 'Post 2,5 mm · Base 3,0 mm', 'Manajemen Kabel' => '2 cable manager vertikal lebar 150 mm'],
                'features' => [...$features, '2 cable manager vertikal lebar 150 mm'],
                'included' => ['2 cable manager vertikal', 'PDU 12 outlet', 'Cage nut & baut M6 (60 set)', 'Anchor bolt 4 pcs'],
                'images' => ['images/products/open-rack-rear-1.jpg', 'images/products/open-rack-row-1.jpg'],
                'is_featured' => false,
            ],
        ];
    }

    // ------------------------------------------------------------------ SMART PDU

    private function smartPdus(): array
    {
        return [
            [
                'name' => 'PDU Basic 8 Outlet Universal 1U',
                'sku' => 'BR-PDU8U',
                'category' => 'smart-pdu',
                'short_description' => 'PDU rackmount 1U dengan 8 stopkontak universal dan saklar pengaman.',
                'description' => "PDU Basic 8 Outlet adalah distribusi daya sederhana untuk rack wallmount maupun close rack. Dipasang horizontal pada 1U, dilengkapi saklar on/off dengan lampu indikator dan pemutus arus otomatis.\n\nHousing aluminium membuang panas dengan baik dan tidak berkarat.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '45 mm', 'load_capacity' => '16 A / 3.500 W',
                'material' => 'Aluminium alloy', 'warranty' => '1 Tahun',
                'price' => 485000, 'stock' => 60, 'weight' => 1.5,
                'specifications' => [
                    'Input' => '220–240 V AC, 50/60 Hz, 16 A', 'Kapasitas Daya' => '3.500 W',
                    'Outlet' => '8 × Universal', 'Proteksi' => 'Circuit breaker 16 A', 'Saklar' => 'On/Off dengan indikator LED',
                    'Kabel Input' => '3 m, 3 × 1,5 mm²', 'Housing' => 'Aluminium alloy', 'Mounting' => 'Horizontal 1U 19 inci',
                ],
                'features' => ['8 stopkontak universal', 'Circuit breaker 16 A melindungi dari beban berlebih', 'Saklar dengan indikator LED', 'Housing aluminium, ringan & tidak berkarat'],
                'included' => ['Bracket 19 inci', 'Baut & cage nut 4 set'],
                'images' => ['images/products/pdu-basic-1.jpg', 'images/products/pdu-smart-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'PDU 12 Outlet IEC C13 1U Surge Protection',
                'sku' => 'BR-PDU12C',
                'category' => 'smart-pdu',
                'short_description' => 'Outlet IEC C13 standar server dengan proteksi lonjakan tegangan.',
                'description' => "PDU 12 Outlet IEC C13 menggunakan konektor standar server dan perangkat jaringan enterprise, sehingga sambungan lebih aman dan tidak mudah lepas.\n\nModul surge protection meredam lonjakan tegangan dari jaringan listrik sebelum mencapai perangkat Anda.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '45 mm', 'load_capacity' => '16 A / 3.500 W',
                'material' => 'Aluminium alloy', 'warranty' => '2 Tahun',
                'price' => 1250000, 'stock' => 40, 'weight' => 2,
                'specifications' => [
                    'Input' => '220–240 V AC, 50/60 Hz, 16 A', 'Kapasitas Daya' => '3.500 W',
                    'Outlet' => '12 × IEC C13', 'Proteksi' => 'Surge protection 6,5 kA + circuit breaker',
                    'Kabel Input' => '3 m, plug C20 / Schuko', 'Housing' => 'Aluminium alloy', 'Mounting' => 'Horizontal 1U 19 inci',
                ],
                'features' => ['12 outlet IEC C13 standar server', 'Surge protection 6,5 kA', 'Circuit breaker 16 A', 'Kabel input 3 m'],
                'included' => ['Bracket 19 inci', 'Kabel power C13–C14 1 m (4 pcs)', 'Baut & cage nut 4 set'],
                'images' => ['images/products/pdu-basic-1.jpg', 'images/products/pdu-smart-2.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Metered PDU 16 Outlet 0U dengan Layar Ampere',
                'sku' => 'BR-MPDU16',
                'category' => 'smart-pdu',
                'short_description' => 'PDU vertikal 0U dengan layar LCD untuk memantau arus listrik rack secara langsung.',
                'description' => "Metered PDU dipasang vertikal (0U) di sisi rack sehingga tidak memakan slot U. Layar LCD menampilkan arus (ampere) secara real-time, membantu teknisi mencegah beban berlebih sebelum terjadi trip.\n\nKombinasi 12 outlet C13 dan 4 outlet C19 mendukung server dan perangkat berdaya besar.",
                'height' => '0U (vertikal)', 'width' => '55 mm', 'depth' => '55 mm', 'load_capacity' => '16 A / 3.680 W',
                'material' => 'Aluminium alloy', 'warranty' => '2 Tahun',
                'price' => 3750000, 'stock' => 22, 'weight' => 4.5,
                'specifications' => [
                    'Input' => '220–240 V AC, 50/60 Hz, 16 A', 'Kapasitas Daya' => '3.680 W',
                    'Outlet' => '12 × IEC C13 + 4 × IEC C19', 'Monitoring' => 'Layar LCD ampere lokal',
                    'Proteksi' => 'Circuit breaker 16 A', 'Panjang Bodi' => '1.200 mm', 'Mounting' => 'Vertikal 0U (tool-less button)',
                ],
                'features' => ['Tidak memakan slot U (vertikal 0U)', 'Layar LCD arus real-time', '12 × C13 + 4 × C19', 'Pemasangan tool-less'],
                'included' => ['Bracket 0U 2 pcs', 'Kabel input 3 m'],
                'images' => ['images/products/pdu-smart-1.jpg', 'images/products/pdu-smart-2.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Smart PDU Switched 24 Outlet 0U SNMP',
                'sku' => 'BR-SPDU24',
                'category' => 'smart-pdu',
                'short_description' => 'Kontrol & monitoring daya per outlet dari jarak jauh via web, SNMP v1/v2/v3, dan RS485.',
                'description' => "Smart PDU Switched memungkinkan Anda menyalakan, mematikan, dan me-restart setiap outlet dari jarak jauh, sangat berguna untuk me-reboot server yang hang tanpa harus datang ke data center.\n\nMendukung Remote Network Management via web browser, SNMP v1/v2/v3, Modbus RS485, cascade hingga 4 unit, serta notifikasi email ketika tegangan atau arus melewati ambang batas (voltage threshold).",
                'height' => '0U (vertikal)', 'width' => '56 mm', 'depth' => '60 mm', 'load_capacity' => '32 A / 7.360 W',
                'material' => 'Aluminium alloy', 'warranty' => '3 Tahun',
                'price' => 14500000, 'stock' => 9, 'weight' => 6.5,
                'specifications' => [
                    'Input' => '220–240 V AC, 50/60 Hz, 32 A', 'Kapasitas Daya' => '7.360 W',
                    'Outlet' => '20 × IEC C13 + 4 × IEC C19, switchable per outlet',
                    'Monitoring' => 'Arus, tegangan, daya (kW), energi (kWh) per outlet',
                    'Konektivitas' => 'Ethernet RJ45, Web UI, SNMP v1/v2/v3, Modbus RS485',
                    'Fitur Lanjut' => 'Cascade 4 unit, voltage threshold & alarm email',
                    'Sensor Opsional' => 'Suhu & kelembapan', 'Mounting' => 'Vertikal 0U',
                ],
                'features' => ['On/off/reboot tiap outlet dari jarak jauh', 'Monitoring kWh untuk perhitungan PUE', 'SNMP v1/v2/v3 & Modbus RS485', 'Cascade hingga 4 PDU dengan 1 IP', 'Alarm email saat melewati ambang batas'],
                'included' => ['Bracket 0U 2 pcs', 'Kabel input 3 m', 'Port sensor suhu (sensor dijual terpisah)', 'Panduan konfigurasi'],
                'images' => ['images/products/pdu-smart-1.jpg', 'images/products/pdu-smart-2.jpg', 'images/products/pdu-basic-1.jpg'],
                'is_featured' => true,
            ],
        ];
    }

    // ------------------------------------------------------------------ AISLE CONTAINMENT

    private function aisleContainments(): array
    {
        $base = [
            'Rangka' => 'Profil aluminium ekstrusi anodized',
            'Atap' => 'Panel polikarbonat 5 mm / kaca tempered',
            'Pintu' => 'Sliding door otomatis dengan sensor, kaca tempered',
            'Kompatibilitas' => 'Rack 42U/45U/48U lebar 600 & 800 mm, berbagai merek',
            'Sensor' => 'Suhu & kelembapan (3 titik per rack), sensor pintu',
            'Monitoring' => 'Terintegrasi DCIM, SNMP, dashboard web',
            'Keselamatan' => 'Atap drop-out otomatis saat alarm kebakaran',
            'Pencahayaan' => 'LED strip dengan sensor gerak',
        ];

        $features = [
            'Memisahkan udara panas & dingin, menurunkan PUE hingga 20–30%',
            'Mencegah hot spot dan resirkulasi udara',
            'Atap otomatis terbuka saat alarm kebakaran (aman untuk sistem gas FM-200)',
            'Monitoring suhu real-time terintegrasi DCIM',
            'Modular: mudah ditambah seiring pertumbuhan rack',
        ];

        return [
            [
                'name' => 'Smart Cold Aisle Containment Single Row (6 Rack)',
                'sku' => 'BR-CAC-S6',
                'category' => 'aisle-containment',
                'short_description' => 'Paket containment satu baris untuk 6 rack, cocok untuk ruang server menengah.',
                'description' => "Paket Smart Cold Aisle Containment Single Row menutup lorong udara dingin di depan 6 rack sehingga udara dingin dari AC presisi langsung masuk ke perangkat tanpa bercampur dengan udara panas.\n\nHarga paket sudah termasuk survei lokasi, desain, dan instalasi oleh tim teknisi BinusRack di area Jabodetabek.",
                'height' => '42U / 2.000 mm', 'width' => '3.600 mm (6 rack)', 'depth' => '1.200 mm (lorong)', 'load_capacity' => '-',
                'material' => 'Aluminium anodized + polikarbonat', 'warranty' => '2 Tahun',
                'price' => 68500000, 'stock' => 4, 'weight' => 380,
                'specifications' => [...$base, 'Konfigurasi' => 'Single row, 6 rack, 1 sliding door'],
                'features' => $features,
                'included' => ['Rangka & atap containment 6 rack', '1 sliding door otomatis', '6 sensor suhu & kelembapan', 'Survei, desain & instalasi'],
                'images' => ['images/products/containment-inrow-1.jpg', 'images/products/containment-row-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Smart Cold Aisle Containment Double Row (12 Rack)',
                'sku' => 'BR-CAC-D12',
                'category' => 'aisle-containment',
                'short_description' => 'Containment dua baris berhadapan untuk 12 rack dengan dua sliding door otomatis.',
                'description' => "Konfigurasi double row menempatkan dua baris rack saling berhadapan dengan lorong dingin tertutup di tengah. Inilah desain paling umum di data center Tier III–IV.\n\nDilengkapi dua sliding door otomatis, atap polikarbonat drop-out, dan 12 titik sensor suhu yang terhubung ke dashboard DCIM.",
                'height' => '42U / 2.000 mm', 'width' => '3.600 mm (2 × 6 rack)', 'depth' => '1.200 mm (lorong)', 'load_capacity' => '-',
                'material' => 'Aluminium anodized + polikarbonat', 'warranty' => '2 Tahun',
                'price' => 128000000, 'stock' => 3, 'weight' => 690,
                'specifications' => [...$base, 'Konfigurasi' => 'Double row, 12 rack, 2 sliding door'],
                'features' => $features,
                'included' => ['Rangka & atap containment 12 rack', '2 sliding door otomatis', '12 sensor suhu & kelembapan', 'Survei, desain & instalasi'],
                'images' => ['images/products/containment-perimeter-1.jpg', 'images/products/containment-row-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Hot Aisle Containment + Chimney (12 Rack)',
                'sku' => 'BR-HAC-C12',
                'category' => 'aisle-containment',
                'short_description' => 'Menyalurkan udara panas langsung ke plenum plafon melalui chimney duct.',
                'description' => "Hot Aisle Containment dengan chimney menangkap udara panas dari bagian belakang rack dan menyalurkannya langsung ke plenum plafon, menuju unit pendingin. Ruangan di luar containment tetap sejuk dan nyaman bagi teknisi.\n\nSolusi ideal untuk ruangan dengan plafon tinggi dan sistem return air di atas plafon.",
                'height' => '42U + chimney', 'width' => '3.600 mm (2 × 6 rack)', 'depth' => '1.200 mm (lorong)', 'load_capacity' => '-',
                'material' => 'Aluminium anodized + panel baja', 'warranty' => '2 Tahun',
                'price' => 142000000, 'stock' => 2, 'weight' => 760,
                'specifications' => [...$base, 'Konfigurasi' => 'Hot aisle 12 rack + chimney duct ke plenum'],
                'features' => [...$features, 'Chimney duct menyalurkan udara panas ke plenum plafon'],
                'included' => ['Rangka containment 12 rack', 'Chimney duct', '2 sliding door otomatis', 'Sensor suhu & kelembapan', 'Survei, desain & instalasi'],
                'images' => ['images/products/containment-chimney-1.jpg', 'images/products/containment-row-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'In-Row Cooling 25 kW Terintegrasi Containment',
                'sku' => 'BR-IRC-25',
                'category' => 'aisle-containment',
                'short_description' => 'Pendingin presisi di antara rack, lebih dekat ke sumber panas, lebih hemat energi.',
                'description' => "In-Row Cooling ditempatkan sejajar di antara rack sehingga udara dingin dihembuskan tepat di depan perangkat dan udara panas langsung dihisap dari belakang. Jarak tempuh udara yang pendek membuat pendinginan jauh lebih efisien dibanding AC ruangan.\n\nKontrol pintar dengan layar sentuh LCD, kompresor inverter, dan integrasi penuh dengan sistem aisle containment BinusRack. Garansi 2 tahun.",
                'height' => '42U / 2.000 mm', 'width' => '300 mm', 'depth' => '1.200 mm', 'load_capacity' => '25 kW pendinginan',
                'material' => 'Baja galvanis powder coating', 'warranty' => '2 Tahun',
                'price' => 165000000, 'stock' => 3, 'weight' => 210,
                'specifications' => [
                    'Kapasitas Pendinginan' => '25 kW', 'Kompresor' => 'DC inverter',
                    'Refrigeran' => 'R410A', 'Kontrol' => 'Layar sentuh LCD 7 inci',
                    'Konektivitas' => 'SNMP, Modbus RS485, BMS', 'Daya' => '380–415 V, 3 phase',
                    'Dimensi' => '300 × 1.200 × 2.000 mm', 'Kompatibilitas' => 'Aisle containment BinusRack & rack 42U',
                ],
                'features' => ['Udara dingin tepat di depan perangkat', 'Kompresor inverter hemat energi', 'Kontrol pintar layar sentuh', 'Terintegrasi dengan containment & DCIM'],
                'included' => ['Unit in-row cooling', 'Sensor suhu remote 3 pcs', 'Instalasi & commissioning'],
                'images' => ['images/products/containment-inrow-1.jpg', 'images/products/containment-perimeter-1.jpg'],
                'is_featured' => false,
            ],
        ];
    }

    // ------------------------------------------------------------------ ACCESSORIES

    private function accessories(): array
    {
        return [
            [
                'name' => 'Fixed Shelf 1U Depth 550 mm',
                'sku' => 'BR-FS155',
                'category' => 'accessories',
                'short_description' => 'Rak tambahan untuk perangkat non-rackmount seperti modem, NVR, atau mini PC.',
                'description' => "Fixed Shelf 1U dipasang pada mounting profile rack dan berfungsi sebagai alas untuk perangkat yang tidak memiliki telinga rackmount, seperti modem ISP, NVR, atau mini PC.\n\nPermukaan berlubang ventilasi menjaga sirkulasi udara perangkat di atasnya.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '550 mm', 'load_capacity' => '30 kg',
                'material' => 'Baja SPCC 1,2 mm', 'warranty' => '1 Tahun',
                'price' => 185000, 'stock' => 120, 'weight' => 2.5,
                'specifications' => ['Material' => 'Baja SPCC 1,2 mm', 'Kapasitas Beban' => '30 kg', 'Kedalaman' => '550 mm (untuk rack 800 mm)', 'Finishing' => 'Powder coating hitam', 'Ventilasi' => 'Pola lubang di seluruh permukaan'],
                'features' => ['Kapasitas beban 30 kg', 'Permukaan berventilasi', 'Termasuk baut & cage nut'],
                'included' => ['Cage nut & baut M6 (4 set)'],
                'images' => ['images/products/accessory-fiber-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Cable Manager Horizontal 1U',
                'sku' => 'BR-CM1U',
                'category' => 'accessories',
                'short_description' => 'Merapikan patch cord di antara patch panel dan switch.',
                'description' => "Cable Manager Horizontal 1U dengan 5 ring baja menjaga patch cord tetap rapi dan tidak menutupi port perangkat. Dipasang di antara patch panel dan switch untuk tampilan rack yang profesional.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '60 mm', 'load_capacity' => '-',
                'material' => 'Baja SPCC 1,5 mm', 'warranty' => '1 Tahun',
                'price' => 135000, 'stock' => 150, 'weight' => 0.8,
                'specifications' => ['Material' => 'Baja SPCC 1,5 mm', 'Jumlah Ring' => '5 ring baja', 'Finishing' => 'Powder coating hitam', 'Mounting' => '1U 19 inci'],
                'features' => ['5 ring baja kokoh', 'Ujung ring membulat, aman untuk kabel', 'Pemasangan 1U standar'],
                'included' => ['Cage nut & baut M6 (4 set)'],
                'images' => ['images/products/accessory-patch-1.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Patch Panel 24 Port Cat6 1U',
                'sku' => 'BR-PP24C6',
                'category' => 'accessories',
                'short_description' => 'Patch panel UTP Cat6 dengan label nomor port dan cable support di belakang.',
                'description' => "Patch Panel 24 Port Cat6 menjadi titik terminasi kabel horizontal dari setiap ruangan menuju rack. Port bernomor dan area label memudahkan dokumentasi jaringan.\n\nMendukung punch-down IDC tipe 110 dan Krone, dengan cable support bar di bagian belakang.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '100 mm', 'load_capacity' => '-',
                'material' => 'Baja SPCC + PCB', 'warranty' => '1 Tahun',
                'price' => 425000, 'stock' => 85, 'weight' => 1.2,
                'specifications' => ['Kategori' => 'Cat6 UTP, 250 MHz', 'Jumlah Port' => '24 × RJ45', 'Terminasi' => 'IDC 110 / Krone, T568A & T568B', 'Material' => 'Baja SPCC + PCB FR4', 'Mounting' => '1U 19 inci'],
                'features' => ['Cat6 hingga 250 MHz', 'Port bernomor & area label', 'Cable support bar belakang'],
                'included' => ['Cable tie 24 pcs', 'Cage nut & baut M6 (4 set)'],
                'images' => ['images/products/accessory-patch-1.jpg', 'images/products/accessory-fiber-1.jpg'],
                'is_featured' => true,
            ],
            [
                'name' => 'Fan Tray 4 Kipas 1U dengan Thermostat',
                'sku' => 'BR-FAN4T',
                'category' => 'accessories',
                'short_description' => 'Menambah sirkulasi udara rack; kipas menyala otomatis sesuai suhu.',
                'description' => "Fan Tray 1U berisi 4 kipas 220V yang dipasang di bagian atas atau tengah rack. Thermostat digital menyalakan kipas secara otomatis ketika suhu melewati ambang batas, sehingga lebih hemat listrik dan senyap.",
                'height' => '1U', 'width' => '482 mm', 'depth' => '300 mm', 'load_capacity' => '-',
                'material' => 'Baja SPCC 1,2 mm', 'warranty' => '1 Tahun',
                'price' => 650000, 'stock' => 45, 'weight' => 3,
                'specifications' => ['Jumlah Kipas' => '4 × 120 mm, 220 V', 'Kontrol' => 'Thermostat digital dengan display suhu', 'Aliran Udara' => '4 × 105 CFM', 'Material' => 'Baja SPCC 1,2 mm', 'Mounting' => '1U 19 inci'],
                'features' => ['Thermostat otomatis dengan display', '4 kipas 120 mm', 'Hemat listrik & senyap'],
                'included' => ['Kabel power 2 m', 'Cage nut & baut M6 (4 set)'],
                'images' => ['images/products/close-rack-black-2.jpg'],
                'is_featured' => false,
            ],
            [
                'name' => 'Rail Slide Server Universal (Sepasang)',
                'sku' => 'BR-RS700',
                'category' => 'accessories',
                'short_description' => 'Rel geser untuk server rackmount, tarik keluar untuk servis tanpa membongkar.',
                'description' => "Rail Slide universal memungkinkan server atau perangkat rackmount ditarik keluar seperti laci untuk perawatan, tanpa perlu melepas perangkat dari rack. Panjang dapat disesuaikan untuk rack kedalaman 600–1000 mm.",
                'height' => '1U–4U', 'width' => '-', 'depth' => '480–720 mm', 'load_capacity' => '45 kg',
                'material' => 'Baja galvanis', 'warranty' => '1 Tahun',
                'price' => 395000, 'stock' => 55, 'weight' => 2.8,
                'specifications' => ['Panjang' => '480–720 mm (adjustable)', 'Kapasitas Beban' => '45 kg per pasang', 'Tipe' => 'Ball-bearing, 3 section full extension', 'Material' => 'Baja galvanis'],
                'features' => ['Full extension, perangkat bisa ditarik penuh', 'Ball-bearing halus', 'Panjang dapat diatur'],
                'included' => ['Rail kiri & kanan', 'Baut pemasangan'],
                'images' => ['images/products/accessory-rail-1.jpg'],
                'is_featured' => false,
            ],
        ];
    }
}
