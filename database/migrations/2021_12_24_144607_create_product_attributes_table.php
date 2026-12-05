<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductAttributesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_attribute_group_id')
                ->constrained('product_attribute_groups', indexName: 'product_attributes_group_fk')
                ->onDelete('CASCADE');
            $table->string('name')->nullable();
            $table->string('color', 20)->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        /* create translation table */
        Schema::create('product_attribute_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes', indexName: 'product_attribute_id_foreign')
                ->onDelete('CASCADE')
                ->onUpdate('RESTRICT');
            $table->string('locale', 255);
            $table->string('name', 255)->nullable();
            $table->timestamps();

            $table->unique(['product_attribute_id', 'locale'], 'product_attribute_id_locale_unique');
            $table->index('locale');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_attribute_translations');
        Schema::dropIfExists('product_attributes');
    }
}
