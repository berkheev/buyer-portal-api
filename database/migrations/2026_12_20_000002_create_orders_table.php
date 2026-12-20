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
            // Номер из учётной системы — его видит покупатель.
            $table->string('number', 32)->unique();
            // Ключ доступа к странице заявки по ссылке (номер перебирается, ключ — нет).
            $table->string('access_key', 64)->unique();
            $table->foreignId('payer_id')->constrained()->restrictOnDelete();
            $table->string('stage', 32)->index();
            $table->char('currency', 3)->default('RUB');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
