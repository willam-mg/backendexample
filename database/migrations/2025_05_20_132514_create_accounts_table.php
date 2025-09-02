<?php

use App\Enums\AccountManagementEnum;
use App\Enums\AccountPlazoFijoTypeEnum;
use App\Enums\AccountTypeEnum;
use App\Models\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->enum('management', AccountManagementEnum::values())
                ->default(AccountManagementEnum::INDIVIDUAL);
            $table->string('account_number');
            // $table->string('account_number')->unique();
            $table->string('client_name');
            $table->enum('type', AccountTypeEnum::values());
            $table->decimal('balance', 14, 2);
            $table->string('currency', 3);
            // attr to account plazo fijo type
            $table->enum('type_payment_plazo_fijo', AccountPlazoFijoTypeEnum::values())->nullable(); // tipo de pago total o de interes
            $table->decimal('interest_rate', 5, 2)->nullable(); // Tasa de interés (%)
            $table->integer('term_months')->nullable(); // Plazo (meses)
            $table->decimal('total_interest', 15, 2)->nullable(); // Interés total
            $table->decimal('monthly_interest', 15, 2)->nullable(); // Interés mensual (esto es para pago parcial)
            $table->decimal('final_amount', 15, 2)->nullable(); // Monto final (al finalizar plazo)
            $table->decimal('final_amount_with_monthly_interest', 15, 2)->nullable(); // Monto final con intereses mensuales
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('accounts');
    }
};
