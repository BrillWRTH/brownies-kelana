<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel log notifikasi webhook Midtrans untuk audit trail.
     */
    public function up(): void
    {
        Schema::create('payment_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('midtrans_order_id')->nullable()->index();
            $table->string('transaction_id')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('transaction_status')->nullable();
            $table->string('fraud_status')->nullable();
            $table->unsignedBigInteger('gross_amount')->nullable();
            $table->string('signature_key')->nullable();
            $table->json('payload')->nullable();
            $table->string('processing_status')->default('received')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel log notifikasi webhook Midtrans.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_notification_logs');
    }
};
