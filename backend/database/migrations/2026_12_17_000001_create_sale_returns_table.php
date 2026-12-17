<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 30)->unique();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->date('returned_on');
            $table->text('reason');
            $table->enum('refund_method', ['cash', 'adjust_due', 'voucher']);
            $table->decimal('total', 12, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sale_id', 'returned_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_returns');
    }
};
