<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseTempTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_temp', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('dates');
            $table->string('voucher_no')->nullable();
            $table->string('supplier_id');
            $table->string('executive_id')->nullable();
            $table->float('amount');
            $table->bigInteger('status');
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
        Schema::dropIfExists('purchase_temp');
    }
}
