<?php

use App\Enums\AccountTypeEnum;
use App\Enums\LoanStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained(); // Referencia a cuenta contable o cliente
            $table->string('loan_number')->unique();
            $table->decimal('amount', 14, 2);
            $table->decimal('monthly_payment', 14, 2)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('currency', 3)->default('BOB');
            $table->enum('status', [LoanStatusEnum::values()])->default(LoanStatusEnum::ACTIVE);
            $table->decimal('interest_rate', 5, 2); // Porcentaje de interés
            $table->integer('term_months'); // Plazo en meses
            $table->decimal('total_interes', 14, 2)->nullable(); // interes total
            $table->decimal('month_interes', 14, 2)->nullable(); // interes mensual
            $table->decimal('final_amount', 14, 2)->nullable(); // monto final
            $table->decimal('final_amount_with_interes', 14, 2)->nullable(); // monto final con interes
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('loans');
    }
};
