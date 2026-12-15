<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livestock_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->enum('tracking_mode', ['batch', 'individual', 'pond_cycle']);
            $table->foreignId('species_id')->nullable()->constrained('species')->restrictOnDelete();
            $table->foreignId('breed_id')->nullable()->constrained('breeds')->restrictOnDelete();
            $table->foreignId('shed_id')->nullable()->constrained('sheds')->restrictOnDelete();
            $table->foreignId('pond_id')->nullable()->constrained('ponds')->restrictOnDelete();
            $table->string('tag_no', 40)->nullable()->unique();
            $table->enum('sex', ['male', 'female'])->nullable();
            $table->date('dob')->nullable();
            $table->foreignId('dam_id')->nullable()->constrained('livestock_units')->nullOnDelete();
            $table->date('started_on');
            $table->date('closed_on')->nullable();
            $table->enum('status', ['running', 'partially_sold', 'sold_out', 'closed'])->default('running');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index(['species_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livestock_units');
    }
};
