<?php

use App\Enums\ChequeStatusEnum;
use App\Enums\CreditCardStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('credit_cards', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // Número enmascarado/tokenizado
            $table->foreignId('account_id')->constrained();
            $table->string('holder_name');
            $table->decimal('credit_limit', 14, 2);
            $table->decimal('balance', 14, 2); // Deuda actual
            $table->decimal('minimum_amount', 14, 2)->nullable(); // Deuda actual
            $table->decimal('total_amount', 14, 2)->nullable(); // Deuda actual
            $table->decimal('interest_rate', 5, 2)->default(0);
            $table->enum('status', CreditCardStatusEnum::values())->default('active');
            // $table->decimal('credit_card_amount_bs', 15, 2)->nullable()->comment('Tarjeta Crédito (Bs)');
            $table->decimal('credit_card_amount', 15, 2)->nullable()->comment('Monto TC');
            $table->decimal('capital_amortization', 15, 2)->nullable()->comment('Amortización de Capital');
            $table->decimal('monthly_interest', 15, 2)->nullable()->comment('Interés mensual');
            $table->decimal('insurance_fee', 15, 2)->nullable()->comment('Seguro desgravamen');
            $table->decimal('maintenance_fee', 15, 2)->nullable()->comment('Mantenimiento');
            $table->decimal('min_payment_with_capital', 15, 2)->nullable()->comment('Pago mínimo mensual con capital');
            $table->decimal('total_min_payment', 15, 2)->nullable()->comment('Total Pago Mínimo');
            $table->decimal('full_payment_with_capital', 15, 2)->nullable()->comment('Pago total con capital (si se paga todo el primer mes)');
            $table->decimal('total_full_payment', 15, 2)->nullable()->comment('Total Pago Total');  
            $table->timestamps();
        });
        
    }
    public function down() {
        Schema::dropIfExists('credit_cards');
    }
};
