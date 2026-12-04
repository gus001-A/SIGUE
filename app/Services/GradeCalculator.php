<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\EvaluationCriterion;
use App\Models\GradeRecord;
use App\Models\GroupSubject;
use App\Models\Period;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * Cálculo de calificaciones (DOC-EVAL-001): cada criterio aporta una nota
 * en escala 0–10 y el promedio del periodo es la suma ponderada.
 *
 *  - manual:     nota capturada por el docente (grades_records).
 *  - tareas:     promedio de las entregas de las tareas ligadas al criterio.
 *  - examenes:   promedio de los exámenes del Classroom del periodo (los vencidos sin contestar valen 0).
 *  - asistencia: % de asistencia del periodo (retardo cuenta 0.5) / 10.
 */
class GradeCalculator
{
    public function __construct(private GroupSubject $class, private Period $period) {}

    /** @return Collection<EvaluationCriterion> */
    public function criteria(): Collection
    {
        return EvaluationCriterion::where('group_subject_id', $this->class->id)
            ->where('period_id', $this->period->id)->orderBy('id')->get();
    }

    public function totalWeight(): float
    {
        return round((float) $this->criteria()->sum('weight'), 2);
    }

    /**
     * Matriz [student_id => ['criteria' => [criterion_id => score|null], 'final' => float|null]]
     */
    public function matrix(array $studentIds): array
    {
        $criteria = $this->criteria();
        $manual = GradeRecord::where('group_subject_id', $this->class->id)
            ->where('period_id', $this->period->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');

        $out = [];
        foreach ($studentIds as $sid) {
            $rows = $manual->get($sid, collect());
            $scores = [];
            foreach ($criteria as $c) {
                $scores[$c->id] = match ($c->source) {
                    'tareas' => $this->assignmentsScore($c, $sid),
                    'examenes' => $this->examsScore($c, $sid),
                    'asistencia' => $this->attendanceScore($sid),
                    default => optional($rows->firstWhere('evaluation_criterion_id', $c->id))->score,
                };
            }
            $final = $rows->firstWhere('evaluation_criterion_id', null);
            $out[$sid] = [
                'criteria' => $scores,
                'computed' => $this->weighted($criteria, $scores),
                'published' => $final?->is_published ? $final->score : null,
                'is_published' => (bool) $final?->is_published,
            ];
        }
        return $out;
    }

    /**
     * Desglose de un alumno en el periodo: cada criterio con su peso, calificación y lo que aporta
     * al promedio, las tareas/exámenes que lo forman (con su calificación) y su asistencia.
     */
    public function breakdown(int $studentId): array
    {
        $criteria = $this->criteria();
        $m = $this->matrix([$studentId])[$studentId];
        $weights = (float) $criteria->sum('weight');

        $assignments = \App\Models\Assignment::where('group_subject_id', $this->class->id)->where('is_published', true)
            ->where(fn ($q) => $q->where('period_id', $this->period->id)->orWhereIn('evaluation_criterion_id', $criteria->pluck('id')))
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id')->get();
        $subs = Submission::where('student_id', $studentId)->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id');
        $item = function ($a) use ($subs) {
            $s = $subs->get($a->id);
            $status = $s?->score !== null ? 'calificada' : ($s?->submitted_at ? 'entregada' : ($a->due_at?->isPast() ? 'no_entregada' : 'pendiente'));
            return [
                'id' => $a->id, 'title' => $a->title, 'type' => $a->type, 'max_score' => $a->max_score,
                'score' => $s?->score, 'status' => $status,
                'on10' => $s?->score !== null && $a->max_score > 0 ? round($s->score / $a->max_score * 10, 2) : ($status === 'no_entregada' ? 0.0 : null),
                'due' => $a->due_at ? ucfirst($a->due_at->isoFormat('D MMM')) : null,
            ];
        };

        $rows = $criteria->map(function ($c) use ($m, $weights, $assignments, $item, $studentId) {
            $score = $m['criteria'][$c->id] ?? null;
            $row = [
                'id' => $c->id, 'name' => $c->name, 'type' => $c->type, 'type_label' => EvaluationCriterion::TYPES[$c->type] ?? $c->type,
                'source' => $c->source, 'source_label' => EvaluationCriterion::SOURCES[$c->source] ?? $c->source,
                'weight' => (float) $c->weight, 'score' => $score,
                // Puntos que aporta al promedio (sobre 10)
                'contribution' => $score !== null && $weights > 0 ? round($score * $c->weight / $weights, 2) : null,
                'items' => [], 'attendance' => null,
            ];
            if ($c->source === 'tareas') {
                $row['items'] = $assignments->where('evaluation_criterion_id', $c->id)->map($item)->values()->all();
            } elseif ($c->source === 'examenes') {
                $row['items'] = $this->examsFor($c)->map($item)->values()->all();
            } elseif ($c->source === 'asistencia') {
                $row['attendance'] = $this->attendanceCounts($studentId);
            }
            return $row;
        })->values()->all();

        return [
            'criteria' => $rows,
            'total_weight' => round($weights, 2),
            'computed' => $m['computed'],
            'final' => $m['published'],
            'is_published' => $m['is_published'],
            // Tareas del periodo que no cuentan para ningún criterio (solo informativas)
            'unlinked' => $assignments->whereNull('evaluation_criterion_id')->where('period_id', $this->period->id)->map($item)->values()->all(),
        ];
    }

    /** Conteo de asistencia del alumno en la clase durante el periodo. */
    private function attendanceCounts(int $studentId): array
    {
        $q = Attendance::where('group_subject_id', $this->class->id)->where('student_id', $studentId);
        if ($this->period->starts_on) $q->whereDate('date', '>=', $this->period->starts_on);
        if ($this->period->ends_on) $q->whereDate('date', '<=', $this->period->ends_on);
        $c = $q->pluck('status')->countBy();
        return ['presente' => (int) ($c['presente'] ?? 0), 'retardo' => (int) ($c['retardo'] ?? 0),
            'justificada' => (int) ($c['justificada'] ?? 0), 'falta' => (int) ($c['falta'] ?? 0), 'total' => (int) $c->sum()];
    }

    private function weighted(Collection $criteria, array $scores): ?float
    {
        if ($criteria->isEmpty()) {
            return null;
        }
        $sum = 0; $weights = 0; $any = false;
        foreach ($criteria as $c) {
            $s = $scores[$c->id] ?? null;
            if ($s !== null) {
                $any = true;
            }
            $sum += ((float) ($s ?? 0)) * $c->weight;
            $weights += $c->weight;
        }
        if (! $any || $weights <= 0) {
            return null;
        }
        // Si el modelo no suma 100 % se normaliza para no castigar al alumno.
        return round($sum / $weights, 2);
    }

    private function assignmentsScore(EvaluationCriterion $c, int $studentId): ?float
    {
        $subs = Submission::whereHas('assignment', fn ($q) => $q->where('evaluation_criterion_id', $c->id))
            ->where('student_id', $studentId)->whereNotNull('score')
            ->with('assignment:id,max_score')->get();

        $total = \App\Models\Assignment::where('evaluation_criterion_id', $c->id)->where('is_published', true)->count();
        if ($total === 0) {
            return null;
        }
        $sum = $subs->sum(fn ($s) => $s->assignment->max_score > 0 ? ($s->score / $s->assignment->max_score) * 10 : 0);
        // Las tareas no entregadas cuentan como 0.
        return round($sum / $total, 2);
    }

    /**
     * Exámenes que cuentan para un criterio «examenes»: los publicados de la clase en el periodo
     * (o ligados a este criterio), sin los que el docente ligó a otro criterio.
     */
    private function examsFor(EvaluationCriterion $c): Collection
    {
        return \App\Models\Assignment::where('group_subject_id', $this->class->id)->where('type', 'examen')->where('is_published', true)
            ->where(fn ($q) => $q->where('evaluation_criterion_id', $c->id)
                ->orWhere(fn ($w) => $w->where('period_id', $this->period->id)->whereNull('evaluation_criterion_id')))
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id')->get();
    }

    /** Promedio (0–10) de los exámenes: calificados o vencidos sin contestar (0); los que aún no vencen no cuentan. */
    private function examsScore(EvaluationCriterion $c, int $studentId): ?float
    {
        $exams = $this->examsFor($c);
        if ($exams->isEmpty()) {
            return null;
        }
        $subs = Submission::where('student_id', $studentId)->whereIn('assignment_id', $exams->pluck('id'))->get()->keyBy('assignment_id');
        $sum = 0; $n = 0;
        foreach ($exams as $a) {
            $s = $subs->get($a->id);
            if ($s?->score !== null) {
                $sum += $a->max_score > 0 ? ($s->score / $a->max_score) * 10 : 0;
                $n++;
            } elseif ($a->due_at?->isPast() && ! $s?->submitted_at) {
                $n++; // no lo contestó
            }
        }
        return $n ? round($sum / $n, 2) : null;
    }

    private function attendanceScore(int $studentId): ?float
    {
        $q = Attendance::where('group_subject_id', $this->class->id)->where('student_id', $studentId);
        if ($this->period->starts_on) {
            $q->whereDate('date', '>=', $this->period->starts_on);
        }
        if ($this->period->ends_on) {
            $q->whereDate('date', '<=', $this->period->ends_on);
        }
        $rows = $q->pluck('status');
        if ($rows->isEmpty()) {
            return null;
        }
        $points = $rows->sum(fn ($s) => match ($s) {
            'presente', 'justificada' => 1,
            'retardo' => 0.5,
            default => 0,
        });
        return round($points / $rows->count() * 10, 2);
    }
}
