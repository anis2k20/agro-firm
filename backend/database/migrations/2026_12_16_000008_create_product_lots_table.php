<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->restrictOnDelete();
            $table->foreignId('production_id')->nullable()->constrained('productions')->restrictOnDelete();
            $table->date('produced_on');
            $table->decimal('quantity_in', 12, 3);
            $table->decimal('quantity_remaining', 12, 3);
            $table->timestamps();

            $table->index(['product_id', 'produced_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_lots');
    }
};
