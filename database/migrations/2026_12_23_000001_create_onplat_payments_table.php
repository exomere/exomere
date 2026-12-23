<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onplat_payments', function (Blueprint $table) {
            $table->string('track_id', 32)->primary();
            $table->unsignedBigInteger('member_id')->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('director_code');
            $table->string('account');
            $table->unsignedBigInteger('amount');
            $table->unsignedInteger('trx_day');
            $table->string('status')->default('pending');
            $table->string('result_code')->nullable();
            $table->string('trx_id')->nullable()->unique();
            $table->string('auth_code')->nullable();
            $table->string('trx_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onplat_payments');
    }
};
