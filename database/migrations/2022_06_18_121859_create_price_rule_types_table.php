<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('price_rule_types', function (Blueprint $table) {
            $table->id();
            $table->integer('type_id')->nullable();
            $table->string('code', 255)->unique()->nullable();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('icon', 255)->nullable();
            $table->boolean('is_active')->nullable()->default(1);
            $table->unsignedInteger('sort')->nullable();
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('price_rule_type_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_rule_type_id')
                ->constrained('price_rule_types')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->string('locale', 255);
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->nullableTimestamps();
            $table->unique(['price_rule_type_id', 'locale'], 'price_rule_type_translations_price_rule_type_id_locale_unique');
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
        Schema::dropIfExists('price_rule_type_translations');
        Schema::dropIfExists('price_rule_types');
    }
};
