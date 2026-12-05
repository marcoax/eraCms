<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBtnTitleToHpslidersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hpsliders', function (Blueprint $table) {
            $table->string('btn_title', 255)->nullable()->after('image');
        });

        Schema::table('hp_slider_translations', function (Blueprint $table) {
            $table->string('btn_title', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hpsliders', function (Blueprint $table) {
            Schema::dropIfExists('btn_title');
        });

        Schema::table('hp_slider_translations', function (Blueprint $table) {
            Schema::dropIfExists('btn_title');
        });
    }
}
