<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pago recibido de una institución (suscripción SIGUE). */
class InstitutionPayment extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'paid_at' => 'date',
        'amount' => 'decimal:2',
    ];

    public const METHODS = ['transferencia' => 'Transferencia', 'deposito' => 'Depósito', 'efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'otro' => 'Otro'];

    public function institution() { return $this->belongsTo(Institution::class); }
    public function charge() { return $this->belongsTo(InstitutionCharge::class, 'institution_charge_id'); }
    public function registeredBy() { return $this->belongsTo(User::class, 'registered_by'); }
}
