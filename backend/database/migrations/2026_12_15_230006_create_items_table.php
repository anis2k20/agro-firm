<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['feed', 'medicine', 'vaccine', 'other']);
            $table->string('name_bn', 100);
            $table->string('name_en', 100);
            $table->string('unit', 20);
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->smallInteger('default_withdrawal_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
