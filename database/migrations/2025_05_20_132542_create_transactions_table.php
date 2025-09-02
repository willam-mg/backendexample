<?php

use App\Enums\AccountPlazoFijoTypeEnum;
use App\Enums\CashMovementFlowEnum;
use App\Enums\TransactionPaymentTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->foreignId('account_id')->constrained();
            $table->foreignId('account_holder_id')->nullable()->constrained('account_holders');
            $table->string('type');
            $table->enum('payment_type', TransactionPaymentTypeEnum::values())->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3);
            $table->string('reference_number')->nullable();
            $table->decimal('exchange_rate', 10, 4)->nullable();
            $table->text('description')->nullable();
            $table->string('secuencial')->nullable();
            $table->string('payer_name')->nullable();
            $table->string('payer_type_document')->nullable();
            $table->string('payer_document')->nullable();
            $table->string('payer_phone')->nullable();
            $table->string('payer_signature_src', 100)->nullable();
            $table->datetime('date_transaction')->default(now());
            $table->enum('flow', CashMovementFlowEnum::values());
            $table->boolean('confirmed')->default(false);
            $table->foreignId('loan_installment_id')->nullable()->constrained();
            // to plazo fijo accounts
            $table->enum('type_payment_plazo_fijo', AccountPlazoFijoTypeEnum::values())->nullable(); // tipo de pago total o de interes
            $table->decimal('interest_rate', 5, 2)->nullable(); // Tasa de interés (%)
            $table->integer('term_months')->nullable(); // Plazo (meses)
            $table->decimal('total_interest', 15, 2)->nullable(); // Interés total
            $table->decimal('monthly_interest', 15, 2)->nullable(); // Interés mensual (esto es para pago parcial)
            $table->decimal('final_amount', 15, 2)->nullable(); // Monto final (al finalizar plazo)
            $table->decimal('final_amount_with_monthly_interest', 15, 2)->nullable(); // Monto final con intereses mensuales
            $table->boolean('canceled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('transactions');
    }
};