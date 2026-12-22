<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_periods', function (Blueprint $table) {
            $table->id();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();              // vacío = periodo abierto
            $table->unsignedBigInteger('start_movement_id')->default(0);
            $table->unsignedBigInteger('end_movement_id')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_period_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('opening', 14, 3)->default(0);      // había
            $table->decimal('purchases', 14, 3)->default(0);    // compras
            $table->decimal('entries', 14, 3)->default(0);      // ingresos
            $table->decimal('sold', 14, 3)->default(0);         // vendido
            $table->decimal('waste', 14, 3)->default(0);        // merma
            $table->decimal('adjustments', 14, 3)->default(0);  // conteos sueltos
            $table->decimal('expected', 14, 3)->default(0);     // debería haber
            $table->decimal('counted', 14, 3)->nullable();      // vacío = sin contar
            $table->decimal('difference', 14, 3)->nullable();   // sobra o falta
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->timestamps();

            $table->unique(['inventory_period_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_period_items');
        Schema::dropIfExists('inventory_periods');
    }
};