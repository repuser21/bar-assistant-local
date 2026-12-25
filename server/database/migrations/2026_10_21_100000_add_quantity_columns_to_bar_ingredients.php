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
        Schema::table('bar_ingredients', function (Blueprint $table) {
            $table->float('quantity')->nullable();
            $table->string('quantity_units')->nullable();
            $table->integer('bottle_count')->nullable();
            $table->float('reorder_point')->nullable();
            $table->float('target_level')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bar_ingredients', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'quantity_units', 'bottle_count', 'reorder_point', 'target_level']);
        });
    }
};
