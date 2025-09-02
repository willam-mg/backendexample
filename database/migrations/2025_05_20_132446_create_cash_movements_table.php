<?php

use App\Enums\CashMovementFlowEnum;
use App\Enums\CashMovementTypeEnum;
use App\Models\CashMovement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->enum('type', CashMovementTypeEnum::values());
            $table->decimal('amount', 12, 2);
            $table->text('description')->nullable();
            $table->foreignId('performed_by')->constrained('users');
            $table->unsignedBigInteger('related_account_id')->nullable();
            $table->unsignedBigInteger('related_transaction_id')->nullable();
            $table->unsignedBigInteger('related_cheque_id')->nullable();
            $table->unsignedBigInteger('related_transfer_id')->nullable();
            $table->unsignedBigInteger('related_service_payment_id')->nullable();
            $table->unsignedBigInteger('related_cash_credit_payment_id')->nullable();
            $table->unsignedBigInteger('related_cash_credit_withdrawal_id')->nullable();
            $table->unsignedBigInteger('related_loan_installemnt_id')->nullable();
            $table->unsignedBigInteger('related_foreign_exchange_operation_id')->nullable();
            $table->string('currency', 3);
            $table->enum('flow', CashMovementFlowEnum::values());
            $table->boolean('canceled')->default(false);
            $table->timestamp('canceled_at')->useCurrent();
            $table->timestamp('datetime_created')->useCurrent();
            $table->string('secuencial_number')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('cash_movements');
    }
};
