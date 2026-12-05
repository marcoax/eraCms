<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id') // Define a foreign UUID column
                ->constrained('orders') // Reference the `id` column on the `users` table
                ->onDelete('cascade'); // Cascade delete if the related user is deleted
            $table->integer('payment_method_id')->nullable();
            $table->boolean('is_paid')->nullable();
            $table->string('code')->default('');
            $table->string('transaction')->default('');
            $table->string('gateway_order')->nullable()->comment('Gateway order ID, e.g. the PayPal Order ID');
            $table->string('gateway_payer')->nullable()->comment('Gateway payer ID, e.g. the PayPal payer_id');
            $table->text('notes')->nullable();
            $table->timestamps('');
            $table->timestamp('deleted_at')->nullable();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
}
