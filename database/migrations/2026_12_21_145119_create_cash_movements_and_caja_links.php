<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 3);                      // in | out
            $table->string('currency', 3)->default('CRC');  // CRC | USD
            $table->decimal('amount', 12, 2);
            $table->string('reason', 200);
            $table->timestamps();
        });

        foreach (['expenses', 'purchases', 'purchase_payments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('cash_session_id')->nullable()->constrained()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['expenses', 'purchases', 'purchase_payments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('cash_session_id');
            });
        }

        Schema::dropIfExists('cash_movements');

        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
        });
    }
};