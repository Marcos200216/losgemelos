<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('CRC')->after('method');
            $table->decimal('amount_foreign', 12, 2)->nullable()->after('currency');
            $table->decimal('exchange_rate', 10, 2)->nullable()->after('amount_foreign');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['currency', 'amount_foreign', 'exchange_rate']);
        });
    }
};