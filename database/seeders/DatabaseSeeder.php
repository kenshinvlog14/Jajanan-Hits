<?php

namespace Database\Seeders;

use App\Models\MenuMakanan;
use Illuminate\Database\Seeder;

class MenuMakananSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
        MenuMakananSeeder::class,
    ]);
        $menus = [
            [
                'nama_menu' => 'Tahu Isi Gurih',
                'kategori' => 'Camilan',
                'harga' => 12000,
                'deskripsi' => 'Tahu renyah di luar dengan isian sayuran segar krispi.',
                'gambar' => 'https://images.unsplash.com/photo-1541832676-9b763b0239ab?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'nama_menu' => 'Panada Ikan Cakalang',
                'kategori' => 'Spesial',
                'harga' => 18000,
                'deskripsi' => 'Roti goreng Manado dengan isian cakalang pampis pedas gurih.',
                'gambar' => 'https://images.unsplash.com/photo-1626777552726-4a6b54c97e46?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'nama_menu' => 'Dimsum Ayam Udang',
                'kategori' => 'Favorit',
                'harga' => 25000,
                'deskripsi' => 'Dimsum kukus olahan ayam & udang segar disajikan dengan saus pedas.',
                'gambar' => 'https://images.unsplash.com/photo-1496116218417-1a781b1c416c?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'nama_menu' => 'Pastel Spesial Telur',
                'kategori' => 'Camilan',
                'harga' => 15000,
                'deskripsi' => 'Pastel krispi isian telur, bihun, dan wortel kaya rasa.',
                'gambar' => 'https://images.unsplash.com/photo-1601050690597-df0568f70950?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'nama_menu' => 'Risol Mayo Smoked Beef',
                'kategori' => 'Favorit',
                'harga' => 15000,
                'deskripsi' => 'Risol mayo lumer dengan filling smoked beef premium.',
                'gambar' => 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'nama_menu' => 'Kroket Kentang Daging',
                'kategori' => 'Spesial',
                'harga' => 16000,
                'deskripsi' => 'Olahan kentang lembut isi olahan daging sapi cincang gurih.',
                'gambar' => 'https://images.unsplash.com/photo-1541529086526-db283c563270?auto=format&fit=crop&w=500&q=80',
            ],
        ];

        foreach ($menus as $menu) {
            MenuMakanan::create($menu);
        }
    }
}