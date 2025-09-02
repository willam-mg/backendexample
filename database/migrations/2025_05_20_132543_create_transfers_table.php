<?php

use App\Enums\CashMovementFlowEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_origin_id')->constrained('transactions');
            $table->foreignId('transaction_destination_id')->constrained('transactions');
            $table->string('currency', 3);
            $table->decimal('amount', 14, 2);
            $table->datetime('date_transfer')->default(now());
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('transfers');
    }
};
