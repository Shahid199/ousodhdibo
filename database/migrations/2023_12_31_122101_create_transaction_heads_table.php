<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTransactionHeadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transaction_heads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Name of the transaction template');
            $table->string('short_description')->comment('short details')->nullable();
            $table->unsignedTinyInteger('transaction_type')->nullable()->default(1)->comment('1:in,2:out')->index();
            $table->boolean('is_active')->default(0);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('last_modified_by')->nullable();
            $table->timestamps();


            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('last_modified_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transaction_heads');
    }
}
