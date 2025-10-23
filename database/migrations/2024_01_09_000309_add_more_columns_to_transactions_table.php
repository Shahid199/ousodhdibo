<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMoreColumnsToTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_complete')->nullable()->default(0)->after('due_amount')->comment('mark transaction as complete');
            $table->bigInteger('transaction_parent')->nullable()->after('due_amount')->comment('add first reference id of transaction of same entity id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('is_complete');
            $table->dropColumn('transaction_parent');
        });
    }
}
