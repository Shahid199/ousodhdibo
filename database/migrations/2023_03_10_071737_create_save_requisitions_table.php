<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSaveRequisitionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('save_requisitions', function (Blueprint $table) {
            $table->id();
            $table->integer('requisitions_id');
            $table->string('company_name');
            $table->string('product_name');
            $table->integer('order_stock');
            $table->integer('stock_quantity');
            $table->integer('requisition');
            $table->float('purchase_price');
            $table->float('sale_price');
            $table->float('new_purchase_price');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('save_requisitions');
    }
}
