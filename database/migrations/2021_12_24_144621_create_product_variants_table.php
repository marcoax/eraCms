<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductVariantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');

            // Variant identifiers.
            $table->string('code')->nullable()->unique()->comment('Generic code,SKU Number or internal reference.');
            $table->string('ean13', 13)->nullable()->unique();
            $table->string('upc', 12)->nullable()->unique();

            // Quantity and pricing.
            $table->integer('quantity')->default(0);
            $table->integer('min_quantity')->default(1)->comment('The minimum quantity that must be added to the cart.');
            $table->decimal('price', 20, 6)->default('0.000000');

            // Status flags.
            $table->unsignedTinyInteger('is_default')->default(0);
            $table->unsignedTinyInteger('is_active')->default(0);
            $table->unsignedTinyInteger('available_for_order')->default(1);
            $table->date('available_at')->nullable();
            $table->integer('sort')->nullable();

            $table->string('image', 255)->nullable();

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
        Schema::dropIfExists('product_variants');
    }
}
