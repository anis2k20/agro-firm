<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['labor', 'electricity', 'water', 'repair', 'pond_prep', 'transport', 'other']);
            $table->date('expense_date');
            $table->decimal('amount', 12, 2);
            $table->text('description');
            $table->foreignId('livestock_unit_id')->nullable()->constrained('livestock_units')->restrictOnDelete();
            $table->boolean('is_shared')->default(false);
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 200)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['expense_date']);
            $table->index(['livestock_unit_id', 'expense_date']);
            $table->index('is_shared');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
