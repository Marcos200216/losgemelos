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
    Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
        $table->string('method', 15);                       // cash | sinpe | card
        $table->decimal('amount', 12, 2);
        $table->decimal('received', 12, 2)->nullable();     // efectivo recibido
        $table->decimal('change_given', 12, 2)->nullable(); // vuelto
        $table->string('reference', 60)->nullable();        // ref. SINPE o tarjeta
        $table->timestamps();

        $table->index('method');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
