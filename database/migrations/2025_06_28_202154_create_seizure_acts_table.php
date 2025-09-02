<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('seizure_acts', function (Blueprint $table) {
            $table->id();
            $table->string('financial_entity');
            $table->string('agency');
            $table->date('date');
            $table->string('city');
            $table->string('department');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('document_number');
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('seizure_acts');
    }
};
