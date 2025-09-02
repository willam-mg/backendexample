<?php

use App\Enums\ChequeStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('cheques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained();
            $table->foreignId('account_destination_id')->nullable()->constrained('accounts');
            $table->string('cheque_number');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ChequeStatusEnum::values());
            $table->timestamp('certified_at')->nullable();
            $table->timestamp('cashed_at')->nullable();
            $table->boolean('confirmed')->default(false);
            $table->string('currency', 3);
            $table->string('payer_name')->nullable();
            $table->string('payer_type_document')->nullable();
            $table->string('payer_document')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('cheques');
    }
};
