<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn', 100);
            $table->string('name_en', 100);
            $table->enum('category', ['fish', 'cattle', 'goat', 'poultry', 'waterfowl']);
            $table->enum('tracking_mode', ['batch', 'individual', 'pond_cycle']);
            $table->timestamps();

            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};
