<?php

use App\Enums\ChequeStatusEnum;
use App\Enums\CreditCardPaymentStatusEnum;
use App\Enums\CreditCardPaymentTypeEnum;
use App\Enums\Currency;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('credit_card_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->foreignId('credit_card_id')->constrained();
            $table->foreignId('account_id')->constrained();
            $table->enum('payment_type', CreditCardPaymentTypeEnum::values());
            $table->decimal('amount', 14, 2); // motno a pagar
            $table->decimal('amount_other', 14, 2)->nullable(); // otro importe
            $table->string('currency', 3)->default(Currency::BOB);
            $table->timestamp('payment_date')->useCurrent();
            $table->enum('status', CreditCardPaymentStatusEnum::values())->default('pendiente');
            $table->string('payer_name')->nullable();
            $table->string('payer_type_document')->nullable();
            $table->string('payer_document')->nullable();
            $table->string('payer_phone')->nullable();
            // attributes fron excel      
            $table->timestamps();
        });
    }
    public function down() {
        Schema::dropIfExists('credit_card_payments');
    }
};
