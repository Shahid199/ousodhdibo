<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GenerateStockForecast extends Command
{
    protected $signature = 'forecast:hybrid';
    protected $description = 'Hybrid forecast using EMA + Correlation';

    public function handle()
    {
        ini_set('memory_limit', '512M');
        $today = Carbon::today();
        $historyDays = 30;
        $lagDays = 7;
        $alpha = 0.5;

        // ==============================
        // STEP 1: LOAD DATA
        // ==============================
        // $data = DB::table('stock_daily')
        //     ->select('product_id', 'date', 'sales_quantity', 'opening_stock')
        //     ->where('date', '>=', $today->copy()->subDays($historyDays))
        //     ->orderBy('product_id')
        //     ->orderBy('date')
        //     ->get()
        //     ->groupBy('product_id');
        
        $data = DB::table('stock_daily')
                ->join('real_stocks', 'real_stocks.product_id', '=', 'stock_daily.product_id')
                ->select(
                    'stock_daily.product_id',
                    'stock_daily.date',
                    'stock_daily.sales_quantity',
                    'stock_daily.opening_stock',
                    'real_stocks.unite_price'
                )
                ->where('stock_daily.date', '>=', $today->copy()->subDays($historyDays))
                ->orderBy('stock_daily.product_id')
                ->orderBy('stock_daily.date')
                ->get()
                ->groupBy('product_id');
        //          $this->info(json_encode($data, JSON_PRETTY_PRINT));
        
    //     $data = DB::table('stock_daily')
    // ->join('real_stocks', 'real_stocks.product_id', '=', 'stock_daily.product_id')
    // ->select(
    //     'stock_daily.product_id',
    //     'real_stocks.product_id as real_product_id',
    //     'real_stocks.unite_price'
    // )
    // ->where('stock_daily.date', '>=', $today->copy()->subDays($historyDays))
    // ->get();

// dd($data->take(10)->toArray());

        // ==============================
        // STEP 2: GLOBAL CORRELATION WEIGHTS
        // ==============================
        $lagCorrelations = array_fill(1, $lagDays, 0);
        $productCount = 0;

        foreach ($data as $rows) {

            $series = [];

            foreach ($rows as $row) {
                $series[] = ($row->opening_stock <= 0) ? 0 : $row->sales_quantity;
            }

            if (count($series) < ($lagDays + 1)) continue;

            $productCount++;

            for ($lag = 1; $lag <= $lagDays; $lag++) {

                $x = [];
                $y = [];

                for ($i = $lag; $i < count($series); $i++) {
                    $x[] = $series[$i - $lag];
                    $y[] = $series[$i];
                }

                $corr = $this->correlation($x, $y);

                if ($corr > 0.1) { // noise filter
                    $lagCorrelations[$lag] += $corr;
                }
            }
        }

        // Normalize weights
        $total = array_sum($lagCorrelations);
        $weights = [];

        foreach ($lagCorrelations as $lag => $value) {
            $weights[$lag] = $total > 0 ? $value / $total : (1 / $lagDays);
        }

        // ==============================
        // STEP 3: FORECAST PER PRODUCT
        // ==============================
        $insertData = [];

        foreach ($data as $productId => $rows) {
            $unit_price = $rows->first()->unite_price;
            
            $rowsAsc = collect($rows)->sortBy('date')->values();
            $rowsDesc = collect($rows)->sortByDesc('date')->values();


        // $this->info('KEY = ' . $productId);
        //     $this->info('PRODUCT = ' . $rows->first()->product_id);
        //     $this->info('PRICE = ' . $rows->first()->unite_price);
            
        //     break;
            // ======================
            // EMA CALCULATION
            // ======================
            $ema = null;
            $salesSeries = [];

            foreach ($rowsAsc as $row) {
                $qty = ($row->opening_stock <= 0) ? 0 : $row->sales_quantity;
                $salesSeries[] = $qty;
            
                if ($ema === null) {
                    $ema = $qty;
                } else {
                    $ema = ($alpha * $qty) + ((1 - $alpha) * $ema);
                }
            }
            
            $saleDays = count(array_filter($salesSeries));
            $totalDays = count($salesSeries);
            $saleFrequency = $totalDays > 0 ? $saleDays / $totalDays : 0;

            if ($ema === null) continue;

            // ======================
            // CORRELATION FORECAST
            // ======================
            $corrForecast = 0;

            for ($lag = 1; $lag <= $lagDays; $lag++) {

                $row = $rowsDesc[$lag - 1] ?? null;
                if (!$row) continue;

                $qty = ($row->opening_stock <= 0) ? 0 : $row->sales_quantity;

                $corrForecast += $qty * $weights[$lag];
            }

            // ======================
            // HYBRID FINAL
            // ======================
            if (array_sum($salesSeries) == 0) {
                $predictedDaily = 0;
            }
            else{
                $predictedDaily = ($ema * 0.6) + ($corrForecast * 0.4);
                $predictedDaily = round($predictedDaily, 2);
            }

            $predicted3Days = ceil($predictedDaily * 3);

            // Latest stock
            $latestStock = $rowsDesc[0]->opening_stock ?? 0;

            // ======================
            // SAFETY STOCK
            // ======================
            // $safetyStock = ceil($predictedDaily * 1.5);
            // $safetyStock = $this->calculateSafetyStock($salesSeries, 3, 1.65);
            if ($saleDays == 0) {
                $safetyStock = 0;
            } elseif ($saleFrequency > 0.7) {
                // fast moving
                $safetyStock = $this->calculateSafetyStock($salesSeries, 3, 1.65);
            } elseif ($saleFrequency > 0.2) {
                // medium
                $safetyStock = max(
                    $this->calculateSafetyStock($salesSeries, 3, 1.65),
                    $this->percentileSafetyStock($salesSeries, 0.90)
                );
            } else {
                // intermittent / lumpy
                $safetyStock = $this->percentileSafetyStock($salesSeries, 0.95);
            }

            $finalRequired = $predicted3Days + $safetyStock;

            $shortage = max(0, $finalRequired - $latestStock);
            $risk = null;
            // if ($latestStock <= 0) {
            //     $risk = 'HIGH';
            // } elseif ($latestStock < $predicted3Days) {
            //     $risk = 'HIGH';
            // } elseif ($latestStock < $finalRequired) {
            //     $risk = 'MEDIUM';
            // } else {
            //     $risk = 'LOW';
            // }
            
            if ($predictedDaily > 0.00 && $shortage > 0 && $latestStock <= 0) {
                $risk = 'HIGH';
            } elseif ($predictedDaily > 0.00 && $shortage > 0) {
                $risk = 'MEDIUM';
            } else {
                $risk = 'LOW';
            }
            $insertData[] = [
                'product_id' => $productId,
                'unit_price' => $unit_price,
                'forecast_date' => $today->toDateString(),
                'predicted_daily' => round($predictedDaily, 2),
                'predicted_3_days' => $predicted3Days,
                'safety_stock'  => $safetyStock,
                'opening_stock' => $latestStock,
                'shortage' => $shortage,
                'risk_level' => $risk,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        // ==============================
        // STEP 4: UPSERT
        // ==============================
        DB::table('stock_forecasts')->upsert(
            $insertData,
            ['product_id', 'forecast_date'],
            ['unit_price','predicted_daily', 'predicted_3_days', 'safety_stock' , 'opening_stock' , 'shortage','risk_level', 'updated_at']
        );

        $this->info('Hybrid forecast (EMA + Correlation) generated.');
    }

    // ==============================
    // CORRELATION FUNCTION
    // ==============================
    private function correlation($x, $y)
    {
        $n = count($x);
        if ($n == 0) return 0;

        $meanX = array_sum($x) / $n;
        $meanY = array_sum($y) / $n;

        $num = 0;
        $denX = 0;
        $denY = 0;

        for ($i = 0; $i < $n; $i++) {
            $dx = $x[$i] - $meanX;
            $dy = $y[$i] - $meanY;

            $num += $dx * $dy;
            $denX += $dx * $dx;
            $denY += $dy * $dy;
        }

        if ($denX == 0 || $denY == 0) return 0;

        return $num / sqrt($denX * $denY);
    }
    
    private function calculateSafetyStock($sales, $leadTime = 3, $z = 1.65)
    {
        if (count($sales) < 2) return 1;
    
        $mean = array_sum($sales) / count($sales);
    
        $variance = 0;
        foreach ($sales as $s) {
            $variance += pow($s - $mean, 2);
        }
    
        $stdDev = sqrt($variance / count($sales));
    
        return ceil($stdDev * $z * sqrt($leadTime));
    }
    
    private function percentileSafetyStock($sales, $percentile = 0.95)
    {
        if (empty($sales)) return 1;
    
        sort($sales);
    
        $index = max(0, min(count($sales) - 1, ceil($percentile * count($sales)) - 1));
    
        return $sales[$index] ?? 1;
    }
}