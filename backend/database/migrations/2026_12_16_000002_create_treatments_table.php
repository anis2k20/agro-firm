<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->enum('kind', ['treatment', 'vaccination', 'deworming']);
            $table->date('given_on');
            $table->string('dose_text', 100);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 4);
            $table->decimal('total_cost', 12, 2);
            $table->date('withdrawal_until')->nullable();
            $table->json('withdrawal_applies_to')->nullable();
            $table->date('next_due_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 200)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['livestock_unit_id', 'given_on']);
            $table->index(['item_id', 'given_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatments');
    }
};
