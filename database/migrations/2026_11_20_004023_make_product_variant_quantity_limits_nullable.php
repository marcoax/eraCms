<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A variant inherits min_quantity and quantity_step from its product when they
     * are not set, but the columns defaulted to 1, so every variant overrode them. They become
     * nullable without a default, and the 1 values the default wrote become NULL: a variant that meant
     * an explicit 1 cannot be told apart from one that took the default.
     */
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->integer('quantity_step')->nullable()->default(null)->comment('The interval by which customers can increase the quantity.')->change();
            $table->integer('min_quantity')->nullable()->default(null)->comment('The minimum quantity that must be added to the cart.')->change();
        });

        DB::table('product_variants')->where('quantity_step', 1)->update(['quantity_step' => null]);
        DB::table('product_variants')->where('min_quantity', 1)->update(['min_quantity' => null]);
    }
};
