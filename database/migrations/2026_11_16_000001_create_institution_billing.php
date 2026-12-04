<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobranza de SIGUE a sus clientes (solo superadministrador): condiciones de cobro de cada
 * institución, cargos de suscripción y pagos recibidos con su comprobante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $t) {
            $t->string('billing_cycle', 20)->nullable();          // mensual, trimestral, semestral, anual
            $t->decimal('billing_amount', 12, 2)->nullable();     // importe de cada periodo
            $t->unsignedTinyInteger('billing_due_days')->default(10); // días para pagar desde el inicio del periodo
            $t->string('billing_contact')->nullable();            // a quién se le cobra (nombre / correo)
        });

        Schema::create('institution_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $t->string('concept');
            $t->date('period_start')->nullable();
            $t->date('period_end')->nullable();
            $t->decimal('amount', 12, 2);
            $t->date('due_date');
            $t->string('status', 20)->default('pendiente'); // pendiente, pagado, cancelado
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['institution_id', 'status']);
        });

        Schema::create('institution_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $t->foreignId('institution_charge_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 12, 2);
            $t->date('paid_at');
            $t->string('method', 20); // transferencia, deposito, efectivo, tarjeta, otro
            $t->string('reference')->nullable();
            $t->string('receipt_path')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['institution_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_payments');
        Schema::dropIfExists('institution_charges');
        Schema::table('institutions', fn (Blueprint $t) => $t->dropColumn(['billing_cycle', 'billing_amount', 'billing_due_days', 'billing_contact']));
    }
};
