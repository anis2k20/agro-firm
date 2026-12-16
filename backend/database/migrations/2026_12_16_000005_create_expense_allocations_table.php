<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->enum('sector', ['fish', 'cattle', 'goat', 'poultry', 'waterfowl']);
            $table->decimal('percent', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['expense_id', 'sector']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_allocations');
    }
};
