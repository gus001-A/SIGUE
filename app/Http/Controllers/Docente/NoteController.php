<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Controller;
use App\Models\ClassNote;
use App\Models\GroupSubject;
use App\Models\Period;
use App\Services\Notifier;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Anotaciones del docente: observaciones, conducta, participación y puntos extra por alumno o para todo el grupo. */
class NoteController extends Controller
{
    /** Historial de anotaciones de un alumno en la clase (incluye las generales del grupo). */
    public function index(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $studentId = $request->integer('student') ?: null;

        $notes = ClassNote::with('author:id,name,paternal_surname,maternal_surname')->where('group_subject_id', $class->id)
            ->when($studentId, fn ($q) => $q->where(fn ($q) => $q->where('student_id', $studentId)->orWhereNull('student_id')),
                fn ($q) => $q->whereNull('student_id'))
            ->latest('date')->latest('id')->limit(200)->get();

        return response()->json(['items' => $notes->map->toView()->values()]);
    }

    public function store(Request $request, GroupSubject $class)
    {
        abort_unless(Access::canManageClass($request->user(), $class), 403);
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::in($class->group->students()->pluck('students.id')->all())],
            'type' => ['required', Rule::in(array_keys(ClassNote::TYPES))],
            'body' => 'nullable|string|max:250',
            'conduct' => ['nullable', Rule::in(array_keys(ClassNote::CONDUCTS))],
            'participation' => 'nullable|numeric|min:0|max:10',
            'extra_points' => 'nullable|integer|min:-10|max:10',
            'date' => 'nullable|date|before_or_equal:today',
            'visible_to_family' => 'boolean',
        ], ['student_id.in' => 'El alumno no pertenece a esta clase.']);

        $date = isset($data['date']) ? \Carbon\Carbon::parse($data['date']) : today();
        $period = Period::where('school_year_id', $class->group->school_year_id)
            ->where('starts_on', '<=', $date)->where('ends_on', '>=', $date)->first();
        // Puntos extra: solo si la clase los da en el periodo de la anotación
        if (! $class->givesExtraPoints($period?->id)) {
            $data['extra_points'] = null;
        }
        // Una anotación general solo lleva texto; la de un alumno debe registrar algo
        if (empty($data['student_id'])) {
            $data['conduct'] = $data['participation'] = $data['extra_points'] = null;
        }
        $hasValue = filled($data['body'] ?? null) || filled($data['conduct'] ?? null) || isset($data['participation']) || ! empty($data['extra_points']);
        if (! $hasValue) {
            return response()->json(['message' => 'Escribe la anotación o registra conducta, participación o puntos extra.', 'errors' => ['body' => ['Escribe la anotación.']]], 422);
        }


        $note = ClassNote::create($data + [
            'group_subject_id' => $class->id, 'user_id' => $request->user()->id, 'date' => $date->toDateString(),
            'period_id' => $period?->id, 'visible_to_family' => $data['visible_to_family'] ?? true,
        ]);
        $note->load('author:id,name,paternal_surname,maternal_surname');

        // Aviso al alumno y a su familia (si la anotación es visible y la escuela lo tiene activado)
        if ($note->visible_to_family && filled($note->body) && SettingsController::notifies('anotacion')) {
            $students = $note->student_id ? collect([$note->student]) : $class->group->students()->get();
            foreach ($students as $s) {
                Notifier::student($s, 'anotacion', 'Anotación · ' . ($class->subject?->name ?? 'Clase'), $note->body,
                    route('portal.clases', ['clase' => $class->id, 'vista' => 'anotaciones']), $note);
            }
        }

        return response()->json([
            'note' => $note->toView(),
            'summary' => $note->student_id ? (ClassNote::summary($class->id, $period?->id)[$note->student_id] ?? null) : null,
        ]);
    }

    public function destroy(Request $request, ClassNote $note)
    {
        abort_unless(Access::canManageClass($request->user(), $note->groupSubject), 403);
        $note->delete();

        return response()->json(['ok' => true,
            'summary' => $note->student_id ? (ClassNote::summary($note->group_subject_id, $note->period_id)[$note->student_id] ?? null) : null]);
    }
}
