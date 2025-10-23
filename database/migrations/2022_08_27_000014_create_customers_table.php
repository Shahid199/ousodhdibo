<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomersTable extends Migration
{
    public function up()
    {


            Schema::create('customers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('first_name');
                $table->string('last_name');
                $table->string('shop_name');
                $table->string('shop_address');
                $table->string('previous_order_date')->nullable();
    //            $table->string('user_id');
    //            $table->string('zone_id')->nullable();
                $table->string('nid')->nullable();
                $table->string('license')->nullable();
    //            $table->string('added_by_id')->nullable();
                $table->string('status')->default('Active');
                $table->timestamps();
            });
    }


}
