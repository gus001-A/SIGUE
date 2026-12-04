@extends('pdf.layout', ['institution' => $class->group->institution])

@section('title', $titulo)

@section('styles')
    <style>
        .pod { width: 100%; margin: 4px 0 14px; }
        .pod td { width: 33%; text-align: center; vertical-align: bottom; padding: 0 6px; }
        .pod .card { border-radius: 8px; padding: 8px 6px; color: #fff; }
        .pod .n { font-size: 20px; font-weight: bold; }
        .pod .nm { font-size: 10px; font-weight: bold; }
        .pod .g { font-size: 14px; font-weight: bold; }
        .pos { width: 34px; text-align: center; font-weight: bold; }
        .ok { color: #1f7a34; font-weight: bold; } .bad { color: #c81e24; font-weight: bold; }
    </style>
@endsection

@section('content')
    <h1>{{ $titulo }}</h1>
    <h2>Docente: {{ $class->teacher?->full_name ?? '—' }} · De la calificación más alta a la más baja · Mínima aprobatoria {{ $passing }}</h2>

    @php
        $top = $list->filter(fn ($r) => $r['pos'] !== null)->take(3)->values();
        $colors = ['#d4a90b', '#94a3b8', '#b8733a'];
        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
    @endphp
    @if ($top->count())
        <table class="pod">
            <tr>
                @foreach ([1, 0, 2] as $k)
                    <td>
                        @if (isset($top[$k]))
                            <div class="card" style="background: {{ $colors[$k] }}; {{ $k === 0 ? 'padding-top: 18px' : '' }}">
                                <div class="n">{{ $top[$k]['pos'] }}°</div>
                                <div class="nm">{{ $top[$k]['name'] }}</div>
                                <div class="g">{{ $fmt($top[$k]['grade']) }}</div>
                            </div>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="grid">
        <thead>
            <tr><th class="center">Lugar</th><th>Matrícula</th><th>Alumno</th><th class="center">Calificación</th><th class="center">Entrega de trabajos</th><th class="center">Asistencia</th></tr>
        </thead>
        <tbody>
            @foreach ($list as $r)
                <tr>
                    <td class="pos">{{ $r['pos'] ? $r['pos'] . '°' : '—' }}</td>
                    <td>{{ $r['enrollment_number'] }}</td>
                    <td>{{ $r['name'] }}</td>
                    <td class="center {{ $r['grade'] === null ? '' : ($r['grade'] >= $passing ? 'ok' : 'bad') }}">
                        {{ $r['grade'] === null ? 'Sin calificar' : $fmt($r['grade']) }}{{ $r['grade'] !== null && ! $r['published'] ? ' *' : '' }}
                    </td>
                    <td class="center">{{ $r['delivery'] === null ? '—' : $r['delivery'] . '%' }}</td>
                    <td class="center">{{ $r['attendance'] === null ? '—' : $r['attendance'] . '%' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="muted" style="margin-top: 8px; font-size: 8.5px">* Calificación calculada (aún no publicada). En empate de calificación se ordena por entrega de trabajos.</p>
@endsection
