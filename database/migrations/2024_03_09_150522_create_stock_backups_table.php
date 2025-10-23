<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateStockBackupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stock_backups', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('product_id');
            $table->integer('current_stock')->default(0);
            $table->integer('order_amount')->default(0);
            $table->integer('pre_order_amount')->default(0)->nullable();
            $table->string('time_range')->nullable()->comment('the time span considered');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('stock_backups');
    }
}
