<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // У заявки может быть несколько счетов (перевыставили после подбора), актуален последний.
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('number', 64)->unique();
            // Снимок на момент выставления: счёт не пересчитывается задним числом.
            $table->unsignedBigInteger('amount_kopecks');
            $table->unsignedSmallInteger('positions_count');
            // Готовый PDF из учётной системы (приватный диск). Пусто — сформируем сами.
            $table->string('file_path')->nullable();
            $table->boolean('is_training')->default(false);
            $table->string('note')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
