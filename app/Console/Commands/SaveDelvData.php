<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SaveDelvData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * php artisan invoices:generate
     */
    protected $signature = 'delvdata:save {date?}';

    /**
     * The console command description.
     */
    protected $description = 'save delivery summary data.';

    /**
     * Hard-coded holiday calendar (for example purposes).
     */

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // $lastCompletedDate = DB::table('invoices')
        //                     ->selectRaw('DATE(date) as completed_date')
        //                     ->where('status', 'Completed')
        //                     ->groupBy(DB::raw('DATE(date)'))
        //                     ->orderByDesc('completed_date')
        //                     ->limit(5)
        //                     ->pluck('completed_date');
        // $lastCompleteFive = $lastCompletedDate[4];
        // $this->info($lastCompleteFive);
        // return 0;
        $query=DB::table('top_lists AS t')
                ->select(
                    't.id AS toplist_id',
                    't.date AS toplist_date',
                    DB::raw('COUNT(i.id) AS total_invoices'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Return" THEN inv.id END) AS full_return_invoices_no'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Short" THEN inv.id END) AS full_short_invoices_no'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Return" THEN inv.order_amount ELSE 0 END), 2) AS full_return_invoices_amount'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Short" THEN inv.order_amount ELSE 0 END), 2) AS full_short_invoices_amount'),
                    'd.id AS delivery_man_id',
                    'd.name AS delivery_man_name',
                    'd.code AS delivery_man_code',
                    'd.phone AS delivery_man_phone',
                    DB::raw('ROUND(SUM(i.order_amount)) AS total_order'),
                    DB::raw('ROUND(SUM(i.short_amount), 2) AS total_short'),
                    DB::raw('ROUND(SUM(i.return_amount), 2) AS total_return'),
                    DB::raw('SUM(ROUND(((i.order_amount-i.short_amount)/100)*i.discount)) AS total_discount'),
                    DB::raw('round(sum(i.total_amount)-ROUND(SUM(i.return_amount), 2)) AS delivered_amount')
                )
                ->join('top_list_invoices AS ti', 't.id', '=', 'ti.top_list_id')
                ->join('invoices AS i', 'i.id', '=', 'ti.invoice_id')
                ->join('delivery_men AS d', 'd.id', '=', 't.delivery_man_id')
                ->leftJoin('invoices AS inv', 'inv.id', '=', 'ti.invoice_id')
                ->groupBy('t.id')
                ->orderByDesc('t.id')
                ->where('t.date', '=', $this->argument('date'));
        $data = collect();
        $totals = collect([
            'full_short_amount' => 0.00,
            'full_return_amount' => 0.00,
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00,
            'purchase_amount' => 0.00,
            'total_invoices' => 0,
            'total_full_short' => 0,
            'total_full_return' => 0,
            'total_profit' => 0.00,
            'subtotal' =>0.00
        ]);
        $data = $query->get();
        foreach($data as $row){
            $toplist_id=(int)$row->toplist_id;
            $row->total_purchase= DB::table('top_lists AS tp')
                                ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
                                ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
                                ->join('orders AS o', 'o.id', '=', 'io.order_id')
                                ->join('order_products AS op', 'op.order_id', '=', 'o.id')
                                ->where('tp.id', '=', $toplist_id)
                                ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase')
                                ->get()->toArray()[0]->total_purchase;
            $discount1=DB::table('invoices AS i')
                            ->select(
                                'i.id',
                                'i.total_amount',
                                'i.return_amount',
                                'i.order_amount',
                                'i.short_amount',
                                'i.status as in_status',
                                DB::raw('round(i.order_amount - i.short_amount,2) AS after_short'),
                                DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount')
                            )
                            ->join('top_list_invoices AS ti', 'ti.invoice_id', '=', 'i.id')
                            ->where('ti.top_list_id', '=', $toplist_id)
                            ->get();
                $row->total_short = 0.00;
                $row->total_return = 0.00;
                $row->total_discount = 0.00;
                $row->after_short = 0.00;
                $row->subtotal = 0.00;
                $row->delivered_amount = 0.00;
            foreach($discount1 as $row1){
                $dis = 0.00;
                $d1 = 0.00;
                $sub = 0.00;
                $row->total_short += $row1->short_amount;
                $row->total_return += $row1->return_amount;
                $row->total_discount += $row1->discount;
                $dis=round($row1->discount);
                $row->after_short += round($row1->after_short);
                // $d1 = round($row1->after_short);
                $d1 = round($row1->order_amount - $row1->short_amount);
                // $d1 = round($d1-$dis);
                $afterDis = $d1 - $dis;
                $row->subtotal += round($d1-$dis);
                $sub=round($d1-$dis);
                if($row1->in_status != "Full Return"){
                    $row->delivered_amount += round(round($d1-$dis) - $row1->return_amount);
                }
            }
            $totals['full_short_amount']+=$row->full_short_invoices_amount;
            $totals['full_return_amount']+=$row->full_return_invoices_amount;
            $totals['order_amount']+=$row->total_order;
            $totals['short_amount']+=$row->total_short;
            $totals['return_amount']+=$row->total_return;
            $totals['discount_amount']+=$row->total_discount;
            $totals['delivered_amount']+=$row->delivered_amount;
            $totals['purchase_amount']+=$row->total_purchase;
            $totals['total_invoices']+=$row->total_invoices;
            $totals['total_full_short']+=$row->full_short_invoices_no;
            $totals['total_full_return']+=$row->full_return_invoices_no;
            $totals['subtotal']+=$row->subtotal;
        }
        $totals['total_profit']=$totals['delivered_amount']-$totals['purchase_amount'];
        $delivery_men_summary = [];
        foreach ($data as $row) {
            $delivery_man_id = $row->delivery_man_id;
            if (!isset($delivery_men_summary[$delivery_man_id])) {
                $delivery_men_summary[$delivery_man_id] = [
                    'delivery_man_id' => $row->delivery_man_id,
                    'delivery_man_name' => $row->delivery_man_name,
                    'delivery_man_code' => $row->delivery_man_code,
                    'delivery_man_phone' => $row->delivery_man_phone,
                    'date' => $row->toplist_date,
                    'total_invoices' => 0,
                    'full_short_invoices_no' => 0,
                    'full_return_invoices_no' => 0,
                    'full_short_invoices_amount' => 0.00,
                    'full_return_invoices_amount' => 0.00,
                    'total_order' => 0.00,
                    'total_short' => 0.00,
                    'total_return' => 0.00,
                    'total_discount' => 0.00,
                    'delivered_amount' => 0.00,
                    'total_purchase' => 0.00,
                    'subtotal' => 0.00,
                    'profit' => 0.00,
                ];
            }
            $delivery_men_summary[$delivery_man_id]['total_invoices'] += $row->total_invoices;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_no'] += $row->full_short_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_no'] += $row->full_return_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_amount'] += $row->full_short_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_amount'] += $row->full_return_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['total_order'] += $row->total_order;
            $delivery_men_summary[$delivery_man_id]['total_short'] += $row->total_short;
            $delivery_men_summary[$delivery_man_id]['total_return'] += $row->total_return;
            $delivery_men_summary[$delivery_man_id]['total_discount'] += $row->total_discount;
            $delivery_men_summary[$delivery_man_id]['delivered_amount'] += $row->delivered_amount;
            $delivery_men_summary[$delivery_man_id]['total_purchase'] += $row->total_purchase;
            $delivery_men_summary[$delivery_man_id]['subtotal'] += $row->subtotal;
            $delivery_men_summary[$delivery_man_id]['profit'] = $delivery_men_summary[$delivery_man_id]['delivered_amount'] - $delivery_men_summary[$delivery_man_id]['total_purchase'];
        }
        $delivery_men_summary = array_values($delivery_men_summary);
        
        $now = Carbon::now();

        $dataToInsert = [];
        
        foreach ($delivery_men_summary as $summary) {
            $dataToInsert[] = [
                'delivery_man_id'             => $summary['delivery_man_id'],
                'date'                        => $summary['date'],
                'delivery_man_name'           => $summary['delivery_man_name'],
                'delivery_man_code'           => $summary['delivery_man_code'],
                'delivery_man_phone'          => $summary['delivery_man_phone'],
                'total_invoices'              => $summary['total_invoices'],
                'full_short_invoices_no'      => $summary['full_short_invoices_no'],
                'full_return_invoices_no'     => $summary['full_return_invoices_no'],
                'full_short_invoices_amount'  => $summary['full_short_invoices_amount'],
                'full_return_invoices_amount' => $summary['full_return_invoices_amount'],
                'total_order'                 => $summary['total_order'],
                'total_short'                 => $summary['total_short'],
                'total_return'                => $summary['total_return'],
                'total_discount'              => $summary['total_discount'],
                'delivered_amount'            => $summary['delivered_amount'],
                'total_purchase'              => $summary['total_purchase'],
                'subtotal'                    => $summary['subtotal'],
                'profit'                      => $summary['profit'],
                'created_at'                  => $now,
                'updated_at'                  => $now,
            ];
        }
        
        DB::table('delivery_man_summaries')->upsert(
            $dataToInsert,
            ['delivery_man_id', 'date'], // Unique constraint/composite key
            [ // Columns to update if duplicate found
                'delivery_man_name',
                'delivery_man_code',
                'delivery_man_phone',
                'total_invoices',
                'full_short_invoices_no',
                'full_return_invoices_no',
                'full_short_invoices_amount',
                'full_return_invoices_amount',
                'total_order',
                'total_short',
                'total_return',
                'total_discount',
                'delivered_amount',
                'total_purchase',
                'subtotal',
                'profit',
                'updated_at'
            ]
        );


        return 0;
    }

}