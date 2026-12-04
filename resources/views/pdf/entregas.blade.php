@extends('pdf.layout', ['institution' => $class->group->institution])

@section('title', $titulo)

@section('styles')
    <style>
        table.grid th { font-size: 8px; vertical-align: bottom; }
        table.grid td { font-size: 8.5px; }
        .ok { color: #1f7a34; } .late { color: #b35f00; } .no { color: #c81e24; font-weight: bold; } .pe { color: #94a3b8; }
        .resumen td { padding: 4px 10px 4px 0; font-size: 9.5px; }
        .leyenda { margin-top: 10px; font-size: 8.5px; color: #64748b; }
    </style>
@endsection

@section('content')
    <h1>{{ $titulo }}</h1>
    <h2>Docente: {{ $class->teacher?->full_name ?? '—' }} · Grupo {{ $class->group?->label }} · {{ $total }} alumnos · {{ count($assignments) }} trabajos</h2>

    @php
        $nA = count($assignments);
        $pct = collect($rows)->map(fn ($r) => $r[count($r) - 1])->filter(fn ($v) => $v !== '—')->map(fn ($v) => (int) $v);
    @endphp
    <table class="resumen" style="margin-bottom: 10px">
        <tr>
            <td><b>Entrega promedio del grupo:</b> {{ $pct->count() ? round($pct->avg()) . '%' : '—' }}</td>
            <td><b>Alumnos con todo entregado:</b> {{ $pct->filter(fn ($v) => $v === 100)->count() }}</td>
            <td><b>Con menos de 60%:</b> {{ $pct->filter(fn ($v) => $v < 60)->count() }}</td>
        </tr>
    </table>

    @if (! $nA)
        <p class="muted">No hay trabajos publicados en este periodo.</p>
    @else
        <table class="grid">
            <thead>
                <tr>
                    @foreach ($headings as $i => $h)
                        <th class="{{ $i > 2 ? 'center' : '' }}" style="{{ $i > 2 && $i < 3 + $nA ? 'background:#f3effc;color:#5b3bb3' : '' }}">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        @foreach ($r as $i => $v)
                            @php $cls = $i > 2 && $i < 3 + $nA ? match ($v) { 'Entregó' => 'ok', 'Tarde' => 'late', 'No entregó' => 'no', default => 'pe' } : ''; @endphp
                            <td class="{{ $i > 2 ? 'center' : '' }} {{ $cls }}">{{ $v }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3" class="strong">Entregaron</td>
                    @foreach ($assignments as $a)
                        <td class="center strong">{{ $porTrabajo[$a->id] ?? 0 }}/{{ $total }}</td>
                    @endforeach
                    <td colspan="4"></td>
                </tr>
            </tbody>
        </table>
        <div class="leyenda">Entregó: a tiempo · Tarde: después de la fecha límite · No entregó: venció sin entrega · Pendiente: aún no vence. El % de entrega considera solo trabajos vencidos o entregados.</div>
    @endif
@endsection
