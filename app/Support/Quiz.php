<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Exámenes tipo Google Forms: preguntas, clave de respuestas, calificación automática,
 * vista para el alumno (sin la clave) y resumen de respuestas para el docente.
 *
 * Pregunta: {id, type, title, description, required, points, options[{id,label}], correct[ids], accepted[textos], scale{min,max,min_label,max_label}, feedback}
 */
class Quiz
{
    public const TYPES = [
        'multiple' => 'Opción múltiple', 'checkbox' => 'Casillas', 'dropdown' => 'Desplegable', 'truefalse' => 'Verdadero o falso',
        'short' => 'Respuesta corta', 'paragraph' => 'Pregunta abierta', 'number' => 'Respuesta numérica', 'file' => 'Subir archivo',
        'scale' => 'Escala lineal', 'section' => 'Sección',
    ];
    /** Archivos por pregunta de "Subir archivo" y tamaño máximo (MB). */
    public const MAX_FILE_ANSWERS = 5;
    public const MAX_FILE_MB = 20;
    /** Tipos con opciones para elegir. */
    public const CHOICE = ['multiple', 'checkbox', 'dropdown', 'truefalse'];
    public const MAX_QUESTIONS = 100;

    public const DEFAULT_SETTINGS = [
        'time_limit' => null,          // minutos (null = sin límite)
        'shuffle_questions' => false,
        'shuffle_options' => false,
        'release' => 'inmediato',      // inmediato | revision (al devolver el docente)
        'show_correct' => true,        // al ver resultados, mostrar respuestas correctas
    ];

    public static function isExam(?Assignment $a): bool
    {
        return $a && $a->type === 'examen';
    }

    public static function settings($raw): array
    {
        $s = array_merge(self::DEFAULT_SETTINGS, is_array($raw) ? array_intersect_key($raw, self::DEFAULT_SETTINGS) : []);
        $limit = (int) ($s['time_limit'] ?? 0);
        return [
            'time_limit' => $limit > 0 ? min($limit, 600) : null,
            'shuffle_questions' => (bool) $s['shuffle_questions'],
            'shuffle_options' => (bool) $s['shuffle_options'],
            'release' => in_array($s['release'], ['inmediato', 'revision'], true) ? $s['release'] : 'inmediato',
            'show_correct' => (bool) $s['show_correct'],
        ];
    }

    /** Limpia y valida las preguntas que manda el editor. */
    public static function normalize($raw): array
    {
        if (! is_array($raw) || ! count($raw)) {
            throw ValidationException::withMessages(['questions' => 'Agrega al menos una pregunta al examen.']);
        }
        if (count($raw) > self::MAX_QUESTIONS) {
            throw ValidationException::withMessages(['questions' => 'El examen puede tener máximo ' . self::MAX_QUESTIONS . ' preguntas.']);
        }
        $out = [];
        $ids = [];
        $n = 0;
        foreach (array_values($raw) as $q) {
            if (! is_array($q)) continue;
            $type = array_key_exists($q['type'] ?? '', self::TYPES) ? $q['type'] : 'multiple';
            $isSection = $type === 'section';
            if (! $isSection) $n++;
            $label = $isSection ? 'Sección' : "Pregunta {$n}";
            $fail = fn (string $m) => throw ValidationException::withMessages(['questions' => "{$label}: {$m}"]);

            $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($q['id'] ?? '')) ?: Str::random(10);
            while (isset($ids[$id])) $id = Str::random(10);
            $ids[$id] = true;

            $title = trim(Str::limit((string) ($q['title'] ?? ''), 500, ''));
            if ($title === '' && ! $isSection) $fail('escribe la pregunta.');
            $item = [
                'id' => $id, 'type' => $type, 'title' => $title,
                'description' => trim(Str::limit((string) ($q['description'] ?? ''), 1500, '')) ?: null,
                'required' => ! $isSection && filter_var($q['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'points' => in_array($type, ['section', 'scale'], true) ? 0.0 : round(min(100, max(0, (float) ($q['points'] ?? 0))), 2),
                'feedback' => trim(Str::limit((string) ($q['feedback'] ?? ''), 1000, '')) ?: null,
            ];

            if (in_array($type, self::CHOICE, true)) {
                if ($type === 'truefalse') {
                    $options = [['id' => 'v', 'label' => 'Verdadero'], ['id' => 'f', 'label' => 'Falso']];
                } else {
                    $options = [];
                    $optIds = [];
                    foreach (array_values((array) ($q['options'] ?? [])) as $o) {
                        $text = trim(Str::limit((string) (is_array($o) ? ($o['label'] ?? '') : $o), 300, ''));
                        if ($text === '') continue;
                        $oid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) (is_array($o) ? ($o['id'] ?? '') : '')) ?: Str::random(8);
                        while (isset($optIds[$oid])) $oid = Str::random(8);
                        $optIds[$oid] = true;
                        $options[] = ['id' => $oid, 'label' => $text];
                    }
                    if (count($options) < 2) $fail('necesita al menos 2 opciones.');
                    if (count($options) > 20) $fail('puede tener máximo 20 opciones.');
                }
                $valid = array_column($options, 'id');
                $correct = array_values(array_intersect(array_map('strval', (array) ($q['correct'] ?? [])), $valid));
                if ($type !== 'checkbox') $correct = array_slice($correct, 0, 1);
                if ($item['points'] > 0 && ! $correct) $fail('marca la respuesta correcta.');
                $item['options'] = $options;
                $item['correct'] = $correct;
            } elseif ($type === 'short') {
                $item['accepted'] = array_values(array_unique(array_filter(array_map(
                    fn ($v) => trim(Str::limit((string) $v, 200, '')), (array) ($q['accepted'] ?? [])), fn ($v) => $v !== '')));
            } elseif ($type === 'number') {
                $raw = str_replace(',', '.', trim((string) ($q['answer'] ?? '')));
                $item['answer'] = is_numeric($raw) ? (float) $raw : null;
                $item['tolerance'] = round(max(0, (float) str_replace(',', '.', (string) ($q['tolerance'] ?? 0))), 4);
            } elseif ($type === 'file') {
                $item['max_files'] = max(1, min(self::MAX_FILE_ANSWERS, (int) ($q['max_files'] ?? 1)));
            } elseif ($type === 'scale') {
                $min = (int) ($q['scale']['min'] ?? 1) === 0 ? 0 : 1;
                $max = (int) ($q['scale']['max'] ?? 5);
                $item['scale'] = [
                    'min' => $min, 'max' => max(2, min(10, $max)),
                    'min_label' => trim(Str::limit((string) ($q['scale']['min_label'] ?? ''), 60, '')) ?: null,
                    'max_label' => trim(Str::limit((string) ($q['scale']['max_label'] ?? ''), 60, '')) ?: null,
                ];
            }
            $out[] = $item;
        }
        if (! $n) {
            throw ValidationException::withMessages(['questions' => 'Agrega al menos una pregunta al examen.']);
        }
        if (self::maxScore($out) <= 0) {
            throw ValidationException::withMessages(['questions' => 'Asigna puntos al menos a una pregunta.']);
        }
        return $out;
    }

    public static function maxScore(?array $questions): float
    {
        return round(collect($questions ?? [])->sum(fn ($q) => (float) ($q['points'] ?? 0)), 2);
    }

    public static function count(?array $questions): int
    {
        return collect($questions ?? [])->where('type', '!=', 'section')->count();
    }

    /** ¿La pregunta la califica el docente? (párrafo, o respuesta corta sin respuestas aceptadas) */
    public static function isManual(array $q): bool
    {
        return ($q['points'] ?? 0) > 0 && ($q['type'] === 'paragraph' || $q['type'] === 'file'
            || ($q['type'] === 'short' && empty($q['accepted'])) || ($q['type'] === 'number' && ($q['answer'] ?? null) === null));
    }

    public static function hasManual(?array $questions): bool
    {
        return collect($questions ?? [])->contains(fn ($q) => self::isManual($q));
    }

    /** Limpia las respuestas del alumno: solo preguntas existentes y valores válidos. */
    public static function cleanAnswers(array $questions, $raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach ($questions as $q) {
            $v = $raw[$q['id']] ?? null;
            // Los archivos no llegan en las respuestas: se suben aparte y se guardan en el servidor
            if ($v === null || in_array($q['type'], ['section', 'file'], true)) continue;
            if ($q['type'] === 'number') {
                $n = str_replace(',', '.', trim((string) (is_array($v) ? '' : $v)));
                if (is_numeric($n)) $out[$q['id']] = $n + 0;
                continue;
            }
            if (in_array($q['type'], self::CHOICE, true)) {
                $valid = array_column($q['options'], 'id');
                $vals = array_values(array_intersect(array_map('strval', (array) $v), $valid));
                if ($q['type'] !== 'checkbox') $vals = array_slice($vals, 0, 1);
                if ($vals) $out[$q['id']] = $q['type'] === 'checkbox' ? $vals : $vals[0];
            } elseif ($q['type'] === 'scale') {
                $n = (int) $v;
                if (is_numeric($v) && $n >= $q['scale']['min'] && $n <= $q['scale']['max']) $out[$q['id']] = $n;
            } else {
                $text = trim(Str::limit((string) (is_array($v) ? '' : $v), $q['type'] === 'paragraph' ? 5000 : 500, ''));
                if ($text !== '') $out[$q['id']] = $text;
            }
        }
        return $out;
    }

    /** Preguntas obligatorias sin responder (títulos). */
    public static function missingRequired(array $questions, array $answers): array
    {
        return collect($questions)->filter(fn ($q) => ($q['required'] ?? false) && ! array_key_exists($q['id'], $answers))->pluck('title')->values()->all();
    }

    private static function plain(string $s): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim(Str::ascii($s))));
    }

    /**
     * Puntos de cada pregunta. Las manuales conservan lo que ya puso el docente (o null si falta).
     * @return array{0: array<string, float|null>, 1: bool} [puntos, ¿faltan preguntas por revisar?]
     */
    public static function grade(array $questions, array $answers, array $manual = []): array
    {
        $scores = [];
        $pending = false;
        foreach ($questions as $q) {
            $pts = (float) ($q['points'] ?? 0);
            if ($q['type'] === 'section' || $q['type'] === 'scale' || $pts <= 0) continue;
            $a = $answers[$q['id']] ?? null;
            if (self::isManual($q)) {
                if ($a === null) { $scores[$q['id']] = 0.0; continue; }
                $given = $manual[$q['id']] ?? null;
                $scores[$q['id']] = $given === null ? null : round(min($pts, max(0, (float) $given)), 2);
                if ($given === null) $pending = true;
                continue;
            }
            $ok = false;
            if (in_array($q['type'], self::CHOICE, true)) {
                $picked = array_map('strval', (array) $a);
                $correct = $q['correct'] ?? [];
                sort($picked);
                sort($correct);
                $ok = $a !== null && $picked === $correct;
            } elseif ($q['type'] === 'number') {
                $ok = $a !== null && is_numeric($a) && abs((float) $a - (float) $q['answer']) <= (float) ($q['tolerance'] ?? 0) + 1e-9;
            } elseif ($q['type'] === 'short') {
                $ok = $a !== null && in_array(self::plain((string) $a), array_map(fn ($x) => self::plain($x), $q['accepted'] ?? []), true);
            }
            $scores[$q['id']] = $ok ? $pts : 0.0;
        }
        return [$scores, $pending];
    }

    /** Suma de puntos (las preguntas sin calificar cuentan 0). */
    public static function total(array $scores): float
    {
        return round(array_sum(array_map(fn ($v) => (float) $v, $scores)), 2);
    }

    /** Orden estable por alumno (mismo orden si recarga la página). */
    private static function shuffled(array $items, string $seed): array
    {
        usort($items, fn ($a, $b) => strcmp(md5($seed . ($a['id'] ?? '')), md5($seed . ($b['id'] ?? ''))));
        return $items;
    }

    /**
     * Preguntas para el alumno: sin la clave de respuestas (salvo $reveal), y en orden aleatorio
     * si así se configuró (las secciones se quedan en su lugar y se barajan las preguntas de cada una).
     */
    public static function forStudent(array $questions, array $settings, int $studentId, bool $reveal = false): array
    {
        $seed = $studentId . ':';
        $strip = function ($q) use ($reveal, $settings, $seed) {
            if (! $reveal) unset($q['correct'], $q['accepted'], $q['feedback'], $q['answer'], $q['tolerance']);
            if (! empty($q['options']) && $settings['shuffle_options'] && $q['type'] !== 'truefalse' && ! $reveal) {
                $q['options'] = self::shuffled($q['options'], $seed . $q['id']);
            }
            $q['manual'] = self::isManual($q);
            return $q;
        };
        $list = array_map($strip, $questions);
        if (! $settings['shuffle_questions'] || $reveal) return $list;

        $out = [];
        $block = [];
        foreach ($list as $q) {
            if ($q['type'] === 'section') {
                array_push($out, ...self::shuffled($block, $seed));
                $block = [];
                $out[] = $q;
            } else {
                $block[] = $q;
            }
        }
        array_push($out, ...self::shuffled($block, $seed));
        return $out;
    }

    /** ¿El alumno ya puede ver su calificación y la revisión? */
    public static function released(Assignment $a, ?Submission $s): bool
    {
        if (! $s || ! $s->submitted_at || $s->score === null) return false;
        return self::settings($a->quiz_settings)['release'] === 'inmediato' || $s->graded_at !== null && $s->graded_by !== null;
    }

    /** Fin del tiempo del alumno (null = sin límite). */
    public static function deadline(Assignment $a, ?Submission $s): ?\Carbon\Carbon
    {
        $limit = self::settings($a->quiz_settings)['time_limit'];
        return $limit && $s?->started_at ? $s->started_at->copy()->addMinutes($limit) : null;
    }

    /** Resumen de respuestas por pregunta (como la pestaña "Respuestas" de Google Forms). */
    public static function summary(array $questions, $submissions): array
    {
        $subs = collect($submissions)->filter(fn ($s) => $s->submitted_at);
        $count = $subs->count();
        $scores = $subs->map(fn ($s) => $s->score ?? self::total($s->answer_scores ?? []));

        $items = [];
        foreach ($questions as $q) {
            if ($q['type'] === 'section') continue;
            $answers = $subs->map(fn ($s) => ($s->answers ?? [])[$q['id']] ?? null)->filter(fn ($v) => $v !== null)->values();
            $row = ['id' => $q['id'], 'type' => $q['type'], 'title' => $q['title'], 'points' => $q['points'], 'answered' => $answers->count()];
            if (in_array($q['type'], self::CHOICE, true)) {
                $row['options'] = collect($q['options'])->map(fn ($o) => [
                    'label' => $o['label'], 'correct' => in_array($o['id'], $q['correct'] ?? [], true),
                    'count' => $answers->filter(fn ($v) => in_array($o['id'], array_map('strval', (array) $v), true))->count(),
                ])->values()->all();
            } elseif ($q['type'] === 'scale') {
                $row['options'] = collect(range($q['scale']['min'], $q['scale']['max']))->map(fn ($n) => [
                    'label' => (string) $n, 'correct' => false, 'count' => $answers->filter(fn ($v) => (int) $v === $n)->count(),
                ])->values()->all();
            } elseif ($q['type'] === 'file') {
                $row['texts'] = $answers->map(fn ($v) => count((array) $v) . ' archivo(s)')->countBy()
                    ->map(fn ($n, $t) => ['text' => $t, 'count' => $n])->values()->all();
            } else {
                $row['texts'] = $answers->map(fn ($v) => (string) $v)->countBy()->sortDesc()->take(30)
                    ->map(fn ($n, $t) => ['text' => $t, 'count' => $n])->values()->all();
            }
            if ($q['points'] > 0) {
                $got = $subs->map(fn ($s) => ($s->answer_scores ?? [])[$q['id']] ?? null)->filter(fn ($v) => $v !== null);
                $row['correct_count'] = $got->filter(fn ($v) => (float) $v >= (float) $q['points'])->count();
                $row['avg'] = $got->count() ? round($got->avg(), 2) : null;
            }
            $items[] = $row;
        }

        return [
            'responses' => $count,
            'average' => $count ? round($scores->avg(), 2) : null,
            'median' => $count ? round($scores->median(), 2) : null,
            'max' => self::maxScore($questions),
            'highest' => $count ? $scores->max() : null,
            'lowest' => $count ? $scores->min() : null,
            'distribution' => $scores->countBy(fn ($v) => (string) round($v, 1))->sortKeys(SORT_NUMERIC)->map(fn ($n, $k) => ['score' => (float) $k, 'count' => $n])->values()->all(),
            'questions' => $items,
        ];
    }

    /**
     * Respuestas para mostrar: los archivos se cambian por su nombre y enlace (nunca la ruta en disco).
     */
    public static function present(?array $questions, ?array $answers, ?int $submissionId): array
    {
        $answers = $answers ?? [];
        foreach ($questions ?? [] as $q) {
            if ($q['type'] !== 'file' || empty($answers[$q['id']])) continue;
            $answers[$q['id']] = collect($answers[$q['id']])->values()->map(fn ($f, $i) => [
                'index' => $i, 'name' => $f['name'] ?? 'archivo', 'size' => $f['size'] ?? null,
                'url' => $submissionId ? route('archivos.examen', [$submissionId, $q['id'], $i]) : null,
            ])->all();
        }
        return $answers;
    }

    /** Conserva los archivos ya subidos de las preguntas de archivo (las demás respuestas vienen del alumno). */
    public static function withFiles(array $questions, array $answers, ?array $stored): array
    {
        foreach ($questions as $q) {
            if ($q['type'] === 'file' && ! empty($stored[$q['id']])) $answers[$q['id']] = array_values($stored[$q['id']]);
        }
        return $answers;
    }

    /** Vuelve a calificar las respuestas ya enviadas (cuando el docente cambia la clave o los puntos). */
    public static function regrade(Assignment $a): void
    {
        $questions = $a->questions ?? [];
        $release = self::settings($a->quiz_settings)['release'];
        foreach ($a->submissions()->whereNotNull('submitted_at')->get() as $s) {
            [$scores, $pending] = self::grade($questions, $s->answers ?? [], $s->answer_scores ?? []);
            $s->answer_scores = $scores;
            // Si ya estaba devuelto por el docente, o se libera de inmediato sin pendientes, se actualiza la calificación
            if ($s->graded_by !== null || ($release === 'inmediato' && ! $pending)) {
                $s->score = $pending && $s->graded_by === null ? null : min($a->max_score, self::total($scores));
            }
            $s->save();
        }
    }
}
