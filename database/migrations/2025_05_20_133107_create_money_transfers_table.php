<?php

use App\Enums\MoneyTransferStatusEnum;
use App\Enums\MoneyTransferTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * this is to giros y cobros de giros
     */
    public function up() {
        Schema::create('money_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->enum('type', MoneyTransferTypeEnum::values());
            $table->string('sender_name');
            $table->string('sender_document');
            $table->string('receiver_name');
            $table->string('receiver_document');
            $table->string('pickup_city');
            $table->string('pickup_province');
            $table->decimal('amount', 14, 2);
            $table->string('reference_code');
            $table->enum('status', MoneyTransferStatusEnum::values())
                ->default(MoneyTransferStatusEnum::PENDING);
            $table->string('currency', 3);
            $table->decimal('comision', 14, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }
    
    public function down() {
        Schema::dropIfExists('money_transfers');
    }
};
