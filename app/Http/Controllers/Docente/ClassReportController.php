<?php

namespace App\Http\Controllers\Docente;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\GroupSubject;
use App\Models\Incident;
use App\Models\Period;
use App\Models\Submission;
use App\Services\GradeCalculator;
use App\Support\Access;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Reportes de una clase para el docente:
 *  - Calificaciones del grupo (PDF o Excel): por alumno, cada trabajo del periodo, los criterios de
 *    evaluación y la calificación del periodo.
 *  - Reporte individual del alumno (PDF): calificaciones por periodo con su desglose, tareas entregadas
 *    y no entregadas, asistencias e incidencias.
 */
class ClassReportController extends Controller
{
    public function calificaciones(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $class->load(['group.institution', 'subject', 'teacher']);
        $period = $this->periodo($request, $class);
        $students = $class->group->students()->get();

        // Trabajos publicados del periodo (o ligados a un criterio del periodo)
        $calc = $period ? new GradeCalculator($class, $period) : null;
        $criteria = $calc?->criteria() ?? collect();
        $assignments = Assignment::where('group_subject_id', $class->id)->where('is_published', true)
            ->when($period, fn ($q) => $q->where(fn ($w) => $w->where('period_id', $period->id)->orWhereIn('evaluation_criterion_id', $criteria->pluck('id'))))
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id')->get();
        $subs = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get()->groupBy('student_id');
        $matrix = $calc ? $calc->matrix($students->pluck('id')->all()) : [];

        $headings = ['#', 'Matrícula', 'Alumno'];
        foreach ($assignments as $a) $headings[] = Str::limit($a->title, 40) . ' (/' . $this->n($a->max_score) . ')';
        foreach ($criteria as $c) $headings[] = $c->name . ' ' . $this->n($c->weight) . '%';
        $headings[] = 'Calificación';
        $headings[] = 'Estado';

        $rows = $students->values()->map(function ($s, $i) use ($assignments, $subs, $criteria, $matrix) {
            $mine = ($subs[$s->id] ?? collect())->keyBy('assignment_id');
            $row = [$i + 1, $s->enrollment_number, $s->listName()];
            foreach ($assignments as $a) {
                $sub = $mine->get($a->id);
                $row[] = $sub?->score !== null ? $this->n($sub->score)
                    : ($sub?->submitted_at ? 'Por calificar' : ($a->due_at?->isPast() ? 'No entregó' : '—'));
            }
            $m = $matrix[$s->id] ?? null;
            foreach ($criteria as $c) $row[] = isset($m['criteria'][$c->id]) && $m['criteria'][$c->id] !== null ? $this->n($m['criteria'][$c->id]) : '—';
            $final = $m['published'] ?? null;
            $row[] = $final !== null ? $this->n($final) : (($m['computed'] ?? null) !== null ? $this->n($m['computed']) : '—');
            $row[] = $final !== null ? 'Final publicada' : (($m['computed'] ?? null) !== null ? 'Parcial' : 'Sin calificar');
            return $row;
        })->all();

        $nombre = Str::slug("calificaciones {$class->subject?->name} {$class->group?->label} " . ($period?->name ?? ''));
        $titulo = 'Calificaciones · ' . $class->subject?->name . ' · ' . $class->group?->label . ($period ? ' · ' . $period->name : '');

        if ($request->query('formato') === 'xlsx') {
            return Excel::download(new ArrayExport($headings, $rows, 'Calificaciones'), "{$nombre}.xlsx");
        }

        $passing = (float) ($class->group->institution?->settings['passing_score'] ?? 6);
        return Pdf::loadView('pdf.calificaciones-clase', compact('class', 'period', 'headings', 'rows', 'assignments', 'criteria', 'titulo', 'passing'))
            ->setPaper('letter', count($headings) > 9 ? 'landscape' : 'portrait')->{request()->boolean('ver') ? 'stream' : 'download'}("{$nombre}.pdf");
    }

    public function alumno(Request $request, GroupSubject $class, int $student)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $class->load(['group.institution', 'group.grade', 'subject', 'teacher']);
        $s = $class->group->students()->where('students.id', $student)->firstOrFail();
        $periods = Period::where('school_year_id', $class->group->school_year_id)->orderBy('order')->get();
        $passing = (float) ($class->group->institution?->settings['passing_score'] ?? 6);

        // Calificaciones por periodo (con su desglose)
        $periodos = $periods->map(fn ($p) => ['periodo' => $p] + (new GradeCalculator($class, $p))->breakdown($s->id));
        $finales = $periodos->pluck('final')->filter(fn ($v) => $v !== null);

        // Trabajos: entregados y no entregados
        $assignments = Assignment::with('period:id,name')->where('group_subject_id', $class->id)->where('is_published', true)
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->get();
        $subs = Submission::where('student_id', $s->id)->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id');
        $trabajos = $assignments->map(function ($a) use ($subs) {
            $sub = $subs->get($a->id);
            $estado = match (true) {
                $sub?->score !== null && (bool) $sub?->submitted_at => 'calificada',
                $sub?->score !== null => 'calificada_directa',
                (bool) $sub?->submitted_at => 'entregada',
                (bool) $a->due_at?->isPast() => 'no_entregada',
                default => 'pendiente',
            };
            return [
                'titulo' => $a->title, 'tipo' => Assignment::TYPES[$a->type] ?? $a->type, 'periodo' => $a->period?->name,
                'fecha' => $a->due_at?->format('d/m/Y H:i'), 'entregado' => $sub?->submitted_at?->format('d/m/Y H:i'),
                'tarde' => $sub?->submitted_at && $a->due_at && $sub->submitted_at->gt($a->due_at),
                'puntos' => $sub?->score, 'max' => $a->max_score, 'estado' => $estado,
            ];
        });
        $resumen = [
            'total' => $trabajos->count(),
            'entregados' => $trabajos->whereIn('estado', ['calificada', 'entregada'])->count(),
            'tarde' => $trabajos->where('tarde', true)->count(),
            'no_entregados' => $trabajos->where('estado', 'no_entregada')->count(),
            'pendientes' => $trabajos->where('estado', 'pendiente')->count(),
        ];

        // Asistencias de la clase
        $asistencias = Attendance::where('group_subject_id', $class->id)->where('student_id', $s->id)->orderBy('date')->get();
        $conteo = $asistencias->countBy('status');
        $porMes = $asistencias->groupBy(fn ($a) => $a->date->format('Y-m'))->map(fn ($l, $mes) => [
            'mes' => ucfirst(\Carbon\Carbon::createFromFormat('Y-m', $mes)->isoFormat('MMMM YYYY')),
            'presente' => $l->where('status', 'presente')->count(), 'retardo' => $l->where('status', 'retardo')->count(),
            'justificada' => $l->where('status', 'justificada')->count(), 'falta' => $l->where('status', 'falta')->count(), 'total' => $l->count(),
        ])->values();
        $faltas = $asistencias->whereIn('status', ['falta', 'retardo', 'justificada'])->values();

        // Incidencias (de esta clase o generales del alumno)
        $incidencias = Incident::where('student_id', $s->id)->where(fn ($q) => $q->where('group_subject_id', $class->id)->orWhereNull('group_subject_id'))
            ->orderByDesc('date')->get();

        $nombre = Str::slug("reporte {$s->listName()} {$class->subject?->name}");
        return Pdf::loadView('pdf.reporte-alumno', [
            'class' => $class, 'alumno' => $s, 'periodos' => $periodos, 'promedio' => $finales->isNotEmpty() ? round($finales->avg(), 2) : null,
            'trabajos' => $trabajos, 'resumen' => $resumen, 'conteo' => $conteo, 'porMes' => $porMes, 'faltas' => $faltas,
            'totalClases' => $asistencias->count(), 'incidencias' => $incidencias, 'passing' => $passing,
        ])->setPaper('letter')->{request()->boolean('ver') ? 'stream' : 'download'}("{$nombre}.pdf");
    }

    /**
     * Concentrado anual de la materia: la calificación de cada periodo (final publicada o, si aún no,
     * la calculada) y el promedio final de la asignatura. Solo de esta clase, no de las demás materias.
     */
    public function anual(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $class->load(['group.institution', 'subject', 'teacher']);
        $students = $class->group->students()->get();
        $periods = Period::where('school_year_id', $class->group->school_year_id)->orderBy('order')->get();
        // Periodos elegidos (?periodos=1,3); si no vienen, todos los del ciclo
        if ($request->filled('periodos')) {
            $want = array_map('intval', explode(',', (string) $request->query('periodos')));
            $periods = $periods->whereIn('id', $want)->values();
            abort_if($periods->isEmpty(), 404);
        }
        $passing = (float) ($class->group->institution?->settings['passing_score'] ?? 6);
        $ids = $students->pluck('id')->all();
        $matrices = $periods->mapWithKeys(fn ($p) => [$p->id => (new GradeCalculator($class, $p))->matrix($ids)]);

        $headings = array_merge(['#', 'Matrícula', 'Alumno'], $periods->map(fn ($p) => $p->name)->all(), ['Promedio final', 'Estado']);
        $rows = $students->values()->map(function ($s, $i) use ($periods, $matrices, $passing) {
            $row = [$i + 1, $s->enrollment_number, $s->listName()];
            $vals = [];
            foreach ($periods as $p) {
                $m = $matrices[$p->id][$s->id] ?? [];
                $v = $m['published'] ?? $m['computed'] ?? null;
                $row[] = $v !== null ? $this->n(round((float) $v, 1)) . (($m['published'] ?? null) === null ? '*' : '') : '—';
                if ($v !== null) $vals[] = (float) $v;
            }
            $avg = $vals ? round(array_sum($vals) / count($vals), 1) : null;
            $row[] = $avg !== null ? $this->n($avg) : '—';
            $row[] = $avg === null ? 'Sin calificar' : ($avg >= $passing ? 'Aprobado' : 'Reprobado');
            return $row;
        })->all();

        $todos = ! $request->filled('periodos');
        $nombre = Str::slug("concentrado {$class->subject?->name} {$class->group?->label}" . ($todos ? ' anual' : ' ' . $periods->pluck('name')->implode(' ')));
        $titulo = ($todos ? 'Concentrado anual' : 'Concentrado · ' . $periods->pluck('name')->implode(', ')) . ' · ' . $class->subject?->name . ' · ' . $class->group?->label;
        if ($request->query('formato') === 'xlsx') {
            return Excel::download(new ArrayExport($headings, $rows, 'Concentrado anual'), "{$nombre}.xlsx");
        }
        $leyenda = 'Calificación de cada periodo en escala de 10. * Calculada con lo capturado, aún no publicada. Promedio final: promedio de los periodos con calificación.';

        return Pdf::loadView('pdf.calificaciones-clase', ['class' => $class, 'period' => null, 'headings' => $headings, 'rows' => $rows,
            'assignments' => [], 'criteria' => $periods, 'titulo' => $titulo, 'passing' => $passing, 'leyenda' => $leyenda])
            ->setPaper('letter', $periods->count() > 5 ? 'landscape' : 'portrait')->{$request->boolean('ver') ? 'stream' : 'download'}("{$nombre}.pdf");
    }

    /** Opciones para la ventana de reportes: periodos del ciclo y el actual. */
    public function opciones(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $periods = Period::where('school_year_id', $class->group->school_year_id)->orderBy('order')->get();
        return response()->json([
            'periods' => $periods->map(fn ($p) => ['value' => $p->id, 'label' => $p->name,
                'from' => $p->starts_on?->toDateString(), 'to' => $p->ends_on?->toDateString()])->values(),
            'current' => $this->periodo($request, $class)?->id,
        ]);
    }

    /**
     * Entregas del periodo (PDF o Excel): por alumno, el estado de cada trabajo
     * (entregó, tarde, no entregó, pendiente) y su porcentaje de entrega.
     */
    public function entregas(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $class->load(['group.institution', 'subject', 'teacher']);
        $period = $this->periodo($request, $class);
        $students = $class->group->students()->get();
        $assignments = Assignment::where('group_subject_id', $class->id)->where('is_published', true)
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id')->get();
        $subs = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get()->groupBy('student_id');

        $headings = ['#', 'Matrícula', 'Alumno'];
        foreach ($assignments as $a) $headings[] = Str::limit($a->title, 40) . ($a->due_at ? ' (' . $a->due_at->format('d/m') . ')' : '');
        array_push($headings, 'Entregadas', 'Tarde', 'No entregó', '% entrega');

        $porTrabajo = $assignments->mapWithKeys(fn ($a) => [$a->id => 0])->all();
        $rows = [];
        foreach ($students->values() as $i => $s) {
            $mine = ($subs[$s->id] ?? collect())->keyBy('assignment_id');
            $row = [$i + 1, $s->enrollment_number, $s->listName()];
            $ent = $tarde = $no = $vencidas = 0;
            foreach ($assignments as $a) {
                $sub = $mine->get($a->id);
                $hecha = $sub?->submitted_at || $sub?->score !== null;
                if ($hecha) {
                    $ent++;
                    $porTrabajo[$a->id]++;
                    $late = $sub?->submitted_at && $a->due_at && $sub->submitted_at->gt($a->due_at);
                    if ($late) $tarde++;
                    $row[] = $late ? 'Tarde' : 'Entregó';
                } elseif ($a->due_at?->isPast()) {
                    $no++;
                    $row[] = 'No entregó';
                } else {
                    $row[] = 'Pendiente';
                }
                if ($hecha || $a->due_at?->isPast()) $vencidas++;
            }
            array_push($row, $ent, $tarde, $no, $vencidas ? round($ent / $vencidas * 100) . '%' : '—');
            $rows[] = $row;
        }

        $nombre = Str::slug("entregas {$class->subject?->name} {$class->group?->label} " . ($period?->name ?? ''));
        $titulo = 'Entregas · ' . $class->subject?->name . ' · ' . $class->group?->label . ($period ? ' · ' . $period->name : '');
        if ($request->query('formato') === 'xlsx') {
            return Excel::download(new ArrayExport($headings, $rows, 'Entregas'), "{$nombre}.xlsx");
        }
        $total = $students->count();
        return Pdf::loadView('pdf.entregas', compact('class', 'period', 'headings', 'rows', 'assignments', 'titulo', 'porTrabajo', 'total'))
            ->setPaper('letter', count($headings) > 9 ? 'landscape' : 'portrait')->{request()->boolean('ver') ? 'stream' : 'download'}("{$nombre}.pdf");
    }

    /**
     * Top de alumnos del periodo: de la calificación más alta a la más baja
     * (calificación publicada o, si aún no se publica, la calculada), con su entrega y asistencia.
     */
    public function ranking(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $class->load(['group.institution', 'subject', 'teacher']);
        $period = $this->periodo($request, $class);
        abort_unless($period, 422, 'El ciclo no tiene periodos de evaluación.');
        $students = $class->group->students()->get();
        $matrix = (new GradeCalculator($class, $period))->matrix($students->pluck('id')->all());
        $passing = (float) ($class->group->institution?->settings['passing_score'] ?? 6);

        $assignments = Assignment::where('group_subject_id', $class->id)->where('is_published', true)->where('period_id', $period->id)->get();
        $subs = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get()->groupBy('student_id');
        $att = Attendance::where('group_subject_id', $class->id)
            ->when($period->starts_on && $period->ends_on, fn ($q) => $q->whereBetween('date', [$period->starts_on->toDateString(), $period->ends_on->toDateString()]))
            ->get()->groupBy('student_id');

        $list = $students->map(function ($s) use ($matrix, $assignments, $subs, $att) {
            $m = $matrix[$s->id] ?? [];
            $grade = $m['published'] ?? $m['computed'] ?? null;
            $mine = ($subs[$s->id] ?? collect())->keyBy('assignment_id');
            $vencidas = $assignments->filter(fn ($a) => $a->due_at?->isPast() || $mine->get($a->id)?->submitted_at)->count();
            $ent = $assignments->filter(fn ($a) => $mine->get($a->id)?->submitted_at || $mine->get($a->id)?->score !== null)->count();
            $a = $att[$s->id] ?? collect();
            return [
                'id' => $s->id, 'name' => $s->listName(), 'enrollment_number' => $s->enrollment_number, 'photo_url' => $s->photoUrl(),
                'grade' => $grade !== null ? round((float) $grade, 2) : null, 'published' => ($m['published'] ?? null) !== null,
                'delivery' => $vencidas ? round(min($ent, $vencidas) / $vencidas * 100) : null,
                'attendance' => $a->count() ? round($a->whereIn('status', ['presente', 'retardo', 'justificada'])->count() / $a->count() * 100) : null,
            ];
        })->sort(fn ($x, $y) => [($y['grade'] ?? -1), ($y['delivery'] ?? -1), $x['name']] <=> [($x['grade'] ?? -1), ($x['delivery'] ?? -1), $y['name']])->values();
        // Posición: los empates comparten lugar
        $pos = 0;
        $prev = null;
        $list = $list->map(function ($r, $i) use (&$pos, &$prev) {
            if ($r['grade'] === null) return $r + ['pos' => null];
            if ($r['grade'] !== $prev) { $pos = $i + 1; $prev = $r['grade']; }
            return $r + ['pos' => $pos];
        });

        if ($request->query('formato') !== 'pdf') {
            return response()->json(['period' => $period->name, 'passing' => $passing, 'items' => $list]);
        }
        $titulo = 'Top de alumnos · ' . $class->subject?->name . ' · ' . $class->group?->label . ' · ' . $period->name;
        return Pdf::loadView('pdf.ranking', ['class' => $class, 'period' => $period, 'list' => $list, 'titulo' => $titulo, 'passing' => $passing])
            ->setPaper('letter')->{request()->boolean('ver') ? 'stream' : 'download'}(Str::slug("top alumnos {$class->subject?->name} {$class->group?->label} {$period->name}") . '.pdf');
    }

    private function periodo(Request $request, GroupSubject $class): ?Period
    {
        $periods = Period::where('school_year_id', $class->group->school_year_id)->orderBy('order')->get();
        return $periods->firstWhere('id', $request->integer('periodo'))
            ?? $periods->first(fn ($p) => $p->starts_on && $p->ends_on && today()->between($p->starts_on, $p->ends_on))
            ?? $periods->first();
    }

    private function n($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }
}
