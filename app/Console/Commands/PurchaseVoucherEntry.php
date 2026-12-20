<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PurchaseVoucherEntry extends Command
{
    protected $signature = 'purchase:generate-vouchers';

    protected $description = 'Generate purchase journal vouchers';

    public function handle()
    {
        DB::beginTransaction();

        try {

            // $purchases = DB::table('purchases')
            //             ->where('supplier_id', 14)
            //             ->where('dates', '=', '2026-07-30')
            //             // ->whereIn('id', [1662,1663,1665,1666,1669,1671,1672,1673,1674])
            //             ->get();
            
          $purchases = DB::table('purchases')
                    ->join(
                        'suppliers',
                        'suppliers.id',
                        '=',
                        'purchases.supplier_id'
                    )
                    ->leftJoin(
                        'voucher_accounts',
                        'voucher_accounts.name',
                        '=',
                        'suppliers.name'
                    )
                    ->leftJoin(
                        'manufacturing_companies',
                        function ($join) {
                            $join->on(
                                'manufacturing_companies.id',
                                '=',
                                DB::raw('CAST(purchases.reference AS UNSIGNED)')
                            )
                            ->whereRaw(
                                "purchases.reference REGEXP '^[0-9]+$'"
                            );
                        }
                    )
                    // ->where('purchases.dates', '=', now()->subDay()->format('Y-m-d'))
                    ->whereBetween('purchases.dates', ['2026-09-01', '2026-09-30'])
                    ->select(
                        'purchases.*',
                        'suppliers.name as supplier_name',
                        'voucher_accounts.id as voucher_account_id',
                
                        DB::raw("
                            CASE
                                WHEN purchases.reference IS NULL THEN suppliers.name
                                WHEN purchases.reference REGEXP '^[0-9]+$' THEN manufacturing_companies.name
                                ELSE purchases.reference
                            END AS refer
                        ")
                    )
                    ->get();
                        
            foreach ($purchases as $purchase) {
                if($purchase->paid > 0){
                    $date = Carbon::parse($purchase->dates);
                    $voucherNo = $this->generateVoucherNumber($date);
                    
                    $voucherId = DB::table('vouchers')->insertGetId([
                        'voucher_no'     => $voucherNo,
                        'voucher_type'   => 'JV',
                        'entry_date'     => $date,
                        'financial_year' => $date->format('Y'),
                        'period'         => $date->format('n'),
                        'reference'      => 'Purchase-'.$purchase->id,
                        'description'    => $purchase->refer.'-'.$purchase->id,
                        'payment_type'   => 'cash',
                        'status'         => 'completed',
                        'total_debit'    => $purchase->paid,
                        'total_credit'   => $purchase->paid,
                        'created_by'     => 609,
                        'approved_by'     => 609,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => 11, //Inventory
                        'row_no'             => 1,
                        'debit'              => $purchase->paid,
                        'credit'             => 0.00,
                        'entry_side'         => 'debit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => $purchase->voucher_account_id, 
                        'row_no'             => 2,
                        'debit'              => 0.00,
                        'credit'             => $purchase->paid,
                        'account_source'     => 'Ledger',
                        'entry_side'         => 'credit',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                
                    $voucherNo1 = $this->generateVoucherNumberCPV($date);
                    
                    $voucherId1 = DB::table('vouchers')->insertGetId([
                        'voucher_no' => $voucherNo1,
                        'voucher_type'   => 'CPV',
                        'entry_date'     => $date,
                        'financial_year' => $date->format('Y'),
                        'period'         => $date->format('n'),
                        'reference'      => 'Purchase-'.$purchase->id,
                        'description'    => $purchase->refer.'-'.$purchase->id,
                        'payment_type'   => 'cash',
                        'status'         => 'completed',
                        'total_debit'    => $purchase->paid,
                        'total_credit'   => $purchase->paid,
                        'created_by'     => 609,
                        'approved_by'     => 609,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId1,
                        'voucher_account_id' => $purchase->voucher_account_id,   
                        'row_no'             => 1,
                        'debit'              => $purchase->paid,
                        'credit'             => 0.00,
                        'entry_side'         => 'debit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId1,
                        'voucher_account_id' => 76, //cash
                        'row_no'         => 2,
                        'debit'              => 0.00,
                        'credit'             => $purchase->paid,
                        'entry_side'         => 'credit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                }
            }
            
            DB::commit();
            $this->info('Purchase vouchers generated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error($e->getMessage());
        }
    }
    private function generateVoucherNumber($date)
    {
        $prefix = 'JV-'.$date->format('Ym').'-';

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