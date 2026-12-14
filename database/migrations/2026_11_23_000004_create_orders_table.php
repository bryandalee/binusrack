<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending_payment')->index();

            // Alamat pengiriman
            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->text('address');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 10);
            $table->text('notes')->nullable();

            // Pengiriman
            $table->string('courier');
            $table->string('courier_service');
            $table->string('shipping_eta')->nullable();
            $table->decimal('total_weight', 10, 2)->default(0);
            $table->decimal('shipping_cost', 14, 2)->default(0);
            $table->string('tracking_number')->nullable()->index();

            // Pembayaran
            $table->string('payment_method');
            $table->string('payment_code')->nullable(); // nomor VA / referensi
            $table->string('payment_proof')->nullable();
            $table->text('payment_note')->nullable();
            $table->timestamp('payment_deadline')->nullable();

            $table->decimal('subtotal', 14, 2);
            $table->decimal('total', 14, 2);

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot data produk saat dibeli, supaya riwayat tidak berubah jika produk diedit/dihapus.
            $table->string('product_name');
            $table->string('product_sku');
            $table->string('product_image')->nullable();
            $table->decimal('price', 14, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });

        Schema::create('order_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('happened_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_trackings');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
