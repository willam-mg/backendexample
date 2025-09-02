<?php

use App\Enums\CashRegisterStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->decimal('opening_amount', 12, 2);
            $table->decimal('closing_amount', 12, 2)->nullable();
            $table->enum('status', CashRegisterStatusEnum::values());
            $table->boolean('declared')->default(false);
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('observations')->nullable();
            $table->string('currency', 3);
            $table->timestamps();
            $table->softDeletes();
        });
    }
    
    public function down() {
        Schema::dropIfExists('cash_registers');
    }
};
