<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. 
     * this is to compra y venta dolares
     */
    public function up() {
        Schema::create('foreign_exchange_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->enum('type', ['compra', 'venta']);
            $table->decimal('amount_bob', 14, 2);
            $table->decimal('amount_usd', 14, 2);
            $table->decimal('exchange_rate', 10, 4);
            $table->string('client_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('foreign_exchange_operations');
    }
};
