<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_stockings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->cascadeOnDelete();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('avg_weight_g', 8, 2)->nullable();
            $table->date('stocked_on');
            $table->timestamps();

            $table->index(['livestock_unit_id', 'stocked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_stockings');
    }
};
