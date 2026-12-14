<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun demo (password semua: "password"):
     *  - Admin     : admin@binusrack.test
     *  - Pelanggan : budi@binusrack.test
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin BinusRack',
            'email' => 'admin@binusrack.test',
            'phone' => '081200000001',
            'role' => User::ROLE_ADMIN,
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@binusrack.test',
            'phone' => '081234567890',
        ]);

        foreach ([
            ['Siti Rahmawati', 'siti@contoh.test', '081311112222'],
            ['Andi Wijaya', 'andi@contoh.test', '081522223333'],
            ['Dewi Lestari', 'dewi@contoh.test', '081733334444'],
            ['Rizky Pratama', 'rizky@contoh.test', '081944445555'],
        ] as [$name, $email, $phone]) {
            User::factory()->create(compact('name', 'email', 'phone'));
        }

        $this->call([
            ProductSeeder::class,
            OrderSeeder::class,
        ]);

        ContactMessage::insert([
            [
                'name' => 'Hendra Gunawan', 'email' => 'hendra@pt-maju.test', 'phone' => '081277788899',
                'company' => 'PT Maju Bersama', 'subject' => 'Permintaan Penawaran (RFQ)',
                'message' => 'Kami membutuhkan 4 unit Close Rack 42U 600x1000 beserta instalasi di Cikarang. Mohon dikirimkan penawaran resmi.',
                'read_at' => null, 'created_at' => now()->subHours(3), 'updated_at' => now()->subHours(3),
            ],
            [
                'name' => 'Maria Ulfa', 'email' => 'maria@kampus.test', 'phone' => null,
                'company' => 'Universitas Contoh', 'subject' => 'Konsultasi Produk',
                'message' => 'Untuk lab jaringan berisi 30 switch, lebih baik open rack atau close rack? Ruangan sudah ber-AC.',
                'read_at' => now()->subDay(), 'created_at' => now()->subDays(2), 'updated_at' => now()->subDay(),
            ],
        ]);
    }
}
