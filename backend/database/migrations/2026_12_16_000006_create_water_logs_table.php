<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pond_id')->constrained('ponds')->restrictOnDelete();
            $table->foreignId('livestock_unit_id')->nullable()->constrained('livestock_units')->restrictOnDelete();
            $table->date('logged_on');
            $table->decimal('ph', 4, 2)->nullable();
            $table->decimal('temperature_c', 4, 1)->nullable();
            $table->decimal('dissolved_oxygen', 4, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['pond_id', 'logged_on']);
            $table->index('logged_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_logs');
    }
};
