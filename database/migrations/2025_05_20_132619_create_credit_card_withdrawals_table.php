<?php

use App\Enums\ChequeStatusEnum;
use App\Enums\CreditCardPaymentStatusEnum;
use App\Enums\CreditCardPaymentTypeEnum;
use App\Enums\Currency;
use App\Enums\WithdrawalStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('credit_card_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->foreignId('credit_card_id')->constrained();
            $table->foreignId('account_id')->constrained(); // cuenta destino del retiro
            $table->foreignId('account_holder_id')->constrained(); // cuenta destino del retiro
            $table->decimal('amount', 14, 2); // Importe retirado
            $table->string('currency', 3)->default(Currency::BOB);
            $table->timestamp('withdrawal_date')->useCurrent();
            $table->enum('status', WithdrawalStatusEnum::values())
                ->default(WithdrawalStatusEnum::PENDING);
            $table->timestamps();
            $table->softDeletes();
        });
        
    }
    public function down() {
        Schema::dropIfExists('credit_card_withdrawals');
    }
};
