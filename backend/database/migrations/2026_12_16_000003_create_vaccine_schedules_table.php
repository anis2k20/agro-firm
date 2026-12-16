<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccine_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livestock_unit_id')->constrained('livestock_units')->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->restrictOnDelete();
            $table->string('title', 150);
            $table->date('due_on');
            $table->enum('status', ['pending', 'done', 'skipped'])->default('pending');
            $table->unsignedBigInteger('treatment_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_on']);
            $table->index(['livestock_unit_id', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccine_schedules');
    }
};
