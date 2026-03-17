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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
                  $table->string('customer_name');
        $table->string('phone', 20);
        $table->text('address');
        $table->date('order_date');
        $table->decimal('total_price', 12, 2);
        $table->enum('status', ['pending','diproses','dikirim','selesai'])->default('pending');
        $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
