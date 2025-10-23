<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_head');
            $table->string('reference_of',50)->nullable()->comment('name of the referce ie: toplist, salary, loan, purchase order, revert order');
            $table->unsignedBigInteger('referenced_to')->nullable()->index();
            $table->unsignedTinyInteger('transaction_type')->default(1)->comment('1:in,2:out')->index();
            $table->double('payable_amount')->default(0);
            $table->double('received_amount')->default(0)->nullable();
            $table->double('due_amount',8,2,true)->default(0)->nullable();
            $table->string('transaction_note',1000)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('transaction_head')->references('id')->on('transaction_heads');
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
}
