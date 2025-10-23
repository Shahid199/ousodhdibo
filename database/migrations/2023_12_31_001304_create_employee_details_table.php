<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('employee_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->unique('employee_id_unique')->comment('user or deliveryman id');
            $table->unsignedBigInteger('reports_to')->index('reports_to_index')->nullable();
            $table->string('employee_id_no', '50')->nullable()->unique();
            $table->string('name');
            $table->bigInteger('role_id')->default(2)->index()->nullable();
            $table->string('designation',100)->nullable();
            $table->string('department',100)->nullable();
            $table->double('current_salary')->nullable()->default(0);
            $table->double('current_loan')->nullable()->default(0);
            $table->timestamp('joining_date')->nullable();
            $table->timestamp('leaving_date')->nullable();
            $table->string('work_address', 500)->nullable();
            $table->string('work_email')->nullable();
            $table->bigInteger('work_phone')->nullable();
            $table->string('home_address')->nullable();
            $table->bigInteger('home_phone')->nullable();
            $table->string('citizenship')->default('bangladeshi')->nullable();
            $table->string('nid_no',40)->nullable();
            $table->string('passport_no',40)->nullable();
            $table->string('gender',10)->nullable();
            $table->date('dob')->nullable()->default('1970-01-01 00:00:00');
            $table->string('marital_status',20)->nullable();
            $table->string('education',500)->nullable()->comment('Latest education certication');
            $table->string('emgergency_contact_name',100)->nullable();
            $table->string('emgergency_contact_relationship',50)->comment('relation with the employee and emergency contact person')->nullable();
            $table->bigInteger('emgergency_contact_phone')->nullable();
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
        Schema::dropIfExists('employee_details');
    }
}
