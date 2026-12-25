<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('waste_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bar_id')->constrained('bars')->cascadeOnDelete();
            $table->unsignedBigInteger('ingredient_id');
            $table->float('quantity');
            $table->string('quantity_units');
            $table->integer('bottle_count')->nullable();
            $table->string('reason');
            $table->string('category');
            $table->text('notes')->nullable();
            $table->dateTime('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waste_logs');
    }
};
