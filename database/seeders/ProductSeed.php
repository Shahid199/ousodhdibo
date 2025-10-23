<?php

namespace Database\Seeders;

use App\Models\ManufacturingCompany;
use App\Models\Product;
use App\Models\ProductForm;
use App\Models\ProductGeneric;
use Illuminate\Database\Seeder;

class ProductSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $ManufacturingCompany = [
            [
                'id'    => 1,
                'name' => 'ManufacturingCompany',
            ]
        ];

        ManufacturingCompany::insert($ManufacturingCompany);


        $productforms = [
            [
                'id'    => 1,
                'name' => 'product-forms',
            ]
        ];

        ProductForm::insert($productforms);

        $generics = [
            [
                'id'    => 1,
                'name' => 'generics',
            ]
        ];

        ProductGeneric::insert($generics);
    }
}
