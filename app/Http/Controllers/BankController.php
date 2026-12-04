<?php

namespace App\Http\Controllers;

use App\Models\BankQuestion;
use App\Models\BankResource;
use App\Models\GroupSubject;
use App\Models\SchoolYear;
use App\Support\Quiz;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Bancos compartidos de SIGUE: recursos didácticos y preguntas de examen por materia y tema.
 * Los docentes los alimentan (capturando materia y tema) y los usan en su Classroom;
 * el superadministrador los depura.
 */
class BankController extends Controller
{
    private const PER_PAGE = 1000; // la página filtra en la tabla

    /** Página del banco (docente: alimentar y consultar; superadministrador: depurar). */
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Banco/Index', [
            'admin' => static::curates($user),
            'canUpload' => static::uploads($user),
            'curators' => $user->isSuperAdmin() ? $this->curators() : null,
            'mySubjects' => $this->mySubjects($request),
            'subjects' => $this->allSubjects(),
            'kinds' => collect(BankResource::KINDS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
            'stats' => [
                'resources' => BankResource::count(), 'questions' => BankQuestion::count(),
                'subjects' => count($this->allSubjects()),
                'mine' => BankResource::where('user_id', $user->id)->count() + BankQuestion::where('user_id', $user->id)->count(),
            ],
        ]);
    }

    /** Recursos (JSON) filtrados por materia, tema, tipo y texto. */
    public function resources(Request $request)
    {
        $this->classSubject($request);
        $q = BankResource::query()
            ->when($request->filled('materia'), fn ($w) => $w->where('subject', $request->query('materia')))
            ->when($request->filled('tema'), fn ($w) => $w->where('topic', $request->query('tema')))
            ->when($request->filled('tipo'), fn ($w) => $w->where('kind', $request->query('tipo')))
            ->when($request->boolean('mios'), fn ($w) => $w->where('user_id', $request->user()->id))
            ->when(trim((string) $request->query('buscar')) !== '', function ($w) use ($request) {
                $s = '%' . trim((string) $request->query('buscar')) . '%';
                $w->where(fn ($x) => $x->where('title', 'like', $s)->orWhere('description', 'like', $s)->orWhere('topic', 'like', $s)->orWhere('file_name', 'like', $s));
            });

        return response()->json([
            'subject' => $request->query('materia'),
            'subjects' => $request->boolean('con_materias') ? $this->allSubjects() : null,
            'total' => (clone $q)->count(),
            'items' => $q->latest()->limit(self::PER_PAGE)->get()->map(fn ($r) => $r->present($request->user()->id))->values(),
        ]);
    }

    /** Preguntas (JSON) filtradas por materia, tema y texto. */
    public function questions(Request $request)
    {
        $this->classSubject($request);
        $q = BankQuestion::query()
            ->when($request->filled('materia'), fn ($w) => $w->where('subject', $request->query('materia')))
            ->when($request->filled('tema'), fn ($w) => $w->where('topic', $request->query('tema')))
            ->when($request->boolean('mios'), fn ($w) => $w->where('user_id', $request->user()->id))
            ->when(trim((string) $request->query('buscar')) !== '', function ($w) use ($request) {
                $s = '%' . trim((string) $request->query('buscar')) . '%';
                $w->where(fn ($x) => $x->where('question->title', 'like', $s)->orWhere('justification', 'like', $s)->orWhere('topic', 'like', $s));
            });

        return response()->json([
            'subject' => $request->query('materia'),
            'subjects' => $request->boolean('con_materias') ? $this->allSubjects() : null,
            'total' => (clone $q)->count(),
            'items' => $q->latest()->limit(self::PER_PAGE * 2)->get()->map(fn ($r) => $r->present($request->user()->id))->values(),
        ]);
    }

    /** Temas que ya existen para una materia (en ambos bancos), para sugerirlos al capturar o buscar. */
    public function topics(Request $request)
    {
        $subject = (string) $request->query('materia');
        $topics = BankResource::where('subject', $subject)->distinct()->pluck('topic')
            ->merge(BankQuestion::where('subject', $subject)->distinct()->pluck('topic'))
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return response()->json($topics);
    }

    /** Depura (consulta, corrige y elimina): superadministrador y depurador del banco. */
    public static function curates($user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('banco.depurar');
    }

    /** Sube recursos y preguntas: docentes y superadministrador (el depurador no). */
    public static function uploads($user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('docencia.usar');
    }

    public function storeResource(Request $request)
    {
        abort_unless(static::uploads($request->user()), 403);
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'level' => 'nullable|string|max:40',
            'topic' => 'required|string|max:150',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:2000',
            'file' => 'required_without:url|nullable|file|max:51200',
            'url' => 'required_without:file|nullable|url|max:500',
        ], [
            'subject.required' => 'Elige la materia.', 'topic.required' => 'Escribe el tema.', 'title.required' => 'Escribe el título del recurso.',
            'file.required_without' => 'Sube un archivo o pega un enlace.', 'url.required_without' => 'Sube un archivo o pega un enlace.',
            'file.max' => 'El archivo puede pesar máximo 50 MB.', 'url.url' => 'Escribe una dirección completa (https://…).',
        ]);
        $user = $request->user();
        $file = $request->file('file');
        BankResource::create([
            'subject' => $this->clean($data['subject']), 'level' => $data['level'] ?? null, 'topic' => $this->clean($data['topic']),
            'title' => trim($data['title']), 'description' => $data['description'] ?? null,
            'kind' => BankResource::kindFor($file?->getClientOriginalName(), $file ? null : ($data['url'] ?? null)),
            'path' => $file?->store('banco/recursos', 'local'), 'file_name' => $file?->getClientOriginalName(), 'size' => $file?->getSize(),
            'url' => $file ? null : ($data['url'] ?? null),
            'institution_id' => Tenant::id(), 'user_id' => $user->id, 'author' => $user->full_name,
        ]);

        return back()->with('success', 'Recurso agregado al banco. ¡Gracias por compartir!');
    }

    /** Preguntas nuevas: cada una con su justificación (obligatoria). */
    public function storeQuestions(Request $request)
    {
        abort_unless(static::uploads($request->user()), 403);
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'level' => 'nullable|string|max:40',
            'topic' => 'required|string|max:150',
            'items' => 'required|array|min:1|max:' . Quiz::MAX_QUESTIONS,
            'items.*.question' => 'required|array',
            'items.*.justification' => 'required|string|min:5|max:2000',
        ], [
            'subject.required' => 'Elige la materia.', 'topic.required' => 'Escribe el tema.', 'items.required' => 'Agrega al menos una pregunta.',
            'items.*.justification.required' => 'Cada pregunta necesita su justificación.', 'items.*.justification.min' => 'Escribe una justificación más completa.',
        ]);
        $user = $request->user();
        $rows = [];
        foreach ($data['items'] as $i => $item) {
            try {
                $q = collect(Quiz::normalize([$item['question']]))->firstWhere('type', '!=', 'section');
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['items' => 'Pregunta ' . ($i + 1) . ': ' . str_replace(['Pregunta 1: ', 'al examen'], ['', ''], collect($e->errors())->flatten()->first())]);
            }
            if (! $q) continue;
            $rows[] = ['question' => $q, 'justification' => trim($item['justification'])];
        }
        foreach ($rows as $r) {
            BankQuestion::create($r + [
                'subject' => $this->clean($data['subject']), 'level' => $data['level'] ?? null, 'topic' => $this->clean($data['topic']),
                'institution_id' => Tenant::id(), 'user_id' => $user->id, 'author' => $user->full_name,
            ]);
        }

        return back()->with('success', count($rows) === 1 ? 'Pregunta agregada al banco.' : count($rows) . ' preguntas agregadas al banco.');
    }

    /** Quitar: el autor o el superadministrador (depuración del banco). */
    public function destroyResource(Request $request, BankResource $resource)
    {
        abort_unless(static::curates($request->user()) || $resource->user_id === $request->user()->id, 403);
        $resource->delete();

        return back()->with('success', 'Recurso eliminado del banco.');
    }

    public function destroyQuestion(Request $request, BankQuestion $question)
    {
        abort_unless(static::curates($request->user()) || $question->user_id === $request->user()->id, 403);
        $question->delete();

        return back()->with('success', 'Pregunta eliminada del banco.');
    }

    /** Superadministrador o depurador: corrige materia, tema y textos (título, descripción, pregunta y justificación). */
    public function reclassify(Request $request)
    {
        abort_unless(static::curates($request->user()), 403);
        $data = $request->validate([
            'type' => 'required|in:recurso,pregunta', 'id' => 'required|integer',
            'subject' => 'required|string|max:150', 'topic' => 'required|string|max:150',
            'title' => 'required_if:type,recurso|nullable|string|max:200',
            'description' => 'nullable|string|max:2000',
            'question' => 'required_if:type,pregunta|nullable|string|max:2000',
            'justification' => 'required_if:type,pregunta|nullable|string|min:5|max:2000',
        ], [
            'title.required_if' => 'Escribe el título.', 'question.required_if' => 'Escribe la pregunta.',
            'justification.required_if' => 'La justificación es obligatoria.', 'justification.min' => 'Escribe una justificación más completa.',
        ]);
        $fields = ['subject' => $this->clean($data['subject']), 'topic' => $this->clean($data['topic'])];
        if ($data['type'] === 'recurso') {
            $model = BankResource::findOrFail($data['id']);
            $fields += ['title' => trim($data['title']), 'description' => $data['description'] ?: null];
        } else {
            $model = BankQuestion::findOrFail($data['id']);
            $q = $model->question;
            $q['title'] = trim($data['question']);
            $fields += ['question' => $q, 'justification' => trim($data['justification'])];
        }
        $model->update($fields);

        return back()->with('success', $data['type'] === 'recurso' ? 'Recurso actualizado.' : 'Pregunta actualizada.');
    }

    /** Cuentas de depuradores del banco (globales, sin institución). */
    private function curators(): array
    {
        return \App\Models\User::whereNull('institution_id')->whereHas('roles', fn ($q) => $q->where('slug', \App\Models\Role::DEPURADOR))
            ->orderBy('name')->get()->map(fn ($u) => [
                'id' => $u->id, 'name' => $u->name, 'paternal_surname' => $u->paternal_surname, 'maternal_surname' => $u->maternal_surname,
                'full_name' => $u->full_name, 'email' => $u->email, 'is_active' => (bool) $u->is_active,
            ])->all();
    }

    public function storeCurator(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $this->curatorData($request);
        $u = \App\Models\User::create($data + ['institution_id' => null, 'is_active' => true]);
        $u->roles()->sync([\App\Models\Role::where('slug', \App\Models\Role::DEPURADOR)->value('id')]);

        return back()->with('success', 'Depurador agregado. Ya puede entrar con su correo y contraseña.');
    }

    public function updateCurator(Request $request, \App\Models\User $user)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless(! $user->institution_id && $user->hasRole(\App\Models\Role::DEPURADOR), 404);
        if ($request->has('toggle')) {
            $user->update(['is_active' => ! $user->is_active]);
            return back()->with('success', $user->is_active ? 'Depurador activado.' : 'Depurador desactivado: ya no puede entrar.');
        }
        $data = $this->curatorData($request, $user);
        if (empty($data['password'])) unset($data['password']);
        $user->update($data);

        return back()->with('success', 'Depurador actualizado.');
    }

    private function curatorData(Request $request, ?\App\Models\User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'paternal_surname' => 'nullable|string|max:120',
            'maternal_surname' => 'nullable|string|max:120',
            'email' => ['required', 'email', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ], ['email.unique' => 'Ya existe una cuenta con ese correo.', 'password.required' => 'Escribe una contraseña.', 'password.min' => 'La contraseña debe tener al menos 8 caracteres.']);
        $data['email'] = mb_strtolower($data['email']);
        foreach (['name', 'paternal_surname', 'maternal_surname'] as $k) {
            $data[$k] = isset($data[$k]) ? mb_strtoupper(trim($data[$k])) : null;
        }
        return $data;
    }

    /** Archivo del banco: lo puede abrir cualquier usuario con sesión (se adjunta a tareas del Classroom). */
    public function file(Request $request, BankResource $resource)
    {
        abort_unless($resource->path && Storage::disk('local')->exists($resource->path), 404);

        return $request->boolean('download')
            ? Storage::disk('local')->download($resource->path, $resource->file_name ?? basename($resource->path))
            : Storage::disk('local')->response($resource->path, $resource->file_name ?? basename($resource->path));
    }

    /** Lleva la cuenta de cuántas veces se ha usado algo del banco. */
    public function used(Request $request)
    {
        $data = $request->validate(['resources' => 'array', 'resources.*' => 'integer', 'questions' => 'array', 'questions.*' => 'integer']);
        if (! empty($data['resources'])) BankResource::whereIn('id', $data['resources'])->increment('uses');
        if (! empty($data['questions'])) BankQuestion::whereIn('id', $data['questions'])->increment('uses');

        return response()->json(['ok' => true]);
    }

    /** ?clase=ID (desde el Classroom): si no se eligió materia, se busca la de esa clase. */
    private function classSubject(Request $request): void
    {
        if ($request->filled('clase') && ! $request->has('materia')) {
            $class = GroupSubject::with('subject:id,name')->find($request->integer('clase'));
            if ($class && \App\Support\Access::canManageClass($request->user(), $class)) {
                $request->query->set('materia', $this->clean((string) $class->subject?->name));
            }
        }
    }

    /** Materias del docente en el ciclo actual (con su nivel), para capturar y buscar. */
    private function mySubjects(Request $request): array
    {
        $teacher = $request->user()->teacher;
        if (! $teacher) {
            // El superadministrador sube a cualquier materia del catálogo de las instituciones
            return $request->user()->isSuperAdmin()
                ? \App\Models\Subject::withoutGlobalScopes()->whereNull('subjects.deleted_at')->with(['grade' => fn ($q) => $q->withoutGlobalScopes()])->get()
                    ->map(fn ($s) => ['value' => $this->clean((string) $s->name), 'level' => $s->grade?->level])
                    ->filter(fn ($s) => $s['value'] !== '')->unique(fn ($s) => $s['value'])->sortBy('value')->values()->all()
                : [];
        }
        $year = SchoolYear::current();

        return GroupSubject::with(['subject:id,name', 'group.grade'])->where('teacher_id', $teacher->id)
            ->whereHas('group', fn ($q) => $q->where('school_year_id', $year?->id))->get()
            ->map(fn ($c) => ['value' => $this->clean((string) $c->subject?->name), 'level' => $c->group?->grade?->level])
            ->filter(fn ($s) => $s['value'] !== '')->unique('value')->sortBy('value')->values()->all();
    }

    private function allSubjects(): array
    {
        return BankResource::distinct()->pluck('subject')->merge(BankQuestion::distinct()->pluck('subject'))
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /** Materias y temas en MAYÚSCULAS y sin espacios dobles, para que no se repitan escritos distinto. */
    private function clean(string $v): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $v)));
    }
}
