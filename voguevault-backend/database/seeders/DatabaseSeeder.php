<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin
        User::updateOrCreate(
            ['email' => 'admin@voguevault.com'],
            [
                'name' => 'System Admin',
                'password' => \Illuminate\Support\Facades\Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        // Vendor
        $vendorUser = User::updateOrCreate(
            ['email' => 'vendor@voguevault.com'],
            [
                'name' => 'Fashion Store',
                'password' => \Illuminate\Support\Facades\Hash::make('vendor123'),
                'role' => 'vendor',
            ]
        );

        \App\Models\Vendor::updateOrCreate(
            ['user_id' => $vendorUser->id],
            [
                'store_name' => 'Vogue Couture',
                'business_address' => '123 Fashion Ave, NY',
                'status' => 'approved',
            ]
        );

        // Customer
        $customerUser = User::updateOrCreate(
            ['email' => 'customer@voguevault.com'],
            [
                'name' => 'Maria Santos',
                'password' => \Illuminate\Support\Facades\Hash::make('customer123'),
                'role' => 'customer',
                'phone' => '+63912345678',
                'address' => '456 Shopping District, Manila, Philippines',
            ]
        );

        \App\Models\Customer::updateOrCreate(
            ['user_id' => $customerUser->id],
            ['loyalty_points' => 0]
        );
    }
}
