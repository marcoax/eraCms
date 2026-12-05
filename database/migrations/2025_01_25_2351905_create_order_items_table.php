<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id') // Define a foreign UUID column
                ->constrained('orders') // Reference the `id` column on the `users` table
                ->onDelete('cascade'); // Cascade delete if the related user is deleted
            $table->integer('cartitem_id');
            $table->bigInteger('product_id')->nullable();
            $table->bigInteger('product_variant_id')->nullable();
            $table->string('product_title', 512)->nullable();
            $table->string('product_description', 512)->nullable();
            $table->integer('quantity')->nullable();
            $table->float('price', 10, 0)->nullable();
            $table->decimal('reduction_amount', 20, 3)->nullable();
            $table->string('reduction_label', 50)->nullable();
            $table->decimal('final_price', 20, 3)->nullable();
            $table->decimal('total_price', 20, 3)->nullable();
            $table->string('rife', 20)->nullable();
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
        Schema::dropIfExists('order_items');
    }
}
