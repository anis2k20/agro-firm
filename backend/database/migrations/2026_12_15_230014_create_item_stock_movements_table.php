<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->enum('type', ['purchase', 'feeding', 'treatment', 'adjustment', 'wastage', 'reversal']);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 4);
            $table->decimal('running_qty', 12, 3);
            $table->decimal('running_avg_cost', 12, 4);
            $table->date('moved_on');
            $table->nullableMorphs('reference');
            $table->timestamps();

            $table->index(['item_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_stock_movements');
    }
};
