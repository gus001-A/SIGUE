<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Anotación del docente sobre un alumno (o general para todo el grupo) en una clase. */
class ClassNote extends Model
{
    use BelongsToInstitution, SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'participation' => 'float', 'extra_points' => 'integer', 'visible_to_family' => 'boolean'];

    public const TYPES = [
        'academico' => 'Académico', 'conducta' => 'Conducta', 'participacion' => 'Participación',
        'reconocimiento' => 'Reconocimiento', 'incidencia' => 'Incidencia',
    ];
    public const CONDUCTS = ['excelente' => 'Excelente', 'buena' => 'Buena', 'regular' => 'Regular', 'necesita_mejorar' => 'Necesita mejorar'];

    public function student() { return $this->belongsTo(Student::class); }
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
    public function groupSubject() { return $this->belongsTo(GroupSubject::class); }

    public function toView(): array
    {
        return [
            'id' => $this->id, 'student_id' => $this->student_id, 'general' => $this->student_id === null,
            'date' => $this->date?->toDateString(), 'date_label' => $this->date?->isoFormat('D MMM'), 'date_full' => $this->date ? ucfirst($this->date->isoFormat('dddd D [de] MMMM YYYY')) : null,
            'type' => $this->type, 'type_label' => self::TYPES[$this->type] ?? $this->type,
            'body' => $this->body, 'conduct' => $this->conduct, 'conduct_label' => self::CONDUCTS[$this->conduct] ?? null,
            'participation' => $this->participation, 'extra_points' => $this->extra_points,
            'visible_to_family' => $this->visible_to_family, 'author' => $this->author?->full_name,
        ];
    }

    /**
     * Seguimiento por alumno en un periodo: conducta y participación = la última registrada;
     * puntos extra = la suma; cuenta de anotaciones.
     */
    public static function summary(int $classId, ?int $periodId): array
    {
        $notes = static::where('group_subject_id', $classId)->whereNotNull('student_id')
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->orderBy('date')->orderBy('id')->get()->groupBy('student_id');

        return $notes->map(fn ($l) => [
            'conduct' => $l->whereNotNull('conduct')->last()?->conduct,
            'participation' => $l->whereNotNull('participation')->last()?->participation,
            'extra' => (int) $l->sum('extra_points'),
            'count' => $l->count(),
        ])->all();
    }
}
