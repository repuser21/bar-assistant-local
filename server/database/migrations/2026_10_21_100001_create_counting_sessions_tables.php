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
        Schema::create('counting_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bar_id')->constrained('bars')->cascadeOnDelete();
            $table->string('name');
            $table->string('status')->default('open');
            $table->dateTime('started_at');
            $table->dateTime('closed_at')->nullable();
        });

        Schema::create('counting_session_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counting_session_id')->constrained('counting_sessions')->cascadeOnDelete();
            $table->unsignedBigInteger('ingredient_id');
            $table->float('opening_quantity');
            $table->string('opening_units');
            $table->integer('opening_bottle_count')->nullable();
            $table->float('closing_quantity')->nullable();
            $table->string('closing_units')->nullable();
            $table->integer('closing_bottle_count')->nullable();
            $table->unique(['counting_session_id', 'ingredient_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counting_session_items');
        Schema::dropIfExists('counting_sessions');
    }
};
