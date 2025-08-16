<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'Admin Konten',
            'email' => 'admin.content@bps.go.id',
            'password' => Hash::make('password123'),
            'role' => 'admin_content',
            'is_active' => true
        ]);

        User::create([
            'name' => 'Admin Persetujuan',
            'email' => 'admin.approval@bps.go.id', 
            'password' => Hash::make('password123'),
            'role' => 'admin_approval',
            'is_active' => true
        ]);
    }
}