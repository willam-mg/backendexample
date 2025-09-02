<?php

use App\Enums\AccountTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('account_holders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ci');
            $table->string('ci_extencion')->nullable();
            $table->foreignId('account_id')->constrained();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('account_holders');
    }
};
