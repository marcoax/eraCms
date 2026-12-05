<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCartsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('token')->nullable()->unique('token');
            $table->integer('billing_address_id')->nullable();
            $table->integer('shipping_address_id')->nullable();
            $table->string('discount_code', 20)->nullable();
            $table->tinyInteger('status')->nullable()->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('payment_method_id')->nullable();
            $table->decimal('payment_fee', 12)->nullable();
            $table->integer('shipping_method_id')->nullable();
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
        Schema::dropIfExists('carts');
    }
}
