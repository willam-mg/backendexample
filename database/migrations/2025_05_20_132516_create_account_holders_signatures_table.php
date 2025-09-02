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
        Schema::create('account_holder_signatures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('signature_src');
            $table->foreignId('account_holder_id')->constrained();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down() {
        Schema::dropIfExists('account_holders_signatures');
    }
};
