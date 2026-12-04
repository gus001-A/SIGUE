@extends('pdf.layout', ['institution' => $class->group->institution])

@section('title', 'Reporte de ' . $alumno->full_name)

@section('styles')
    <style>
        .sec { margin: 16px 0 6px; font-size: 12px; font-weight: bold; color: #0b3f6e; border-bottom: 2px solid #1d7fc9; padding-bottom: 3px; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 4px; }
        .kpis td { border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; padding: 7px 4px; width: 20%; }
        .kpis b { display: block; font-size: 16px; color: #0b3f6e; }
        .kpis small { font-size: 8px; color: #64748b; text-transform: uppercase; }
        .ok { color: #1f7a34; } .bad { color: #c81e24; } .warn { color: #b35f00; } .blue { color: #0f5a99; }
        .tag { font-size: 8px; font-weight: bold; padding: 1px 6px; border-radius: 8px; }
        .t-ok { background: #e3f5e8; color: #1f7a34; } .t-bad { background: #fdeaea; color: #c81e24; } .t-warn { background: #fff1dc; color: #a35600; } .t-blue { background: #eaf4fc; color: #0f5a99; }
        .per { border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; page-break-inside: avoid; }
        .per h3 { margin: 0 0 6px; font-size: 11px; color: #0b3f6e; }
        .per h3 span { float: right; font-size: 13px; }
        .muted { color: #64748b; }
        .datos td { padding: 2px 14px 2px 0; font-size: 10px; }
    </style>
@endsection

@section('content')
    @php
        $n = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $col = fn ($v) => $v === null ? '' : ($v >= $passing ? 'ok' : 'bad');
        $porc = $totalClases ? round((($conteo['presente'] ?? 0) + ($conteo['justificada'] ?? 0) + ($conteo['retardo'] ?? 0) * 0.5) / $totalClases * 100) : null;
        $ESTADO = ['calificada' => ['Calificada', 't-ok'], 'calificada_directa' => ['Calificación directa', 't-blue'], 'entregada' => ['Entregada · por calificar', 't-blue'],
            'no_entregada' => ['No entregó', 't-bad'], 'pendiente' => ['Pendiente', 't-warn']];
    @endphp

    <h1>Reporte del alumno · {{ $class->subject?->name }}</h1>
    <table class="datos" style="margin-bottom: 8px">
        <tr>
            <td><b>Alumno:</b> {{ $alumno->full_name }}</td>
            <td><b>Matrícula:</b> {{ $alumno->enrollment_number ?? '—' }}</td>
            <td><b>Grupo:</b> {{ $class->group?->label }}</td>
        </tr>
        <tr>
            <td><b>Docente:</b> {{ $class->teacher?->full_name ?? '—' }}</td>
            <td colspan="2"><b>Fecha del reporte:</b> {{ now()->format('d/m/Y') }}</td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td><b class="{{ $col($promedio) }}">{{ $n($promedio) }}</b><small>Promedio final</small></td>
            <td><b>{{ $resumen['entregados'] }}/{{ $resumen['total'] }}</b><small>Trabajos entregados</small></td>
            <td><b class="{{ $resumen['no_entregados'] ? 'bad' : '' }}">{{ $resumen['no_entregados'] }}</b><small>No entregados</small></td>
            <td><b class="{{ $porc !== null && $porc < 80 ? 'bad' : 'ok' }}">{{ $porc !== null ? $porc . '%' : '—' }}</b><small>Asistencia</small></td>
            <td><b class="{{ $incidencias->count() ? 'warn' : '' }}">{{ $incidencias->count() }}</b><small>Incidencias</small></td>
        </tr>
    </table>

    {{-- ================= Calificaciones ================= --}}
    <div class="sec">Calificaciones por periodo</div>
    @forelse ($periodos as $p)
        @php $cal = $p['final'] ?? $p['computed']; @endphp
        <div class="per">
            <h3>{{ $p['periodo']->name }}
                <span class="{{ $col($cal) }}">{{ $n($cal) }}
                    <small class="muted" style="font-size: 8px">{{ $p['final'] !== null ? '(final)' : ($p['computed'] !== null ? '(parcial)' : '') }}</small></span>
            </h3>
            @if (count($p['criteria']))
                <table class="grid">
                    <thead><tr><th>Criterio</th><th class="center">Peso</th><th class="center">Calificación</th><th class="center">Aporta</th><th>Se forma con</th></tr></thead>
                    <tbody>
                        @foreach ($p['criteria'] as $c)
                            <tr>
                                <td>{{ $c['name'] }}</td>
                                <td class="center">{{ $n($c['weight']) }}%</td>
                                <td class="center {{ $col($c['score']) }}">{{ $n($c['score']) }}</td>
                                <td class="center">{{ $n($c['contribution']) }}</td>
                                <td class="muted">
                                    @if ($c['source'] === 'tareas'){{ count($c['items']) }} trabajo(s)
                                    @elseif ($c['source'] === 'examenes'){{ count($c['items']) }} examen(es)
                                    @elseif ($c['source'] === 'asistencia'){{ $c['attendance']['total'] ?? 0 }} clases ({{ $c['attendance']['falta'] ?? 0 }} faltas)
                                    @else Captura del docente @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="muted" style="margin: 0">Sin criterios de evaluación definidos.</p>
            @endif
        </div>
    @empty
        <p class="muted">No hay periodos de evaluación en el ciclo.</p>
    @endforelse

    {{-- ================= Trabajos ================= --}}
    @php
        $resTxt = $resumen['entregados'] . ' entregados · ' . $resumen['no_entregados'] . ' no entregados'
            . ($resumen['tarde'] ? ' · ' . $resumen['tarde'] . ' con retraso' : '') . ($resumen['pendientes'] ? ' · ' . $resumen['pendientes'] . ' pendientes' : '');
    @endphp
    <div class="sec">Tareas y trabajos ({{ $resTxt }})</div>
    @if ($trabajos->count())
        <table class="grid">
            <thead><tr><th>Trabajo</th><th>Tipo</th><th>Periodo</th><th>Fecha límite</th><th>Entregado</th><th class="center">Puntos</th><th>Estado</th></tr></thead>
            <tbody>
                @foreach ($trabajos as $t)
                    <tr>
                        <td>{{ $t['titulo'] }}</td>
                        <td>{{ $t['tipo'] }}</td>
                        <td>{{ $t['periodo'] ?? '—' }}</td>
                        <td>{{ $t['fecha'] ?? 'Sin fecha' }}</td>
                        <td>{{ $t['entregado'] ?? '—' }} @if ($t['tarde'])<span class="tag t-warn">tarde</span>@endif</td>
                        <td class="center">{{ $t['puntos'] !== null ? $n($t['puntos']) . '/' . $n($t['max']) : '—' }}</td>
                        <td><span class="tag {{ $ESTADO[$t['estado']][1] }}">{{ $ESTADO[$t['estado']][0] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">No hay trabajos publicados en la clase.</p>
    @endif

    {{-- ================= Asistencias ================= --}}
    <div class="sec">Asistencias ({{ $totalClases }} clases registradas{{ $porc !== null ? ' · ' . $porc . '% de asistencia' : '' }})</div>
    <table class="kpis">
        <tr>
            <td><b class="ok">{{ $conteo['presente'] ?? 0 }}</b><small>Asistencias</small></td>
            <td><b class="warn">{{ $conteo['retardo'] ?? 0 }}</b><small>Retardos</small></td>
            <td><b class="blue">{{ $conteo['justificada'] ?? 0 }}</b><small>Justificadas</small></td>
            <td><b class="bad">{{ $conteo['falta'] ?? 0 }}</b><small>Faltas</small></td>
            <td><b>{{ $totalClases }}</b><small>Total</small></td>
        </tr>
    </table>
    @if ($porMes->count())
        <table class="grid" style="margin-top: 6px">
            <thead><tr><th>Mes</th><th class="center">Asistencias</th><th class="center">Retardos</th><th class="center">Justificadas</th><th class="center">Faltas</th><th class="center">Total</th></tr></thead>
            <tbody>
                @foreach ($porMes as $m)
                    <tr><td>{{ $m['mes'] }}</td><td class="center">{{ $m['presente'] }}</td><td class="center">{{ $m['retardo'] }}</td><td class="center">{{ $m['justificada'] }}</td>
                        <td class="center {{ $m['falta'] ? 'bad' : '' }}">{{ $m['falta'] }}</td><td class="center">{{ $m['total'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
    @if ($faltas->count())
        <p style="margin: 8px 0 4px" class="strong">Detalle de faltas, retardos y justificadas</p>
        <table class="grid">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Nota</th></tr></thead>
            <tbody>
                @foreach ($faltas as $f)
                    @php $tipo = ['falta' => ['Falta', 't-bad'], 'retardo' => ['Retardo', 't-warn'], 'justificada' => ['Justificada', 't-blue']][$f->status]; @endphp
                    <tr><td>{{ $f->date->isoFormat('ddd D [de] MMM YYYY') }}</td><td><span class="tag {{ $tipo[1] }}">{{ $tipo[0] }}</span></td><td class="muted">{{ $f->notes ?? $f->note ?? '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ================= Incidencias ================= --}}
    <div class="sec">Incidencias ({{ $incidencias->count() }})</div>
    @if ($incidencias->count())
        <table class="grid">
            <thead><tr><th>Fecha</th><th>Categoría</th><th>Descripción</th><th>Seguimiento</th><th>Estado</th></tr></thead>
            <tbody>
                @foreach ($incidencias as $i)
                    <tr>
                        <td>{{ $i->date?->format('d/m/Y') }}</td>
                        <td><span class="tag {{ $i->isPositive() ? 't-ok' : 't-bad' }}">{{ \App\Models\Incident::CATEGORIES[$i->category] ?? $i->category }}</span></td>
                        <td>{{ $i->description }}</td>
                        <td class="muted">{{ $i->follow_up ?? '—' }}</td>
                        <td>{{ \App\Models\Incident::STATUSES[$i->status] ?? $i->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Sin incidencias registradas.</p>
    @endif
@endsection
