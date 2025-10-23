<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('commercial_name');
            $table->string('strength')->nullable();
            $table->integer('box_size')->nullable();
            $table->string('unit_type');
            $table->decimal('purchase_price')->nullable();
            $table->decimal('mrp')->nullable();
            $table->decimal('sale_price');
            $table->decimal('discount');
            $table->integer('product_limits')->default(5);
            $table->longText('description')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });
        DB::update("ALTER TABLE products AUTO_INCREMENT = 10001;");
    }
}
