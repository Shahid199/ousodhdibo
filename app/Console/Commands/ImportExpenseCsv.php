<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DateTime;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ImportExpenseCsv extends Command
{
    protected $signature = 'import:expense-csv';

    protected $description = 'Import expense data from CSV';

    public function handle()
    {
        $path = public_path('sas-Expense-Salary - Sheet1.csv');

        // $rows = array_map('str_getcsv', file($path));
        
        // // Remove header
        // array_shift($rows);
        $handle = fopen($path, 'r');

        fgetcsv($handle); // Skip header
        
        DB::beginTransaction();
        
        try {
            $index = 0;
        
            while (($row = fgetcsv($handle)) !== false) {
                    // dump([
                    //     'row' => $index + 2,
                    //     'columns' => count($row),
                    //     'data' => $row,
                    // ]);
            // }
        
                $date = \DateTime::createFromFormat('j/n/Y', trim($row[0]));
        
                if (!$date) {
                    continue;
                }
        
                $entryDate = Carbon::parse($date->format('Y-m-d'));
        
                $description = trim($row[1]);
        
                $reference = trim($row[3]);
        
                $amount = (float) str_replace(',', '', $row[4]);
        
                $account = DB::table('voucher_accounts')
                    ->where('name', trim($row[2]))
                    ->first();
        
                if (!$account) {
                    $this->warn("Account not found: {$row[2]}");
                    continue;
                }
        
                $voucherNo = $this->generateVoucherNumberCPV($entryDate);
        
                $voucherId = DB::table('vouchers')->insertGetId([
                    'voucher_no'     => $voucherNo,
                    'voucher_type'   => 'CPV',
                    'entry_date'     => $entryDate,
                    'financial_year' => $entryDate->format('Y'),
                    'period'         => $entryDate->format('n'),
                    'reference'      => $reference,
                    'description'    => $description,
                    'payment_type'   => 'cash',
                    'status'         => 'completed',
                    'total_debit'    => $amount,
                    'total_credit'   => $amount,
                    'created_by'     => 609,
                    'approved_by'    => 609,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
        
                // Debit
                DB::table('voucher_lines')->insert([
                    'voucher_id'         => $voucherId,
                    'voucher_account_id' => $account->id,
                    'row_no'             => 1,
                    'debit'              => $amount,
                    'credit'             => 0,
                    'entry_side'         => 'debit',
                    'account_source'     => 'Ledger',
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
        
                // Credit (Cash)
                DB::table('voucher_lines')->insert([
                    'voucher_id'         => $voucherId,
                    'voucher_account_id' => 76,
                    'row_no'             => 2,
                    'debit'              => 0,
                    'credit'             => $amount,
                    'entry_side'         => 'credit',
                    'account_source'     => 'Ledger',
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
        
                $this->info("Imported: {$voucherNo}");
            }
        
            DB::commit();
        
            $this->info('CSV imported successfully.');
        
        } catch (\Exception $e) {
        
            DB::rollBack();
        
             $this->error('Message: ' . $e->getMessage());
                $this->error('File: ' . $e->getFile());
                $this->error('Line: ' . $e->getLine());
                // $this->error('Trace:');
                // $this->line($e->getTraceAsString());
        }
    }
    private function generateVoucherNumberCPV($date)
    {
        $prefix = 'CPV-'.$date->format('Ym').'-';

        $lastVoucher = DB::table('vouchers')
            ->where('voucher_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->first();

        if (!$lastVoucher) {
            $serial = 1;
        } else {

            $serial = intval(substr($lastVoucher->voucher_no, -4)) + 1;
        }

        return $prefix.str_pad($serial, 4, '0', STR_PAD_LEFT);
    }
}