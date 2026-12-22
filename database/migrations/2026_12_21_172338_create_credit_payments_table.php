<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('cash_session_id')->constrained()->restrictOnDelete();
            $table->boolean('is_credit')->default(false)->after('total')->index();
            $table->decimal('credit_paid', 12, 2)->default(0)->after('is_credit');
        });

        Schema::create('credit_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch')->index();   // agrupa las líneas de un mismo abono
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 15);     // cash | sinpe | transfer
            $table->decimal('amount', 12, 2);
            $table->string('reference', 60)->nullable();
            $table->dateTime('paid_at');
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_payments');

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn(['is_credit', 'credit_paid']);
        });
    }
};