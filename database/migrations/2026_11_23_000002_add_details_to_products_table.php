<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('price');
            $table->decimal('weight', 8, 2)->default(1)->after('stock'); // kg, untuk hitung ongkir
            $table->string('warranty')->nullable()->after('material');
            $table->json('images')->nullable()->after('image');
            $table->json('specifications')->nullable()->after('description');
            $table->json('features')->nullable()->after('specifications');
            $table->json('included')->nullable()->after('features');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['stock', 'weight', 'warranty', 'images', 'specifications', 'features', 'included']);
        });
    }
};
