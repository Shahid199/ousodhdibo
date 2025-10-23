<?php

namespace Database\Seeders;

use App\Models\TransactionHead as TransactionHeadModel;
use Illuminate\Database\Seeder;

class TransactionHeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $now = now();
        $data = [
            [
                'name' => 'Purchase',
                'short_description' => 'Purchase',
                'transaction_type' => TransactionHeadModel::OUT,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Toplist',
                'short_description' => 'Toplist',
                'transaction_type' => TransactionHeadModel::IN,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Salary',
                'short_description' => 'Salary',
                'transaction_type' => TransactionHeadModel::OUT,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Loan',
                'short_description' => 'Loan',
                'transaction_type' => TransactionHeadModel::OUT,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Revert Purchase',
                'short_description' => 'Revert Purchase',
                'transaction_type' => TransactionHeadModel::IN,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Repay Loan',
                'short_description' => 'Repay Loan',
                'transaction_type' => TransactionHeadModel::IN,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Bonus',
                'short_description' => 'Bonus or incentives',
                'transaction_type' => TransactionHeadModel::OUT,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Other Payable',
                'short_description' => 'Other Payable',
                'transaction_type' => TransactionHeadModel::OUT,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ],
            [
                'name' => 'Other Receivable',
                'short_description' => 'Other Receivable',
                'transaction_type' => TransactionHeadModel::IN,
                'is_active' => 1,
                'created_by' => 1,
                'created_at' => $now,
                'updated_at' => $now
            ]
        ];

        TransactionHeadModel::insert($data);
    }
}
