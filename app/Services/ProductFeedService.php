<?php

namespace App\Services;
use App\Models\Product;
use Carbon\Carbon;

use Illuminate\Support\Facades\DB;

class ProductFeedService
{
    public static function getProducts(
        $type = '',
        $page = 1,
        $auth = 0
    ) {

        $now = Carbon::now();

        $query = Product::query()
            ->selectRaw("
                products.*,manufacturing_companies.name as company_name,product_generics.name as generic_name,
                product_forms.name as form_name,
                CONCAT(
                    product_forms.name, ' ',
                    products.commercial_name, ' (',
                    products.box_size, ' Pcs)'
                ) as product_name
            ")
            ->leftJoin(
                'product_generics',
                'product_generics.id',
                '=',
                'products.product_generics_id'
            )
            ->leftJoin(
                'product_forms',
                'product_forms.id',
                '=',
                'products.product_forms_id'
            )
            ->leftJoin(
                'manufacturing_companies',
                'manufacturing_companies.id',
                '=',
                'products.manufacturing_company_id'
            )
            ->where('products.status','=','Active');

        /*
        ==========================================================
        RECENT PURCHASED PRODUCTS
        ==========================================================
        */
        if ($type == 'recent_purchased' && $auth > 0) {
            $query->leftJoin('invoice_products as ip', 'ip.product_id', '=', 'products.id')
                ->leftJoin('invoices as i', 'i.id', '=', 'ip.invoice_id')
                ->where('i.status', 'Completed')
                ->where('i.status', 'On The Way')
                ->where('i.shop_id','=',$auth)
                ->groupBy('products.id')
                ->orderByRaw('MAX(i.created_at) DESC');
        }

        /*
        ==========================================================
        TOP PRODUCTS
        ==========================================================
        */
        elseif ($type == 'top_products') {
            $query->leftJoin('invoice_products as ip', 'ip.product_id', '=', 'products.id')
                ->leftJoin('invoices as i', 'i.id', '=', 'ip.invoice_id')
                ->where('i.status', 'Completed')
                ->where('i.status', 'On The Way')
                ->selectRaw("
                    products.*,manufacturing_companies.name as company_name,product_generics.name as generic_name,
                    SUM(ip.total_quantity) as total_sales,
                    CONCAT(
                        product_forms.name, ' ',
                        products.commercial_name, ' (',
                        products.box_size, ' Pcs)'
                    ) as product_name
                ")
                ->groupBy('products.id')
                ->orderByDesc('total_sales');
        }
        /*
        ==========================================================
        SPECIAL OFFER
        ==========================================================
        */
        elseif ($type == 'flash_sale') {
        
            $query->leftJoin(
                    'real_stocks as rs',
                    'rs.product_id',
                    '=',
                    'products.id'
                )
                ->where('rs.quantity', '>=', 20)
                ->groupBy('products.id')
                ->orderByDesc('rs.quantity');
        }

        /*
        ==========================================================
        NEW ARRIVAL
        ==========================================================
        */
        elseif ($type == 'new_arrival') {

            $query->whereDate(
                'products.created_at',
                '>=',
                $now->copy()->subDays(30)
            )
            ->orderByDesc('products.created_at');
        }

        /*
        ==========================================================
        BIG OFFER
        ==========================================================
        */
        elseif ($type == 'big_offer') {
            $query->where('products.discount', '>=', 30)
                ->orderByDesc('products.discount');
        }

        /*
        ==========================================================
        TOP OFFERS
        ==========================================================
        */
        elseif ($type == 'top_offers') {
            $query->join('invoice_products as ip', 'ip.product_id', '=', 'products.id')
                ->join('invoices as i', 'i.id', '=', 'ip.invoice_id')
                ->whereIn('i.status', ['Completed', 'On The Way'])
                ->whereNotNull('products.discount')
                ->addSelect(DB::raw("SUM(ip.total_quantity) as total_sales"))
                ->groupBy('products.id')
                ->orderByDesc('discount')
                ->orderByDesc('total_sales');
        }

        /*
        ==========================================================
        FEATURED PRODUCTS
        ==========================================================
        */
        elseif ($type == 'featured') {
            $query->leftJoin(
                'invoice_products as ip',
                'ip.product_id',
                '=',
                'products.id'
            )
            ->leftJoin(
                'real_stocks as pp',
                'pp.product_id',
                '=',
                'products.id'
            )
            ->addSelect(DB::raw("
                COUNT(DISTINCT ip.invoice_id) as total_orders,
                SUM(COALESCE(ip.delivered_quantity, 0)) as total_sold,
                AVG(COALESCE(pp.unite_price, 0)) as avg_purchase_price,
                (
                    products.sale_price - pp.unite_price
                ) as profit_per_unit,
                (
                    (
                        products.sale_price - pp.unite_price
                    )
                    *
                    SUM(COALESCE(ip.delivered_quantity, 0))
                ) as total_profit
            "))
            ->groupBy(
                'products.id',
                'manufacturing_companies.name',
                'product_generics.name',
                'product_forms.name',
                'products.commercial_name',
                'products.box_size',
                'products.sale_price'
            )
            ->orderByDesc('total_profit')
            ->orderByDesc('total_sold')
            ->orderByDesc('total_orders');
        }

        /*
        ==========================================================
        FLASH SALE
        ==========================================================
        */
        elseif ($type == 'special_offer') {

            $query->leftJoin('product_offer as po', function ($join) {
                $join->on('po.product_id', '=', 'products.id')
                    ->where('po.disable_status', '=', 1);
            })
            ->addSelect(DB::raw("
                po.offer_price,
                (
                    products.sale_price -
                    po.offer_price
                ) as discount_amount,
                (
                    (
                        products.sale_price -
                        po.offer_price
                    ) / products.sale_price
                ) * 100 as discount_percent
            "))
            ->whereNotNull('po.id')
            ->orderByDesc('discount_amount')
            ->orderByDesc('discount_percent');
        }

        /*
        ==========================================================
        POPULAR PRODUCTS
        ==========================================================
        */
        elseif ($type == 'popular_products') {

            $query->leftJoin('invoice_products as ip', 'ip.product_id', '=', 'products.id')
                    ->addSelect(
                        DB::raw("
                            COUNT(DISTINCT ip.invoice_id) as total_orders,
                            SUM(COALESCE(ip.delivered_quantity, 0)) as total_sold,
                            (
                                SUM(COALESCE(ip.quantity, 0)) * 10 +
                                COUNT(DISTINCT ip.invoice_id) * 5
                            ) as popularity_score
                        ")
                    )
                    ->groupBy(
                        'products.id',
                        'manufacturing_companies.name',
                        'product_generics.name',
                        'product_forms.name',
                        'products.commercial_name',
                        'products.box_size'
                    )
                    ->orderByDesc('popularity_score');
        }
        elseif ($type == 'Surgical') {
            $query->where('product_forms.name','=', $type);
        }

        /*
        ==========================================================
        DEFAULT
        ==========================================================
        */
        else {
            $query->orderByDesc('products.id');
        }
        $query->take(300);
        return $query->paginate(
            25,
            ['*'],
            'page',
            $page
        );
    }
}