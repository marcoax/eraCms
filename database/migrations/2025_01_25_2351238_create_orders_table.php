<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->bigInteger('status_id')->nullable();
            $table->string('reference', 20)->nullable()->unique('orders_rife_unique');
            $table->unsignedBigInteger('user_id');
            $table->integer('cart_id')->unique();
            $table->integer('payment_id')->nullable();
            $table->decimal('payment_fee', 12)->nullable();
            $table->decimal('products_cost', 12, 4)->default(0);
            $table->integer('shipping_method_id')->nullable();
            $table->string('shipping_method')->nullable();
            $table->decimal('shipping_cost', 12, 4)->nullable()->default(0);
            $table->decimal('discount_amount', 12, 4)->nullable();
            $table->decimal('vat_cost', 10, 4)->nullable()->default(0);
            $table->decimal('total_cost', 10, 4)->nullable()->default(0);
            $table->integer('billing_address_id');
            $table->string('shipping_formatted_address', 512)->nullable();
            $table->string('billing_formatted_address', 512)->nullable();
            $table->integer('shipping_address_id');
            $table->string('discount_code')->nullable()->default('0.0000');
            $table->string('token', 32)->unique('order_token_unique');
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
        Schema::dropIfExists('orders');
    }
}
