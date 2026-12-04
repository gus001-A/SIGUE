<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Importación de asignaturas desde Excel: NOMBRE, GRADO, NIVEL, HORAS POR SEMANA.
 * La clave la genera el sistema. Las que ya existen (mismo nombre y grado) se omiten.
 */
class SubjectImportController extends Controller
{
    private const HEADINGS = ['NOMBRE', 'GRADO', 'NIVEL', 'HORAS POR SEMANA'];

    public function template()
    {
        $grade = Grade::orderBy('id')->first();
        return Excel::download(new ArrayExport(self::HEADINGS, [
            ['ESPAÑOL', $grade?->name ?? '1°', $grade?->level ?? 'Primaria', 5],
            ['MATEMÁTICAS', $grade?->name ?? '1°', $grade?->level ?? 'Primaria', 5],
        ], 'Asignaturas'), 'plantilla-asignaturas-sigue.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120'], ['file.required' => 'Elige el archivo de Excel.', 'file.mimes' => 'El archivo debe ser Excel (.xlsx, .xls) o CSV.']);
        $sheet = Excel::toArray(null, $request->file('file'))[0] ?? [];
        array_shift($sheet); // encabezados

        $grades = Grade::get();
        $norm = fn ($v) => mb_strtoupper(trim(preg_replace('/\s+/', ' ', Str::ascii((string) $v))));
        $findGrade = function ($name, $level) use ($grades, $norm) {
            if (trim((string) $name) === '') return null;
            $n = preg_replace('/[^0-9A-Z]/', '', $norm($name));
            $cands = $grades->filter(fn ($g) => preg_replace('/[^0-9A-Z]/', '', $norm($g->name)) === $n
                || preg_replace('/[^0-9]/', '', $norm($g->name)) === preg_replace('/[^0-9]/', '', $n) && $n !== '');
            if (trim((string) $level) !== '') {
                $cands = $cands->filter(fn ($g) => $norm($g->level) === $norm($level));
            }
            return $cands->count() === 1 ? $cands->first() : false;
        };

        $created = 0; $skipped = 0; $errors = [];
        foreach ($sheet as $i => $row) {
            $line = $i + 2;
            $name = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($row[0] ?? ''))));
            if ($name === '') continue;
            $grade = $findGrade($row[1] ?? '', $row[2] ?? '');
            if ($grade === false) {
                $errors[] = "Fila {$line}: no encontré el grado «" . trim(($row[1] ?? '') . ' ' . ($row[2] ?? '')) . '».';
                continue;
            }
            $hours = trim((string) ($row[3] ?? ''));
            if ($hours !== '' && (! is_numeric($hours) || $hours < 0 || $hours > 60)) {
                $errors[] = "Fila {$line}: horas por semana inválidas.";
                continue;
            }
            if (Subject::where('name', $name)->where('grade_id', $grade?->id)->exists()) {
                $skipped++;
                continue;
            }
            Subject::create(['name' => $name, 'grade_id' => $grade?->id, 'hours_per_week' => $hours === '' ? null : (int) $hours]);
            $created++;
        }

        $msg = "Se importaron {$created} asignatura(s)" . ($skipped ? " · {$skipped} ya existían" : '') . '.';
        if ($errors) {
            return back()->with($created ? 'warning' : 'error', $msg . ' ' . implode(' ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' …y ' . (count($errors) - 5) . ' más.' : ''));
        }
        return back()->with('success', $msg);
    }
}
