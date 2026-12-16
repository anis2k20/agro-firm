<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('entered_unit', 20);
            $table->decimal('entered_qty', 12, 3);
            $table->decimal('base_qty', 12, 3);
            $table->decimal('weight_kg', 12, 3)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->enum('line_discount_type', ['none', 'amount', 'percent'])->default('none');
            $table->decimal('line_discount_value', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->decimal('net_total', 12, 2);
            $table->foreignId('livestock_unit_id')->nullable()->constrained('livestock_units')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
