<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('breeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->string('name_bn', 100);
            $table->string('name_en', 100);
            $table->timestamps();

            $table->index('species_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('breeds');
    }
};
