<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Submission;
use App\Services\Notifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Recordatorios de entrega: a la hora que eligió el docente (X minutos antes de la fecha límite)
 * se avisa a los alumnos que aún no entregan y a sus tutores.
 * No depende del cron: se revisa como máximo cada 5 minutos al terminar una petición web.
 */
class TaskReminders
{
    public static function maybeRun(): void
    {
        if (! Cache::add('task-reminders-lock', 1, 300)) {
            return;
        }
        try {
            static::run();
        } catch (\Throwable $e) {
            Log::warning('TaskReminders: ' . $e->getMessage());
        }
    }

    public static function run(): int
    {
        $prevTenant = Tenant::id();
        $prevCampus = Tenant::campusId();
        $sent = 0;
        $due = Assignment::withoutGlobalScopes()->with(['groupSubject' => fn ($q) => $q->withoutGlobalScopes()->with(['subject' => fn ($s) => $s->withoutGlobalScopes(), 'group' => fn ($g) => $g->withoutGlobalScopes()])])
            ->whereNull('deleted_at')->where('is_published', true)->where('notify_students', true)
            ->whereNotNull('remind_before')->whereNull('reminded_at')->whereNotNull('due_at')->where('due_at', '>', now())
            ->whereRaw('DATE_SUB(due_at, INTERVAL remind_before MINUTE) <= ?', [now()])
            ->limit(40)->get();

        foreach ($due as $a) {
            $a->forceFill(['reminded_at' => now()])->saveQuietly();
            $group = $a->groupSubject?->group;
            if (! $group) continue;
            Tenant::set($a->institution_id);
            $done = Submission::withoutGlobalScopes()->where('assignment_id', $a->id)->whereNotNull('submitted_at')->pluck('student_id');
            $students = $group->students()->withoutGlobalScopes()->whereNotIn('students.id', $done)->get();
            $falta = $a->due_at->diffForHumans(now(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]);
            foreach ($students as $s) {
                Notifier::student($s, 'tarea', 'Recordatorio: ' . $a->title . ' vence en ' . $falta,
                    ($a->groupSubject->subject?->name ?? 'Clase') . ' · entrega ' . $a->due_at->format('d/m/Y H:i'),
                    route('portal.tarea', $a->id), $a, true, false);
                $sent++;
            }
        }
        Tenant::set($prevTenant);
        Tenant::setCampus($prevCampus);

        return $sent;
    }
}
