<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Порядковый номер строки в заявке покупателя.
            $table->unsignedSmallInteger('position');
            $table->string('status', 16);

            // Как позицию назвал покупатель.
            $table->string('client_name', 500);
            $table->unsignedInteger('quantity');
            $table->string('unit', 16);

            // Что предложили. Пусто, пока позиция в подборе.
            $table->string('supplier_name', 500)->nullable();
            $table->string('supplier_sku', 64)->nullable();
            // Деньги — целыми копейками, без float.
            $table->unsignedBigInteger('unit_price_kopecks')->nullable();
            $table->string('shipping_eta')->nullable();

            $table->timestamps();

            $table->unique(['order_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
