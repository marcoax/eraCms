<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQuantitySettingToProductvariantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('product_variants', function (Blueprint $table) {
            // Quantity.
            $table->integer('max_quantity')->nullable()->comment('The maximum quantity that can be added to the cart.')->after('quantity');
            $table->integer('quantity_step')->default(1)->comment('The interval by which customers can increase the quantity.')->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['max_quantity', 'quantity_step']);
        });
    }
}
