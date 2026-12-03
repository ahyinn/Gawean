<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Password otomatis di-hash oleh cast 'hashed' pada model Admin.
        Admin::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            ['name' => 'Admin Gawean', 'password' => 'admin123']
        );
    }
}