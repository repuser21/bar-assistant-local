<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('ingredient_review_taste_descriptor');
        Schema::dropIfExists('ingredient_taste_descriptor');
        Schema::dropIfExists('taste_descriptors');

        Schema::create('taste_descriptors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bar_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('normalized_name');
            $table->string('group')->nullable();
            $table->timestamps();
            $table->unique(['bar_id', 'normalized_name']);
        });

        Schema::create('ingredient_review_taste_descriptor', function (Blueprint $table) {
            $table->foreignId('ingredient_review_id')->constrained()->onDelete('cascade');
            $table->foreignId('taste_descriptor_id')->constrained()->onDelete('cascade');
            $table->unique(['ingredient_review_id', 'taste_descriptor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_review_taste_descriptor');
        Schema::dropIfExists('taste_descriptors');
    }
};
