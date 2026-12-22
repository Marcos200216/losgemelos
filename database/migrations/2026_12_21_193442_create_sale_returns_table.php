<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('cash_session_id')->constrained();
            $table->string('reason', 200);
            $table->decimal('amount', 12, 2);                  // valor devuelto
            $table->decimal('cash_refund', 12, 2)->default(0); // plata que sale de la caja
            $table->boolean('restock')->default(false);        // vuelve al inventario
            $table->timestamps();
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_item_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('returned', 12, 2)->default(0)->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('returned');
        });
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};