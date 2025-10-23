<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSiteSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name',50)->comment('name of the setting; we will use ID to identify with queries');
            $table->boolean('is_active')->default(0);
            $table->string('setting_value',191)->comment('value or required data for the settings');
            $table->timestamp('activation_time')->nullable();
            $table->timestamp('deactivation_time')->nullable();
            $table->boolean('recurring_event')->default(0);
            $table->integer('value1')->nullable();
            $table->integer('value2')->nullable();
            $table->integer('value3')->nullable();
            $table->integer('value4')->nullable();
            $table->bigInteger('last_modified_by')->nullable();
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
        Schema::dropIfExists('site_settings');
    }
}
