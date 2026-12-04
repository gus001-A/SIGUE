<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Institution;
use App\Models\InstitutionCharge;
use App\Models\InstitutionPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Pagos de las instituciones (solo superadministrador): lo que SIGUE le cobra a cada cliente.
 * Cargos por periodo, pagos recibidos con comprobante, estado de cuenta y renovación de licencia.
 */
class BillingController extends Controller
{
    public const CYCLES = ['mensual' => ['Mensual', 1], 'trimestral' => ['Trimestral', 3], 'semestral' => ['Semestral', 6], 'anual' => ['Anual', 12]];

    public function index(Request $request)
    {
        $charges = InstitutionCharge::with('institution:id,name,short_name')->withSum('payments', 'amount')
            ->orderByDesc('due_date')->orderByDesc('id')->get();
        $payments = InstitutionPayment::with(['institution:id,name,short_name', 'charge:id,concept', 'registeredBy:id,name,paternal_surname'])
            ->orderByDesc('paid_at')->orderByDesc('id')->get();

        $byInst = $charges->groupBy('institution_id');
        $payByInst = $payments->groupBy('institution_id');

        $institutions = Institution::orderBy('name')->get()->map(function ($i) use ($byInst, $payByInst) {
            $cs = $byInst->get($i->id, collect());
            $open = $cs->filter(fn ($c) => $c->status === 'pendiente');
            $last = $payByInst->get($i->id)?->first();
            $lastCharge = $cs->whereNotNull('period_end')->sortByDesc('period_end')->first();
            return [
                'id' => $i->id, 'name' => $i->name, 'short_name' => $i->short_name, 'plan' => $i->plan, 'status' => $i->status,
                'email' => $i->email,
                'license_expires_at' => $i->license_expires_at?->toDateString(),
                'billing_cycle' => $i->billing_cycle, 'billing_amount' => $i->billing_amount !== null ? (float) $i->billing_amount : null,
                'billing_due_days' => (int) ($i->billing_due_days ?? 10), 'billing_contact' => $i->billing_contact,
                'balance' => round($open->sum(fn ($c) => $c->balance()), 2),
                'overdue' => round($open->filter(fn ($c) => $c->due_date->lt(now()->startOfDay()))->sum(fn ($c) => $c->balance()), 2),
                'open_charges' => $open->count(),
                'paid_total' => round((float) $payByInst->get($i->id, collect())->sum('amount'), 2),
                'last_payment' => $last ? ['date' => $last->paid_at->toDateString(), 'amount' => (float) $last->amount] : null,
                'next_period_start' => $lastCharge?->period_end?->copy()->addDay()->toDateString(),
            ];
        });

        $today = now()->startOfDay();
        $pending = $charges->where('status', 'pendiente');
        $months = collect(range(11, 0))->map(function ($k) use ($payments) {
            $m = now()->startOfMonth()->subMonths($k);
            return [
                'key' => $m->format('Y-m'),
                'label' => ucfirst($m->locale('es')->isoFormat('MMM YY')),
                'total' => round((float) $payments->filter(fn ($p) => $p->paid_at->format('Y-m') === $m->format('Y-m'))->sum('amount'), 2),
            ];
        })->values();

        return Inertia::render('Superadmin/Pagos', [
            'institutions' => $institutions,
            'charges' => $charges->map(fn ($c) => [
                'id' => $c->id, 'institution_id' => $c->institution_id,
                'institution' => $c->institution?->short_name ?: $c->institution?->name ?? 'Institución eliminada',
                'concept' => $c->concept, 'amount' => (float) $c->amount, 'paid' => round($c->paid(), 2), 'balance' => $c->balance(),
                'period_start' => $c->period_start?->toDateString(), 'period_end' => $c->period_end?->toDateString(),
                'due_date' => $c->due_date->toDateString(), 'status' => $c->status, 'display_status' => $c->displayStatus(),
                'notes' => $c->notes,
            ])->values(),
            'payments' => $payments->map(fn ($p) => [
                'id' => $p->id, 'institution_id' => $p->institution_id,
                'institution' => $p->institution?->short_name ?: $p->institution?->name ?? 'Institución eliminada',
                'charge_id' => $p->institution_charge_id, 'charge' => $p->charge?->concept,
                'amount' => (float) $p->amount, 'paid_at' => $p->paid_at->toDateString(), 'method' => $p->method,
                'method_label' => InstitutionPayment::METHODS[$p->method] ?? $p->method, 'reference' => $p->reference, 'notes' => $p->notes,
                'receipt_url' => $p->receipt_path ? route('superadmin.pagos.comprobante', $p) : null,
                'registered_by' => $p->registeredBy?->full_name,
            ])->values(),
            'stats' => [
                'month' => round((float) $payments->filter(fn ($p) => $p->paid_at->isSameMonth(now()))->sum('amount'), 2),
                'year' => round((float) $payments->filter(fn ($p) => $p->paid_at->isSameYear(now()))->sum('amount'), 2),
                'pending' => round($pending->sum(fn ($c) => $c->balance()), 2),
                'overdue' => round($pending->filter(fn ($c) => $c->due_date->lt($today))->sum(fn ($c) => $c->balance()), 2),
                'debtors' => $pending->filter(fn ($c) => $c->due_date->lt($today))->pluck('institution_id')->unique()->count(),
                'mrr' => round($institutions->sum(fn ($i) => $i['billing_amount'] && $i['billing_cycle'] && $i['status'] !== 'suspendida'
                    ? $i['billing_amount'] / self::CYCLES[$i['billing_cycle']][1] : 0), 2),
            ],
            'months' => $months,
            'methods' => collect(InstitutionPayment::METHODS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
            'cycles' => collect(self::CYCLES)->map(fn ($c, $v) => ['value' => $v, 'label' => $c[0], 'months' => $c[1]])->values(),
        ]);
    }

    /** Condiciones de cobro de una institución. */
    public function updateBilling(Request $request, Institution $institution)
    {
        $data = $request->validate([
            'billing_cycle' => ['nullable', Rule::in(array_keys(self::CYCLES))],
            'billing_amount' => 'nullable|numeric|min:0|max:9999999',
            'billing_due_days' => 'required|integer|min:0|max:90',
            'billing_contact' => 'nullable|string|max:255',
        ]);
        $institution->update($data);
        AuditLog::record('updated', $institution, 'Condiciones de cobro de ' . $institution->name);

        return back()->with('success', 'Condiciones de cobro guardadas.');
    }

    public function storeCharge(Request $request)
    {
        $data = $this->validateCharge($request);
        $c = InstitutionCharge::create($data + ['status' => 'pendiente']);
        AuditLog::record('created', $c, "Cargo «{$c->concept}» a {$c->institution->name}");

        return back()->with('success', 'Cargo registrado.');
    }

    public function updateCharge(Request $request, InstitutionCharge $charge)
    {
        $data = $this->validateCharge($request, $charge);
        $charge->update($data);
        $charge->refreshStatus();

        return back()->with('success', 'Cargo actualizado.');
    }

    /** Cancelar / reactivar un cargo (no se borra para conservar el historial). */
    public function cancelCharge(InstitutionCharge $charge)
    {
        if ($charge->status === 'cancelado') {
            $charge->update(['status' => 'pendiente']);
            $charge->refreshStatus();
            return back()->with('success', 'Cargo reactivado.');
        }
        if ($charge->payments()->exists()) return back()->with('error', 'El cargo tiene pagos; elimina primero los pagos.');
        $charge->update(['status' => 'cancelado']);
        AuditLog::record('updated', $charge, "Cargo cancelado: {$charge->concept}");

        return back()->with('success', 'Cargo cancelado.');
    }

    public function destroyCharge(InstitutionCharge $charge)
    {
        if ($charge->payments()->exists()) return back()->with('error', 'El cargo tiene pagos registrados; elimínalos primero.');
        AuditLog::record('deleted', $charge, "Cargo eliminado: {$charge->concept}");
        $charge->delete();

        return back()->with('success', 'Cargo eliminado.');
    }

    /**
     * Genera el cargo del siguiente periodo para cada institución con condiciones de cobro
     * (o solo para las indicadas). Continúa donde terminó su último periodo.
     */
    public function generate(Request $request)
    {
        $data = $request->validate(['institution_ids' => 'nullable|array', 'institution_ids.*' => 'integer']);
        $created = 0;
        $insts = Institution::whereNotNull('billing_cycle')->whereNotNull('billing_amount')->where('billing_amount', '>', 0)
            ->where('status', '!=', 'suspendida')
            ->when($data['institution_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))->get();

        DB::transaction(function () use ($insts, &$created) {
            foreach ($insts as $i) {
                $last = InstitutionCharge::where('institution_id', $i->id)->where('status', '!=', 'cancelado')->whereNotNull('period_end')->max('period_end');
                $start = $last ? Carbon::parse($last)->addDay() : now()->startOfMonth();
                // Solo se adelanta un periodo: no se generan cargos de periodos que empiezan dentro de más de 15 días.
                if ($start->gt(now()->addDays(15))) continue;
                $months = self::CYCLES[$i->billing_cycle][1];
                $end = $start->copy()->addMonthsNoOverflow($months)->subDay();
                $c = InstitutionCharge::create([
                    'institution_id' => $i->id,
                    'concept' => 'Suscripción SIGUE ' . strtolower(self::CYCLES[$i->billing_cycle][0]) . ' · ' . static::periodLabel($start, $end),
                    'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
                    'amount' => $i->billing_amount, 'due_date' => $start->copy()->addDays($i->billing_due_days ?? 10)->toDateString(),
                    'status' => 'pendiente',
                ]);
                AuditLog::record('created', $c, "Cargo generado a {$i->name}");
                $created++;
            }
        });

        return back()->with($created ? 'success' : 'warning', $created
            ? "Se generaron {$created} cargo(s) del siguiente periodo."
            : 'No hay periodos por generar (revisa que las instituciones tengan ciclo e importe de cobro).');
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'institution_id' => 'required|exists:institutions,id',
            'institution_charge_id' => ['nullable', Rule::exists('institution_charges', 'id')->where('institution_id', $request->input('institution_id'))],
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'paid_at' => 'required|date|before_or_equal:today',
            'method' => ['required', Rule::in(array_keys(InstitutionPayment::METHODS))],
            'reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
            'receipt' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'extend_license' => 'nullable|boolean',
        ], ['receipt.mimes' => 'El comprobante debe ser PDF o imagen.', 'receipt.max' => 'El comprobante puede pesar máximo 5 MB.',
            'paid_at.before_or_equal' => 'La fecha de pago no puede ser futura.']);

        $p = DB::transaction(function () use ($request, $data) {
            $p = InstitutionPayment::create(collect($data)->except(['receipt', 'extend_license'])->all() + ['registered_by' => $request->user()->id]);
            if ($request->hasFile('receipt')) {
                $p->update(['receipt_path' => $request->file('receipt')->store("sigue/pagos/{$p->institution_id}", 'local')]);
            }
            $charge = $p->charge;
            $charge?->refreshStatus();
            // Renovar la licencia hasta el fin del periodo pagado
            if ($request->boolean('extend_license') && $charge?->period_end) {
                $inst = $p->institution;
                if (! $inst->license_expires_at || $inst->license_expires_at->lt($charge->period_end)) {
                    $inst->update(['license_expires_at' => $charge->period_end, 'status' => $inst->status === 'suspendida' ? 'activa' : $inst->status]);
                }
            }
            return $p;
        });
        AuditLog::record('created', $p, "Pago de \${$p->amount} de {$p->institution->name}");

        return back()->with('success', 'Pago registrado.');
    }

    public function destroyPayment(InstitutionPayment $payment)
    {
        if ($payment->receipt_path) Storage::disk('local')->delete($payment->receipt_path);
        $charge = $payment->charge;
        AuditLog::record('deleted', $payment, "Pago eliminado de {$payment->institution?->name}");
        $payment->delete();
        $charge?->refreshStatus();

        return back()->with('success', 'Pago eliminado.');
    }

    public function receipt(InstitutionPayment $payment)
    {
        abort_unless($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->response($payment->receipt_path, 'comprobante-' . $payment->id . '.' . pathinfo($payment->receipt_path, PATHINFO_EXTENSION));
    }

    private function validateCharge(Request $request, ?InstitutionCharge $charge = null): array
    {
        return $request->validate([
            'institution_id' => [$charge ? 'sometimes' : 'required', 'exists:institutions,id'],
            'concept' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'due_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ], ['period_end.after_or_equal' => 'El fin del periodo debe ser posterior al inicio.']);
    }

    public static function periodLabel(Carbon $start, Carbon $end): string
    {
        $s = $start->copy()->locale('es');
        $e = $end->copy()->locale('es');
        return $s->isSameMonth($e) ? ucfirst($s->isoFormat('MMMM YYYY')) : ucfirst($s->isoFormat('MMM YYYY')) . ' – ' . $e->isoFormat('MMM YYYY');
    }
}
