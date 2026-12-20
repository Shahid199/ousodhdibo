<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesVoucherEntry extends Command
{
    protected $signature = 'sales:generate-vouchers';

    protected $description = 'Generate purchase journal vouchers';

    public function handle()
    {
        DB::beginTransaction();

        try {

            $invoiceSummary = DB::table('invoices as i')
                ->join('invoice_products as ip', 'ip.invoice_id', '=', 'i.id')
                ->select(
                    'i.id',
                    'i.delivery_man_id',
                    'i.delivered_amount_after_round',
                    DB::raw('SUM(ip.delivered_quantity * ip.purchase_price) as invoice_cogs')
                )
                ->groupBy(
                    'i.id',
                    'i.delivery_man_id',
                    'i.delivered_amount_after_round'
                );
            
            $sales = DB::table('top_lists as tl')
                ->join('top_list_invoices as tli', 'tli.top_list_id', '=', 'tl.id')
                ->joinSub($invoiceSummary, 'inv', function ($join) {
                    $join->on('inv.id', '=', 'tli.invoice_id');
                })
                //  ->whereDate('tl.date', '=', now()->subDay()->format('Y-m-d'))
                ->whereBetween('tl.date', ['2026-09-01', '2026-09-30'])
                ->select(
                    'tl.id as top_list_id',
                    'inv.delivery_man_id as dm_id',
                    'tl.date as tl_date',
                    DB::raw('SUM(inv.delivered_amount_after_round) as sales_amount'),
                    DB::raw('SUM(inv.invoice_cogs) as cogs_amount')
                )
                ->groupBy(
                    'tl.id',
                    'inv.delivery_man_id',
                    'tl.date'
                )
                ->orderBy('tl.date')
                ->orderBy('inv.delivery_man_id')
                ->get();
                
                $dms = [
                    1 => 13,
                    2 => 14,
                    3 => 15,
                    4 => 16,
                    5 => 17,
                    6 => 18,
                    7 => 19,
                    8 => 20,
                    9 => 21,
                    10 => 79,
                    11 => 80,
                    12 => 81,
                ];
            // $sales_revenue = 37;  
            foreach ($sales as $sale) {
                if($sale->sales_amount > 0){
                    $date = Carbon::parse($sale->tl_date);
                    $voucherNo = $this->generateVoucherNumber($date);
                    
                    $voucherId = DB::table('vouchers')->insertGetId([
                        'voucher_no' => $voucherNo,
                        'voucher_type'   => 'JV',
                        'entry_date'     => $date,
                        'financial_year' => $date->format('Y'),
                        'period'         => $date->format('n'),
                        'reference'      => 'Sales-'.$sale->top_list_id,
                        'description'    => 'Sales-'.$sale->top_list_id.'-'.$sale->dm_id,
                        'payment_type'   => 'cash',
                        'status'         => 'completed',
                        'total_debit'    => $sale->sales_amount,
                        'total_credit'   => $sale->sales_amount,
                        'created_by'     => 609,
                        'approved_by'     => 609,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => $dms[$sale->dm_id],
                        'row_no'             => 1,
                        'debit'              => $sale->sales_amount,
                        'credit'             => 0.00,
                        'entry_side'         => 'debit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => 37,//sales revenue
                        'row_no'             => 2,
                        'debit'              => 0.00,
                        'credit'             => $sale->sales_amount,
                        'entry_side'         => 'credit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    
                    
                    $voucherNo = $this->generateVoucherNumber($date);
                    
                    $voucherId = DB::table('vouchers')->insertGetId([
                        'voucher_no' => $voucherNo,
                        'voucher_type'   => 'JV',
                        'entry_date'     => $date,
                        'financial_year' => $date->format('Y'),
                        'period'         => $date->format('n'),
                        'reference'      => 'Sales-'.$sale->top_list_id,
                        'description'    => 'Sales-'.$sale->top_list_id.'-'.$sale->dm_id,
                        'payment_type'   => 'cash',
                        'status'         => 'completed',
                        'total_debit'    => $sale->cogs_amount,
                        'total_credit'   => $sale->cogs_amount,
                        'created_by'     => 609,
                        'approved_by'     => 609,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => 22,//cogs
                        'row_no'             => 1,
                        'debit'              => $sale->cogs_amount,
                        'credit'             => 0.00,
                        'entry_side'         => 'debit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId,
                        'voucher_account_id' => 11,//inventory
                        'row_no'             => 2,
                        'debit'              => 0.00,
                        'credit'             => $sale->cogs_amount,
                        'entry_side'         => 'credit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    
                    $voucherNo1 = $this->generateVoucherNumberCPV($date);
                    
                    $voucherId1 = DB::table('vouchers')->insertGetId([
                        'voucher_no' => $voucherNo1,
                        'voucher_type'   => 'CRV',
                        'entry_date'     => $date,
                        'financial_year' => $date->format('Y'),
                        'period'         => $date->format('n'),
                        'reference'      => 'Sales-'.$sale->top_list_id,
                        'description'    => 'Sales-'.$sale->top_list_id.'-'.$sale->dm_id,
                        'payment_type'   => 'cash',
                        'status'         => 'completed',
                        'total_debit'    => $sale->sales_amount,
                        'total_credit'   => $sale->sales_amount,
                        'created_by'     => 609,
                        'approved_by'     => 609,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId1,
                        'voucher_account_id' => 76,
                        'row_no'             => 1,
                        'debit'              => $sale->sales_amount,
                        'credit'             => 0.00,
                        'entry_side'         => 'debit',
                        'account_source'     => 'Ledger',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                    DB::table('voucher_lines')->insert([
    
                        'voucher_id'         => $voucherId1,
                        'voucher_account_id' => $dms[$sale->dm_id],
                        'row_no'             => 2,
                        'debit'              => 0.00,
                        'credit'             => $sale->sales_amount,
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
        $prefix = 'CRV-'.$date->format('Ym').'-';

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