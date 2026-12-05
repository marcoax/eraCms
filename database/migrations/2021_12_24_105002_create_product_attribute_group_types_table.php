<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductAttributeGroupTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_attribute_group_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title', 255)->nullable();
            $table->timestamps();
        });

        /* create translation table */
        Schema::create(
            'product_attribute_group_type_translations',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_attribute_group_type_id')
                    ->constrained('product_attribute_group_types', indexName: 'product_attribute_group_type_id_id_foreign')
                    ->onDelete('CASCADE')
                    ->onUpdate('RESTRICT');
                $table->string('locale', 255);
                $table->string('title', 255)->nullable();
                $table->timestamps();

                $table->unique(['product_attribute_group_type_id', 'locale'], 'product_attribute_group_type_id_locale_unique');
                $table->index('locale');
            }
        );
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_attribute_group_type_translations');
        Schema::dropIfExists('product_attribute_group_types');
    }
}
