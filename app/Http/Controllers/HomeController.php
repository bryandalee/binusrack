<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Product::where('is_featured', true)->orderBy('category')->take(8)->get();
        $categoryCounts = Product::selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        $promos = [
            [
                'tag' => 'Bundling', 'title' => 'Beli 2 Close Rack 42U, Gratis Wallmount 6U',
                'desc' => 'Berlaku untuk seri BR-CR42610 & BR-CR42810 selama persediaan masih ada.',
                'cta' => 'Lihat Close Rack', 'url' => route('products.index', ['category' => 'close-rack']),
                'image' => 'images/products/close-rack-chassis-1.jpg', 'style' => 'dark',
            ],
            [
                'tag' => 'Produk Baru', 'title' => 'Smart PDU dengan Monitoring Jarak Jauh',
                'desc' => 'SNMP v1/v2/v3, RS485, cascade 4 unit, dan alarm ambang tegangan.',
                'cta' => 'Kenali Smart PDU', 'url' => route('products.index', ['category' => 'smart-pdu']),
                'image' => 'images/products/pdu-smart-1.jpg', 'style' => 'blue',
            ],
            [
                'tag' => 'Data Center', 'title' => 'Smart Cold Aisle Containment',
                'desc' => 'Turunkan PUE hingga 30% dengan sensor & otomasi terintegrasi DCIM.',
                'cta' => 'Konsultasi Gratis', 'url' => route('products.index', ['category' => 'aisle-containment']),
                'image' => 'images/products/containment-perimeter-1.jpg', 'style' => 'light',
            ],
        ];

        $projects = [
            ['client' => 'PT Contoh Teknologi Nusantara', 'scope' => '24 unit Close Rack 42U 600×1000 + cold aisle containment', 'location' => 'Cikarang, Jawa Barat', 'sector' => 'Data Center Tier III', 'image' => 'images/site/project-4.jpg'],
            ['client' => 'Bank Contoh Sejahtera', 'scope' => 'Close Rack glass door di 12 kantor cabang', 'location' => 'Jabodetabek', 'sector' => 'Perbankan', 'image' => 'images/site/project-2.jpg'],
            ['client' => 'Universitas Contoh Indonesia', 'scope' => 'Lab jaringan: 10 Open Rack 4-post + patching', 'location' => 'Depok, Jawa Barat', 'sector' => 'Pendidikan', 'image' => 'images/site/project-5.jpg'],
            ['client' => 'Gedung Mitra Sejahtera', 'scope' => 'Hot aisle containment + chimney untuk 2 baris rack', 'location' => 'Jakarta Selatan', 'sector' => 'Perkantoran', 'image' => 'images/site/project-1.jpg'],
        ];

        $comparison = [
            'wallmount-rack' => ['best_for' => 'Jaringan kantor kecil, CCTV, SOHO dengan ruang terbatas', 'size' => '4U – 15U', 'depth' => '400 – 600 mm', 'load' => 'hingga 80 kg', 'key' => 'Dipasang di dinding, hemat ruang lantai'],
            'close-rack' => ['best_for' => 'Server enterprise, ruang server, perangkat GPU/AI', 'size' => '20U – 45U', 'depth' => '800 – 1100 mm', 'load' => 'hingga 1.500 kg', 'key' => 'Tertutup & terkunci, pintu perforated airflow > 75%'],
            'open-rack' => ['best_for' => 'Laboratorium, ruang telekomunikasi, colocation cage', 'size' => '27U – 45U', 'depth' => '600 – 1000 mm', 'load' => 'hingga 1.000 kg', 'key' => 'Akses kabel 360° & sirkulasi udara alami'],
            'smart-pdu' => ['best_for' => 'Distribusi & monitoring daya di dalam rack', 'size' => '1U / 0U vertikal', 'depth' => '8 – 24 outlet', 'load' => '16 A – 32 A', 'key' => 'Kontrol per outlet via web & SNMP'],
            'aisle-containment' => ['best_for' => 'Data center yang ingin efisiensi pendinginan', 'size' => '6 – 12 rack / modul', 'depth' => 'Lorong 1.200 mm', 'load' => 'PUE turun 20–30%', 'key' => 'Sensor suhu real-time & atap drop-out'],
        ];

        $faqs = [
            ['q' => 'Apa arti satuan "U" pada rack server?', 'a' => '1U (rack unit) = 44,45 mm atau 1,75 inci tinggi ruang pemasangan. Rack 42U berarti memiliki 42 slot setinggi 1U untuk perangkat seperti server, switch, atau patch panel.'],
            ['q' => 'Bagaimana memilih kedalaman rack yang tepat?', 'a' => 'Ukur perangkat terdalam Anda lalu tambahkan ±150–200 mm untuk kabel di belakang. Switch & patch panel cukup 450–600 mm, sedangkan server rackmount umumnya butuh 1000 mm.'],
            ['q' => 'Apakah harga sudah termasuk ongkir & instalasi?', 'a' => 'Untuk area Jabodetabek, pengiriman dengan Armada BinusRack gratis sekaligus instalasi oleh teknisi kami. Di luar Jabodetabek, ongkir dihitung otomatis saat checkout sesuai berat & kurir.'],
            ['q' => 'Metode pembayaran apa saja yang tersedia?', 'a' => 'Virtual Account BCA, Mandiri, BNI, BRI, QRIS (GoPay, OVO, DANA, ShopeePay), dan transfer bank manual. Untuk perusahaan tersedia invoice/PO melalui tim sales.'],
            ['q' => 'Bagaimana cara melacak pesanan saya?', 'a' => 'Buka menu Lacak Pesanan lalu masukkan nomor pesanan (contoh: BR-261123-AB12) atau nomor resi kurir. Status juga bisa dilihat di menu Pesanan Saya setelah login.'],
        ];

        return view('home', compact('featured', 'categoryCounts', 'promos', 'projects', 'comparison', 'faqs'));
    }

    public function about()
    {
        return view('about');
    }

    public function credits()
    {
        $credits = json_decode(file_get_contents(resource_path('data/image-credits.json')), true);

        return view('credits', compact('credits'));
    }
}
