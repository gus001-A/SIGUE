<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cargo de suscripción que SIGUE le cobra a una institución. */
class InstitutionCharge extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function institution() { return $this->belongsTo(Institution::class); }
    public function payments() { return $this->hasMany(InstitutionPayment::class); }

    public function paid(): float
    {
        return (float) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    public function balance(): float
    {
        return $this->status === 'cancelado' ? 0.0 : max(0, round((float) $this->amount - $this->paid(), 2));
    }

    /** Estado para mostrar: pendiente → vencido cuando ya pasó la fecha límite. */
    public function displayStatus(): string
    {
        if ($this->status === 'pendiente' && $this->due_date && $this->due_date->lt(now()->startOfDay())) {
            return $this->paid() > 0 ? 'vencido_parcial' : 'vencido';
        }
        if ($this->status === 'pendiente' && $this->paid() > 0) return 'parcial';
        return $this->status;
    }

    /** Marca el cargo como pagado o pendiente según lo abonado (los cancelados no cambian). */
    public function refreshStatus(): void
    {
        if ($this->status === 'cancelado') return;
        unset($this->payments_sum_amount);
        $this->update(['status' => $this->payments()->sum('amount') >= (float) $this->amount ? 'pagado' : 'pendiente']);
    }
}
