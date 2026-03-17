<?php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buat akun admin
        User::create([
            'name'     => 'Admin Catering',
            'email'    => 'admin@catering.com',
            'password' => Hash::make('password'),
            'role'     => 'admin',
            'phone'    => '08123456789',
        ]);

        // Kategori
        $categories = ['Nasi', 'Lauk Pauk', 'Sayuran', 'Minuman', 'Kue & Snack'];
        foreach ($categories as $name) {
            Category::create(['name' => $name]);
        }

        // Menu sample
        $menus = [
            ['category_id' => 1, 'name' => 'Nasi Tumpeng Komplit',  'price' => 350000],
            ['category_id' => 1, 'name' => 'Nasi Box Ayam Bakar',   'price' => 35000],
            ['category_id' => 1, 'name' => 'Nasi Padang Spesial',   'price' => 40000],
            ['category_id' => 2, 'name' => 'Ayam Goreng Crispy',    'price' => 45000],
            ['category_id' => 2, 'name' => 'Rendang Daging Sapi',   'price' => 65000],
            ['category_id' => 2, 'name' => 'Ikan Bakar Bumbu Bali', 'price' => 55000],
            ['category_id' => 3, 'name' => 'Gado-Gado Spesial',     'price' => 28000],
            ['category_id' => 3, 'name' => 'Capcay Seafood',        'price' => 55000],
            ['category_id' => 4, 'name' => 'Es Buah Segar',         'price' => 15000],
            ['category_id' => 4, 'name' => 'Jus Alpukat',           'price' => 18000],
            ['category_id' => 5, 'name' => 'Kue Lapis Legit',       'price' => 120000],
            ['category_id' => 5, 'name' => 'Risoles Mayo',          'price' => 8000],
        ];

        foreach ($menus as $menu) {
            Menu::create(array_merge($menu, [
                'description'  => 'Menu lezat pilihan terbaik.',
                'is_available' => true,
            ]));
        }
    }
}