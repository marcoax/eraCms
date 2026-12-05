<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminUserRoleTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('adminuser_role', function (Blueprint $table) {
            $table->unsignedInteger('adminuser_id');
            $table->unsignedInteger('role_id')->index('adminuser_role_role_id_foreign');

            $table->primary(['adminuser_id', 'role_id']);
            $table->foreign(['adminuser_id'])->references(['id'])->on('adminusers')->onUpdate('CASCADE')->onDelete('CASCADE');
            $table->foreign(['role_id'])->references(['id'])->on('roles')->onUpdate('CASCADE')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('adminuser_role');
    }
}
