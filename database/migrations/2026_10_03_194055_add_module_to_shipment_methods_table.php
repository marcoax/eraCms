<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The default assigns the standard module to the existing methods.
     */
    public function up(): void
    {
        Schema::table('shipment_methods', function (Blueprint $table) {
            $table->string('module', 50)->default('standard')->after('has_notes');
            $table->text('options')->nullable()->after('module');
        });
    }
};
