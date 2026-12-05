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
        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            // `adminusers.id` is an unsigned int, so `foreignId()` would not match it.
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('adminusers')->nullOnDelete();
            $table->string('feature', 50);
            $table->string('section', 100)->nullable();
            $table->json('locales');
            $table->string('driver', 50);
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens');
            $table->unsignedInteger('output_tokens');
            $table->string('status', 20);
            $table->string('error_kind', 100)->nullable();
            $table->unsignedInteger('duration_ms');
            $table->json('output')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }
};
