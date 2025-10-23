<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TransactionPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $now = now();
        $permissions = [
            [
                'title' => 'transaction_access',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'transaction_head_view',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'transaction_head_create',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'transaction_head_edit',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'transaction_view',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'transaction_create',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        \App\Models\Permission::insert($permissions);
    }
}
