<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAddressesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title', 255)->nullable();
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('street', 100)->default('');
            $table->string('number', 5)->default('');
            $table->string('zip_code', 10);
            $table->string('city', 50)->default('');
            $table->string('province', 50)->default('');
            $table->integer('country_id');
            $table->string('phone', 30)->default('');
            $table->string('mobile', 30)->default('');
            $table->string('email', 50)->default('');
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
        Schema::dropIfExists('addresses');
    }
}
