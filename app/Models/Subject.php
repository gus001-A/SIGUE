<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Subject extends Model
{
    use BelongsToInstitution, SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean'];

    public function grade() { return $this->belongsTo(Grade::class); }

    protected static function booted(): void
    {
        // La clave la pone el sistema: ESPAÑOL de 1° → ESP1, EDUCACIÓN FÍSICA de 2° → EDF2
        static::creating(function (Subject $s) {
            if (blank($s->code)) {
                $s->code = static::makeCode((string) $s->name, $s->grade_id);
            }
        });
    }

    public static function makeCode(string $name, ?int $gradeId): string
    {
        $words = collect(preg_split('/\s+/', mb_strtoupper(Str::ascii($name))))
            ->map(fn ($w) => preg_replace('/[^A-Z0-9]/', '', $w))
            ->filter(fn ($w) => $w !== '' && ! in_array($w, ['DE', 'DEL', 'LA', 'LAS', 'EL', 'LOS', 'Y', 'E', 'A', 'EN'], true))->values();
        $prefix = $words->count() > 1 ? substr($words[0], 0, 2) . substr($words[1], 0, 1) : substr($words[0] ?? 'ASG', 0, 3);
        // Grado y primera letra del nivel (1° de primaria → 1P, 1° de secundaria → 1S)
        $g = $gradeId ? Grade::find($gradeId) : null;
        $num = $g ? preg_replace('/\D/', '', (string) $g->name) . mb_strtoupper(substr(Str::ascii((string) $g->level), 0, 1)) : '';
        $base = str_pad($prefix, 3, 'X') . $num;
        $code = $base;
        for ($i = 2; static::withTrashed()->where('code', $code)->exists(); $i++) {
            $code = $base . '-' . $i;
        }
        return $code;
    }
}
