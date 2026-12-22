<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('position', 60)->nullable();
            $table->string('pay_frequency', 10);            // day | week | biweek | month
            $table->decimal('amount', 12, 2);               // por día o salario del periodo
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('given_at');
            $table->decimal('amount', 12, 2);
            $table->decimal('installment', 12, 2)->nullable(); // rebajo por pago (préstamo)
            $table->string('reason', 200);
            $table->string('method', 10);                   // cash | sinpe | transfer
            $table->foreignId('cash_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('token')->nullable()->unique();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('pay_frequency', 10);
            $table->decimal('rate', 12, 2);                 // monto del empleado ese día
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('days', 4, 1)->nullable();      // solo pago por día
            $table->decimal('base', 12, 2);
            $table->decimal('extras', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('advances', 12, 2)->default(0);
            $table->decimal('total', 12, 2);                // lo que se entrega
            $table->string('method', 10);
            $table->foreignId('cash_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->dateTime('paid_at');
            $table->string('notes', 200)->nullable();
            $table->uuid('token')->nullable()->unique();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                     // extra | deduction
            $table->string('concept', 150);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('payroll_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_advance_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);               // cuánto se rebajó del vale
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_advances');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employee_advances');
        Schema::dropIfExists('employees');
    }
};