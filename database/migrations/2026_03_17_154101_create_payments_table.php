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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
        $table->string('method');              // transfer / midtrans / cod
        $table->enum('status', [
            'pending',
            'menunggu_verifikasi',   // sudah upload bukti, tunggu admin
            'lunas',
            'gagal'
        ])->default('pending');
        $table->string('proof_image')->nullable();    // bukti transfer
        $table->string('midtrans_transaction_id')->nullable(); // dari Midtrans
        $table->string('midtrans_token')->nullable();          // Snap token
        $table->foreignId('verified_by')->nullable()
              ->constrained('users')->nullOnDelete();  // admin yang konfirmasi
                      $table->timestamp('payment_date')->nullable();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
