<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQuantitySettingToProductTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('ean13', 13)->nullable()->unique()->after('full_price');
            // Quantity.
            $table->integer('quantity')->default(1)->after('full_price');
            $table->integer('min_quantity')->default(1)->comment('The minimum quantity that must be added to the cart.')->after('full_price');
            $table->integer('max_quantity')->nullable()->comment('The maximum quantity that can be added to the cart.')->after('full_price');
            $table->integer('quantity_step')->default(1)->comment('The interval by which customers can increase the quantity.')->after('full_price');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            //
            $table->dropColumn(['ean13', 'quantity', 'min_quantity', 'max_quantity', 'quantity_step']);
        });
    }
}
