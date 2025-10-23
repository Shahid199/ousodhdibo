<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('shop_order_number');
            $table->decimal('profit')->nullable();
            $table->decimal('amount')->nullable();
            $table->date('order_date')->nullable();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('status')->default('Pending');
            $table->timestamps();
        });
        DB::update("ALTER TABLE orders AUTO_INCREMENT = 50001;");
    }
}
