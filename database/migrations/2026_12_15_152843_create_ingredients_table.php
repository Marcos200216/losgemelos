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
    Schema::create('ingredients', function (Blueprint $table) {
        $table->id();
        $table->string('name', 120)->unique();
        $table->string('unit', 10)->default('g');           // g | ml | und (unidad base)
        $table->decimal('stock', 14, 3)->default(0);
        $table->decimal('min_stock', 14, 3)->default(0);
        $table->decimal('cost', 14, 4)->default(0);         // costo por unidad base
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
