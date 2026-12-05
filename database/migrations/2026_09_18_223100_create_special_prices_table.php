<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('special_prices', function (Blueprint $table) {
            $table->increments('id');
            $table->string('product_code')->default('');
            $table->string('list_code', 10);
            // A falsy precision emits a bare float: the default 53 would make MySQL store a double.
            $table->float('price', 0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }
};
