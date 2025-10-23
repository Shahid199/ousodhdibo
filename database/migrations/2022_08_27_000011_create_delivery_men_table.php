<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryMenTable extends Migration
{
    public function up()
    {
        Schema::create('delivery_men', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('age')->nullable();
            $table->string('phone');
            $table->string('address');
            $table->string('sex');
            $table->string('nid');
            $table->string('status')->default('Active');
            $table->timestamps();
        });
    }
}
