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
        Schema::create('exchange_fractioning', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->string('currency', 3);
            $table->decimal('amount', 15, 2);
            $table->integer('pieces_number');
            $table->decimal('amount_to_deliver', 15, 2);
            $table->integer('pieces_to_deliver');
            $table->string('applicant_name');
            $table->string('identity_card');
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('exchange_fractioning');
    }
};
