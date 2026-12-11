<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('id_payment');
            $table->unsignedBigInteger('id_pemesanan');
            $table->foreign('id_pemesanan')
                ->references('id_pemesanan')
                ->on('pemesanans')
                ->onDelete('cascade');

            $table->string('order_code', 64)->unique();
            $table->string('provider', 32)->default('simulation');
            $table->string('payment_method', 50)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('status', 30)->default('pending');
            $table->string('snap_token')->nullable();
            $table->string('payment_url')->nullable();
            $table->string('external_transaction_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['id_pemesanan', 'status']);
            $table->index('expired_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
