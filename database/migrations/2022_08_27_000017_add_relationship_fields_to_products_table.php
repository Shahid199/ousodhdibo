<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRelationshipFieldsToProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('manufacturing_company_id')->nullable();
//            $table->foreign('manufacturing_company_id', 'manufacturing_company_fk_7218401')->references('id')->on('manufacturing_companies');
            $table->unsignedBigInteger('product_forms_id')->nullable();
//            $table->foreign('product_forms_id', 'product_forms_fk_7218402')->references('id')->on('product_forms');
            $table->unsignedBigInteger('product_generics_id')->nullable();
//            $table->foreign('product_generics_id', 'product_generics_fk_7218403')->references('id')->on('product_generics');
        });
    }
}
