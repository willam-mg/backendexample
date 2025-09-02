<?php

use App\Enums\CashDifferenceTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('cash_differences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained();
            $table->decimal('expected_amount', 14, 2);
            $table->decimal('real_amount', 14, 2);
            $table->decimal('difference', 14, 2);
            $table->enum('type', CashDifferenceTypeEnum::values());
            $table->text('reason');
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('cash_differences');
    }
};
