<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('about_pages', function (Blueprint $table) {
            $table->string('page', 24);
            $table->string('locale', 2);
            $table->json('content');
            $table->unsignedInteger('version');
            $table->timestamps();
            $table->primary(['page', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('about_pages');
    }
};
