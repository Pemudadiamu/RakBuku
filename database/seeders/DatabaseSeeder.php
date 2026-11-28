<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin default untuk mengelola kategori & koleksi lokal.
        // Ganti password ini setelah login pertama kali!
        User::firstOrCreate(
            ['email' => 'admin@rakbuku.test'],
            [
                'name' => 'Admin RakBuku',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        $categories = [
            ['name' => 'Fiksi', 'slug' => 'fiksi', 'description' => 'Cerita renggang dan novel.'],
            ['name' => 'Non-Fiksi', 'slug' => 'non-fiksi', 'description' => 'Buku pengetahuan dan referensi.'],
            ['name' => 'Domain Publik', 'slug' => 'domain-publik', 'description' => 'Karya klasik yang bebas hak cipta.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
