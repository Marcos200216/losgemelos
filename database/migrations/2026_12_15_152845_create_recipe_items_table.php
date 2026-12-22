<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('recipe_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
        $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
        $table->decimal('quantity', 14, 3);                 // en la unidad base del ingrediente
        $table->timestamps();

        $table->unique(['product_variant_id', 'ingredient_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipe_items');
    }
};
