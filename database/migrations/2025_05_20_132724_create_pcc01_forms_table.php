<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('pcc01_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->nullable()->constrained();
            $table->foreignId('submitted_by')->constrained('users');
            // Campos del formulario PCC-01
            $table->string('full_name');
            $table->string('identity_card');
            $table->string('civil_status');
            $table->string('address');
            $table->string('landline')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('income_type'); // Dependent / Independent
            $table->string('workplace')->nullable();
            $table->string('workplace_address')->nullable();
            $table->decimal('monthly_income', 15, 2)->nullable();
            $table->text('funds_origin')->nullable();
            $table->text('funds_destination')->nullable();
            $table->string('type_transaction')->nullable();
            $table->decimal('amount', 15, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('pcc01_forms');
    }
};
