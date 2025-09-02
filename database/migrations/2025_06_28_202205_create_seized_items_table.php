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
        Schema::create('seized_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seizure_act_id')->constrained('seizure_acts')->onDelete('cascade');
            $table->string('currency'); // Nacional o Extranjera
            $table->string('denomination'); // Corte
            $table->string('number')->nullable();
            $table->string('series')->nullable();
            $table->string('seizure_reason'); // Doble serie o falso
            $table->string('falsification_type');
            $table->integer('quantity');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('seized_items');
    }
};
