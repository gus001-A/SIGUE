@extends('pdf.layout', ['institution' => $group->institution])

@section('title', 'Boletas de calificaciones · ' . $group->label)

@section('styles')
    <style>
        .page { page-break-after: always; }
        .page.last { page-break-after: auto; }
        .alum { width: 100%; margin-bottom: 10px; }
        .alum td { padding: 3px 8px 3px 0; font-size: 10px; }
        table.grid th, table.grid td { font-size: 10px; padding: 6px; }
        .ok { color: #1f7a34; font-weight: bold; } .bad { color: #c81e24; font-weight: bold; } .pend { color: #94a3b8; }
        .prom td { background: #eaf4fc !important; font-weight: bold; color: #0b3f6e; }
        .firmas { width: 100%; margin-top: 60px; }
        .firmas td { width: 50%; text-align: center; font-size: 9.5px; color: #475569; }
        .firmas span { display: inline-block; width: 70%; border-top: 1px solid #94a3b8; padding-top: 4px; }
    </style>
@endsection

@section('content')
    @php $fmt = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.'); @endphp
    @foreach ($students as $s)
        <div class="page {{ $loop->last ? 'last' : '' }}">
            <h1>Boleta de calificaciones</h1>
            <h2>Ciclo escolar {{ $group->schoolYear?->name }} · {{ $group->grade?->name }} {{ $group->grade?->level }} · Grupo {{ $group->label }}</h2>
            <table class="alum box">
                <tr>
                    <td><b>Alumno:</b> {{ $s->listName() }}</td>
                    <td><b>Matrícula:</b> {{ $s->enrollment_number }}</td>
                    <td><b>CURP:</b> {{ $s->curp ?? '—' }}</td>
                </tr>
                <tr>
                    <td><b>Tutor de grupo:</b> {{ $group->tutor?->full_name ?? '—' }}</td>
                    <td><b>Faltas en el ciclo:</b> {{ $faltas[$s->id] ?? 0 }}</td>
                    <td><b>Mínima aprobatoria:</b> {{ $passing }}</td>
                </tr>
            </table>
            <table class="grid">
                <thead>
                    <tr>
                        <th>Asignatura</th>
                        @foreach ($periods as $p)<th class="center">{{ $p->name }}</th>@endforeach
                        <th class="center">Promedio</th>
                    </tr>
                </thead>
                <tbody>
                    @php $promedios = []; @endphp
                    @foreach ($classes as $c)
                        @php
                            $vals = collect($periods)->map(fn ($p) => $grades[$c->id][$p->id][$s->id]['v'] ?? null)->filter(fn ($v) => $v !== null);
                            $prom = $vals->count() ? round($vals->avg(), 1) : null;
                            if ($prom !== null) $promedios[] = $prom;
                        @endphp
                        <tr>
                            <td>{{ $c->subject?->name }}<br><span class="muted" style="font-size: 8.5px">{{ $c->teacher?->full_name }}</span></td>
                            @foreach ($periods as $p)
                                @php $g = $grades[$c->id][$p->id][$s->id] ?? ['v' => null, 'pub' => false]; @endphp
                                <td class="center {{ $g['v'] === null ? 'pend' : ($g['v'] >= $passing ? 'ok' : 'bad') }}">{{ $fmt($g['v']) }}{{ $g['v'] !== null && ! $g['pub'] ? '*' : '' }}</td>
                            @endforeach
                            <td class="center {{ $prom === null ? 'pend' : ($prom >= $passing ? 'ok' : 'bad') }}">{{ $fmt($prom) }}</td>
                        </tr>
                    @endforeach
                    <tr class="prom">
                        <td>Promedio general</td>
                        @foreach ($periods as $p)
                            @php $pv = collect($classes)->map(fn ($c) => $grades[$c->id][$p->id][$s->id]['v'] ?? null)->filter(fn ($v) => $v !== null); @endphp
                            <td class="center">{{ $pv->count() ? $fmt(round($pv->avg(), 1)) : '—' }}</td>
                        @endforeach
                        <td class="center">{{ count($promedios) ? $fmt(round(array_sum($promedios) / count($promedios), 1)) : '—' }}</td>
                    </tr>
                </tbody>
            </table>
            <p class="muted" style="font-size: 8.5px; margin-top: 6px">— Sin calificación publicada. * Calificación calculada, aún no publicada por el docente.</p>
            <table class="firmas">
                <tr><td><span>Docente / Tutor de grupo</span></td><td><span>Firma del padre, madre o tutor</span></td></tr>
            </table>
        </div>
    @endforeach
@endsection
