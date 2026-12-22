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
    Schema::create('sales', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('number')->unique();     // consecutivo interno
        $table->foreignId('user_id')->constrained()->restrictOnDelete();
        $table->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();
        $table->string('customer_name', 120)->nullable();   // opcional
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('discount', 12, 2)->default(0);
        $table->decimal('tax', 12, 2)->default(0);          // reservado para facturación electrónica
        $table->decimal('total', 12, 2)->default(0);
        $table->string('status', 15)->default('completed'); // completed | voided
        $table->dateTime('sold_at');
        $table->dateTime('voided_at')->nullable();
        $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
        $table->string('void_reason')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();

        $table->index('sold_at');
        $table->index(['status', 'sold_at']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
