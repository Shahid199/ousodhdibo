<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderProductsTable extends Migration
{
    public function up()
    {
        Schema::create('order_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('order_id');
            $table->integer('product_id');
            $table->integer('quantity');
            $table->integer('short')->nullable();
            $table->integer('return')->nullable();
            $table->decimal('price');
            $table->decimal('mrp');
            $table->decimal('discount');
            $table->decimal('sale_price');
            $table->timestamps();
        });
    }
}
