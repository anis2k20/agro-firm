<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->restrictOnDelete();
            $table->enum('type', ['purchase', 'birth', 'death', 'sale', 'cull', 'weight', 'transfer', 'adjustment']);
            $table->date('occurred_on');
            $table->decimal('quantity', 12, 3)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('transport_cost', 12, 2)->default(0);
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->decimal('weight_kg', 12, 3)->nullable();
            $table->foreignId('from_shed_id')->nullable()->constrained('sheds')->restrictOnDelete();
            $table->foreignId('to_shed_id')->nullable()->constrained('sheds')->restrictOnDelete();
            $table->foreignId('from_pond_id')->nullable()->constrained('ponds')->restrictOnDelete();
            $table->foreignId('to_pond_id')->nullable()->constrained('ponds')->restrictOnDelete();
            $table->string('cause', 150)->nullable();
            $table->unsignedBigInteger('sale_item_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 200)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['livestock_unit_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_events');
    }
};
