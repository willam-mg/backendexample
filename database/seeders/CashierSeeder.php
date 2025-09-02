<?php

namespace Database\Seeders;

use App\Models\Cashier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CashierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create([
            'email' => 'cashier@cashier.com',
            'password' => Hash::make('12345678'),
            'role' => 'cashier',
        ]);
        
        Cashier::create([
            'name' => 'Juan Perez',
            'phone' => '7897899',
            'address' => 'calle 123',
            'shift' => 'tarde',
            'user_id' => $user->id
        ]);
    }
}
