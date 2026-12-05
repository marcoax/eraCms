<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductAttributeProductVariantTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_attribute_product_variant', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants', indexName: 'product_variant_id_foreign')
                ->onDelete('CASCADE')
                ->onUpdate('RESTRICT');
            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes', indexName: 'product_attribute_variant_attribute_fk')
                ->onDelete('CASCADE');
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
        Schema::dropIfExists(AdvancedProducts::getRelationTableName('product_attribute_product_variant'));
    }
}
