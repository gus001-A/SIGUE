<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupSubject;
use App\Models\Message;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Mensajería interna: docentes ↔ padres, solicitudes de reunión y comunicados. */
class MessageController extends Controller
{
    /**
     * Mensajería en tiempo real (estilo chat): la página carga la bandeja y el chat
     * se mantiene al día con sondeo incremental (solo trae lo nuevo).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // La app (/app/mensajes) usa la misma información con una vista tipo app móvil
        return Inertia::render($request->routeIs('app.*') ? 'App/Mensajes' : 'Mensajes/Index', [
            'me' => $user->id,
            'open' => $request->integer('conversacion') ?: null,
            'to' => $request->integer('para') ?: null, // ?para=ID: abre "Nuevo mensaje" con esa persona ya elegida
            'recipients' => $this->recipients($user),
            'students' => $this->contextStudents($user),
            'kinds' => collect(Message::KINDS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
            'teacherApp' => $user->hasPermission('docencia.usar') && ! $user->student && ! $user->guardian,
        ]);
    }

    /** Bandeja: conversaciones donde participa el usuario, con último mensaje y no leídos. */
    public function conversations(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('buscar', ''));

        // El tutor también ve (solo lectura) las conversaciones de sus hijos
        $kids = $this->childUserIds($user);
        $threads = Message::with(['sender:id,name,paternal_surname,maternal_surname', 'recipient:id,name,paternal_surname,maternal_surname', 'student:id,name,paternal_surname'])
            ->whereNull('parent_id')
            ->where(fn ($w) => $w->where('sender_id', $user->id)->orWhere('recipient_id', $user->id)
                ->when($kids, fn ($k) => $k->orWhereIn('sender_id', $kids)->orWhereIn('recipient_id', $kids)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('subject', 'like', "%{$search}%")
                ->orWhereHas('sender', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('paternal_surname', 'like', "%{$search}%"))
                ->orWhereHas('recipient', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('paternal_surname', 'like', "%{$search}%"))))
            ->latest('updated_at')->limit(80)->get();

        $ids = $threads->pluck('id');
        $last = Message::whereIn('id', Message::selectRaw('MAX(id)')->where(fn ($w) => $w->whereIn('id', $ids)->orWhereIn('parent_id', $ids))
            ->groupByRaw('COALESCE(parent_id, id)'))->get()->keyBy(fn ($m) => $m->parent_id ?? $m->id);
        $unread = Message::selectRaw('COALESCE(parent_id, id) as t, COUNT(*) as n')
            ->where(fn ($w) => $w->whereIn('id', $ids)->orWhereIn('parent_id', $ids))
            ->where('recipient_id', $user->id)->whereNull('read_at')->groupByRaw('COALESCE(parent_id, id)')->pluck('n', 't');

        return response()->json([
            'conversations' => $threads->map(function ($t) use ($user, $last, $unread) {
                $watch = $t->sender_id !== $user->id && $t->recipient_id !== $user->id; // conversación de un hijo
                $other = $t->sender_id === $user->id ? $t->recipient : $t->sender;
                $lm = $last[$t->id] ?? $t;
                $name = $watch ? $t->sender?->full_name . ' ↔ ' . $t->recipient?->full_name : $other?->full_name;
                return [
                    'id' => $t->id, 'subject' => $t->subject, 'kind' => $t->kind, 'kind_label' => Message::KINDS[$t->kind] ?? 'Mensaje',
                    'other' => $name, 'other_initials' => $this->initials($watch ? $t->sender?->full_name : $other?->full_name), 'watch' => $watch,
                    'student' => $t->student?->full_name,
                    'last' => mb_strimwidth($lm->body, 0, 90, '…'), 'last_mine' => $lm->sender_id === $user->id,
                    'last_at' => $lm->created_at?->toIso8601String(), 'unread' => (int) ($unread[$t->id] ?? 0),
                ];
            })->values(),
            'unread' => Message::where('recipient_id', $user->id)->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Mensajes de una conversación. Con ?desde=ID solo devuelve los nuevos (sondeo).
     * Con ?leer=1 marca como leídos los recibidos.
     */
    public function feed(Request $request, Message $message)
    {
        $user = $request->user();
        $thread = $message->parent_id ? $message->parent : $message;
        $kids = $this->childUserIds($user);
        $watch = $thread->sender_id !== $user->id && $thread->recipient_id !== $user->id;
        abort_unless(! $watch || in_array($thread->sender_id, $kids, true) || in_array($thread->recipient_id, $kids, true), 403);
        $since = $request->integer('desde');

        if (! $watch && $request->boolean('leer', true)) {
            Message::where(fn ($w) => $w->whereKey($thread->id)->orWhere('parent_id', $thread->id))
                ->where('recipient_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        $items = Message::with('sender:id,name,paternal_surname')
            ->where(fn ($w) => $w->whereKey($thread->id)->orWhere('parent_id', $thread->id))
            ->when($since, fn ($q) => $q->where('id', '>', $since))
            ->orderBy('id')->get();

        $otherId = $thread->sender_id === $user->id ? $thread->recipient_id : $thread->sender_id;
        // Hasta qué mensaje mío ya leyó la otra persona (palomitas azules)
        $seenUpTo = Message::where(fn ($w) => $w->whereKey($thread->id)->orWhere('parent_id', $thread->id))
            ->where('sender_id', $user->id)->whereNotNull('read_at')->max('id');
        $typing = cache()->get("msg-typing:{$thread->id}:{$otherId}");

        $other = $thread->sender_id === $user->id ? $thread->recipient : $thread->sender;

        return response()->json([
            'thread' => [
                'id' => $thread->id, 'subject' => $thread->subject, 'kind' => $thread->kind, 'kind_label' => Message::KINDS[$thread->kind] ?? 'Mensaje',
                'meeting_at' => $thread->meeting_at?->format('d/m/Y H:i'), 'student' => $thread->student?->full_name,
                'other' => $watch ? $thread->sender?->full_name . ' ↔ ' . $thread->recipient?->full_name : $other?->full_name,
                'other_initials' => $this->initials($watch ? $thread->sender?->full_name : $other?->full_name),
                'readonly' => $watch, // el tutor solo consulta las conversaciones de su hijo
            ],
            'items' => $items->map(fn ($m) => $this->bubble($m, $watch ? (int) collect($kids)->first(fn ($k) => in_array($k, [$thread->sender_id, $thread->recipient_id], true)) : $user->id))->values(),
            'seen_up_to' => $seenUpTo,
            'typing' => $typing && now()->diffInSeconds($typing, true) < 6 ? ($other?->name ?? 'La otra persona') : null,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $allowed = collect($this->recipients($user))->pluck('value')->all();

        $data = $request->validate([
            'recipient_id' => ['required', Rule::in($allowed)],
            'student_id' => 'nullable|integer',
            'kind' => ['required', Rule::in(array_keys(Message::KINDS))],
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:5000',
            'meeting_at' => 'nullable|date|after:now',
        ]);

        $m = Message::create($data + ['sender_id' => $user->id, 'institution_id' => Tenant::id()]);

        Notifier::send($m->recipient_id, $m->kind === 'reunion' ? 'reunion' : 'mensaje',
            ($m->kind === 'reunion' ? 'Solicitud de reunión: ' : 'Nuevo mensaje: ') . $m->subject,
            'De ' . $user->full_name, route('mensajes.index', ['conversacion' => $m->id]), $m);

        return $request->wantsJson()
            ? response()->json(['id' => $m->id])
            : redirect()->route('mensajes.index', ['conversacion' => $m->id])->with('success', 'Mensaje enviado.');
    }

    /** Enlaces antiguos (notificaciones) abren la conversación en el chat. */
    public function show(Message $message)
    {
        return redirect()->route('mensajes.index', ['conversacion' => $message->parent_id ?? $message->id]);
    }

    public function reply(Request $request, Message $message)
    {
        $user = $request->user();
        $thread = $message->parent_id ? $message->parent : $message;
        $this->authorizeThread($thread, $user->id);

        $data = $request->validate(['body' => 'required|string|max:5000']);
        $to = $thread->sender_id === $user->id ? $thread->recipient_id : $thread->sender_id;

        $m = Message::create([
            'institution_id' => $thread->institution_id, 'sender_id' => $user->id, 'recipient_id' => $to,
            'parent_id' => $thread->id, 'kind' => $thread->kind, 'subject' => 'RE: ' . $thread->subject,
            'body' => $data['body'], 'student_id' => $thread->student_id,
        ]);
        $thread->touch();
        cache()->forget("msg-typing:{$thread->id}:{$user->id}");

        Notifier::send($to, 'mensaje', 'Respuesta: ' . $thread->subject, 'De ' . $user->full_name, route('mensajes.index', ['conversacion' => $thread->id]), $thread);

        return $request->wantsJson()
            ? response()->json(['item' => $this->bubble($m->load('sender'), $user->id)])
            : back()->with('success', 'Respuesta enviada.');
    }

    /** "Está escribiendo…": se guarda unos segundos en caché. */
    public function typing(Request $request, Message $message)
    {
        $thread = $message->parent_id ? $message->parent : $message;
        $this->authorizeThread($thread, $request->user()->id);
        cache()->put("msg-typing:{$thread->id}:{$request->user()->id}", now(), 8);

        return response()->noContent();
    }

    private function bubble(Message $m, int $me): array
    {
        return [
            'id' => $m->id, 'body' => $m->body, 'mine' => $m->sender_id === $me, 'from' => $m->sender?->full_name,
            'at' => $m->created_at?->toIso8601String(), 'read' => (bool) $m->read_at,
        ];
    }

    private function initials(?string $name): string
    {
        $p = preg_split('/\s+/', trim((string) $name)) ?: [];
        return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
    }

    private function authorizeThread(Message $thread, int $userId): void
    {
        abort_unless($thread->sender_id === $userId || $thread->recipient_id === $userId, 403);
    }

    /**
     * Destinatarios permitidos según el perfil:
     * - personal administrativo: cualquier usuario de la institución;
     * - docentes: personal administrativo y tutores/alumnos de sus grupos;
     * - tutores: docentes de las clases de sus hijos y personal administrativo;
     * - alumnos: SOLO los docentes que les dan clase.
     */
    private function recipients(User $user): array
    {
        $staff = User::where('institution_id', Tenant::id())
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', [Role::DIRECTOR, Role::ADMIN]))->pluck('id');

        if ($user->hasPermission('dashboard.ver')) {
            $ids = User::where('institution_id', Tenant::id())->where('is_active', true)->pluck('id');
            // Alumnos, tutores y docentes son de un solo plantel: no se ofrecen los de otros planteles.
            if ($campus = Tenant::campusId()) {
                $other = fn ($model) => $model::withoutGlobalScopes()->where('institution_id', Tenant::id())
                    ->where('campus_id', '!=', $campus)->whereNotNull('user_id')->pluck('user_id');
                $ids = $ids->diff($other(Student::class)->merge($other(\App\Models\Guardian::class))->merge($other(\App\Models\Teacher::class)));
            }
        } else {
            // El alumno solo escribe a sus docentes; los demás perfiles también al personal administrativo.
            $soloAlumno = $user->hasPermission('portal.alumno') && ! $user->guardian && ! $user->hasPermission('docencia.usar');
            $ids = $soloAlumno ? collect() : collect($staff);
            $studentIds = $this->contextStudentIds($user);

            if ($user->hasPermission('docencia.usar') && $user->teacher) {
                $groupIds = GroupSubject::where('teacher_id', $user->teacher->id)->pluck('group_id');
                $sids = Student::whereHas('enrollments', fn ($q) => $q->whereIn('group_id', $groupIds)->where('status', 'autorizada'))->get();
                $ids = $ids->merge($sids->pluck('user_id'))->merge($sids->flatMap->guardianUserIds());
            }
            if ($studentIds) {
                $groupIds = \App\Models\Enrollment::whereIn('student_id', $studentIds)->where('status', 'autorizada')->pluck('group_id');
                $teacherUsers = GroupSubject::whereIn('group_id', $groupIds)->with('teacher:id,user_id')->get()->pluck('teacher.user_id');
                $ids = $ids->merge($teacherUsers);
                if (! $soloAlumno) {
                    $ids = $ids->merge(Group::whereIn('id', $groupIds)->with('tutor:id,user_id')->get()->pluck('tutor.user_id'));
                }
            }
        }

        return User::with('roles')->whereIn('id', $ids->filter()->unique())->where('id', '!=', $user->id)
            ->orderBy('name')->get()
            ->map(fn ($u) => ['value' => $u->id, 'label' => $u->full_name . ' · ' . ($u->roles->first()?->name ?? '')])
            ->values()->all();
    }

    /** Cuentas de usuario de los hijos del tutor (para consultar sus conversaciones). */
    private function childUserIds(User $user): array
    {
        if (! $user->guardian) {
            return [];
        }
        return $user->guardian->students()->whereNotNull('students.user_id')->pluck('students.user_id')->map(fn ($v) => (int) $v)->all();
    }

    private function contextStudentIds(User $user): array
    {
        $ids = [];
        if ($user->student) {
            $ids[] = $user->student->id;
        }
        if ($user->guardian) {
            $ids = array_merge($ids, $user->guardian->students()->pluck('students.id')->all());
        }
        return $ids;
    }

    private function contextStudents(User $user): array
    {
        $ids = $this->contextStudentIds($user);
        if (! $ids) {
            return [];
        }
        return Student::whereIn('id', $ids)->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->full_name])->all();
    }
}
