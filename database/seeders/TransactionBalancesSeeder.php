<?php

namespace Database\Seeders;

use App\Models\TransactionBalance;
use Illuminate\Database\Seeder;

class TransactionBalancesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        TransactionBalance::insert([
            'opening_balance' => 500000,
            'closing_balance' => 0,
            'opening_date' => date('Y-m-d'),
            'closing_date' => date('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }
}
