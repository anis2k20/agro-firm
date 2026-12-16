<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_item_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->restrictOnDelete();
            $table->foreignId('product_lot_id')->nullable()->constrained('product_lots')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('revenue', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_allocations');
    }
};
