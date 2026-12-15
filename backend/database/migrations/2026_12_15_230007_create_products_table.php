<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn', 100);
            $table->string('name_en', 100);
            $table->enum('kind', ['egg', 'milk', 'bird', 'duck', 'fish', 'goat', 'cow', 'other']);
            $table->enum('stock_mode', ['lot', 'direct']);
            $table->enum('base_unit', ['piece', 'kg', 'liter', 'head']);
            $table->json('unit_options')->nullable();
            $table->decimal('default_price', 12, 2);
            $table->enum('portal_visibility', ['quantity', 'availability', 'hidden'])->default('availability');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('kind');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
