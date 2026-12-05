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
        Schema::table('shipment_methods', function (Blueprint $table) {
            $table->tinyInteger('has_notes')->nullable()->default(0)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_methods', function (Blueprint $table) {
            $table->dropColumn('has_notes');
        });
    }
};
