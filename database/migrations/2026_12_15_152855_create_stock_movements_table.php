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
    Schema::create('stock_movements', function (Blueprint $table) {
        $table->id();
        $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
        $table->string('type', 15);                         // purchase | sale | void | waste | adjustment
        $table->decimal('quantity', 14, 3);                 // + entra, - sale
        $table->decimal('stock_after', 14, 3);
        $table->decimal('unit_cost', 14, 4)->nullable();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->nullableMorphs('reference');                // venta, compra, etc.
        $table->string('notes')->nullable();
        $table->timestamps();

        $table->index(['ingredient_id', 'created_at']);
        $table->index('type');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
