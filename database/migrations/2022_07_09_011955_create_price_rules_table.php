<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePriceRulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('price_rules', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 20)->nullable();
            $table->string('company_code', 30)->nullable();
            $table->decimal('amount', 10, 1)->nullable();
            $table->string('description')->default('');
            $table->integer('from_quantity')->nullable();
            $table->integer('to_quantity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('type', 50)->nullable()->default('percent');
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
        Schema::dropIfExists('price_rules');
    }
}
