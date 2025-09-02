<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('services_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->string('service_name');
            $table->string('reference_number');
            $table->decimal('amount', 12, 2);
            $table->string('client_name');
            $table->string('currency', 3);
            $table->string('payer_name')->nullable();
            $table->string('payer_type_document')->nullable();
            $table->string('payer_document')->nullable();
            $table->string('payer_phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('services_payments');
    }
};
