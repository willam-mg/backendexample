<?php

use App\Enums\AccountTypeEnum;
use App\Enums\LoanInstallmentStatusEnum;
use App\Enums\LoanInstallmentTypePaymentEnum;
use App\Models\LoanInstallment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('loan_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->onDelete('cascade');
            $table->integer('installment_number'); // Nº de cuota
            $table->decimal('amount_due', 14, 2); // Monto que se debe
            $table->decimal('capital', 14, 2)->nullable();
            $table->decimal('interest', 14, 2)->nullable(); // Interés (parte de la cuota que es interés)
            $table->decimal('insurance', 14, 2)->nullable(); // Seguro Desgravamen (seguro en caso de fallecimiento)
            $table->decimal('amount_paid', 14, 2)->default(0); // Monto ya pagado
            $table->decimal('operation_credit', 15, 2)->nullable(); // Operacióncrédito en bs
            $table->decimal('balance', 15, 2)->nullable(); // Saldo Bs. (Saldo del préstamo antes del pago)
            $table->integer('monthly_term')->nullable(); // Plazo mensual (número de meses del préstamo)
            $table->decimal('annual_rate', 5, 2)->nullable(); // Tasa Anual (porcentaje de interés anual)
            $table->decimal('fixed_installment', 15, 2)->nullable(); // Cuota Fija (monto fijo mensual a pagar)
            $table->decimal('capital_amortization', 15, 2)->nullable(); // Amortización Capital (parte que reduce el capital)
            $table->decimal('total_installment', 15, 2)->nullable(); // Cuota Total (suma de cuota fija + seguro)
            $table->decimal('remaining_balance', 15, 2)->nullable(); // Saldo Después del Pago (nuevo saldo tras la cuota)
            $table->date('due_date');
            $table->date('payment_date')->nullable();
            $table->enum('status', [LoanInstallmentStatusEnum::values()])
                ->default(LoanInstallmentStatusEnum::PENDING);
            $table->enum('type_payment', [LoanInstallmentTypePaymentEnum::values()])
                ->default(LoanInstallmentTypePaymentEnum::CUOTA);
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('loan_installments');
    }
};
