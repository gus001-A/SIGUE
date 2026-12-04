@extends('pdf.layout', ['institution' => $class->group->institution])

@section('title', $titulo)

@section('styles')
    <style>
        table.grid th { font-size: 8px; vertical-align: bottom; }
        table.grid td { font-size: 8.5px; }
        .final { font-weight: bold; text-align: center; }
        .ok { color: #1f7a34; } .bad { color: #c81e24; } .ne { color: #c81e24; } .pc { color: #b35f00; }
        .leyenda { margin-top: 10px; font-size: 8.5px; color: #64748b; }
        .resumen td { padding: 4px 10px 4px 0; font-size: 9.5px; }
    </style>
@endsection

@section('content')
    <h1>{{ $titulo }}</h1>
    <h2>Docente: {{ $class->teacher?->full_name ?? '—' }} · Grupo {{ $class->group?->label }} · {{ count($rows) }} alumnos</h2>

    @php
        $califs = collect($rows)->map(fn ($r) => $r[count($r) - 2])->filter(fn ($v) => is_numeric($v));
        $nA = count($assignments); $nC = count($criteria);
    @endphp
    <table class="resumen" style="margin-bottom: 10px">
        <tr>
            <td><b>Promedio del grupo:</b> {{ $califs->count() ? number_format($califs->avg(), 1) : '—' }}</td>
            <td><b>Aprobados:</b> {{ $califs->filter(fn ($v) => $v >= $passing)->count() }}</td>
            <td><b>En riesgo:</b> {{ $califs->filter(fn ($v) => $v < $passing)->count() }}</td>
            <td><b>Mínima aprobatoria:</b> {{ $passing }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                @foreach ($headings as $i => $h)
                    <th class="{{ $i > 2 ? 'center' : '' }}" style="{{ $i > 2 && $i < 3 + $nA ? 'background:#f3effc;color:#5b3bb3' : ($i >= 3 + $nA && $i < 3 + $nA + $nC ? 'background:#fff4e3;color:#a35600' : '') }}">{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    @foreach ($r as $i => $v)
                        @php
                            $esFinal = $i === count($r) - 2;
                            $cls = $esFinal ? ('final ' . (is_numeric($v) ? ($v >= $passing ? 'ok' : 'bad') : '')) : ($i > 2 ? 'center' : '');
                            if ($v === 'No entregó') $cls .= ' ne';
                            if ($v === 'Por calificar' || $v === 'Parcial') $cls .= ' pc';
                        @endphp
                        <td class="{{ $cls }}">{{ $v }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="leyenda">
        @if (! empty($leyenda)) {{ $leyenda }} @else
        Trabajos: puntos obtenidos sobre el máximo de cada uno · «No entregó»: venció sin entrega · «Por calificar»: entregado sin calificación.
        Criterios en escala de 10. «Parcial» es el cálculo con lo capturado; «Final publicada» es la que el docente publicó al cerrar el periodo.
        @endif
    </p>
@endsection
