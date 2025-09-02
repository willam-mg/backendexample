<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('cash_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->string('currency', 3); // Ej: 'BOB', 'USD'
            $table->decimal('denomination', 10, 2); // Ej: 100.00, 0.10
            $table->integer('quantity');
            $table->decimal('total', 12, 2); // cantidad * denominación
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('cash_counts');
    }
};
