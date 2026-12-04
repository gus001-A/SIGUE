<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use App\Support\Options;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Administración de usuarios (MOD-CON-001). Cada usuario tiene un solo rol.
 *
 *  - Institucional (/configuracion/usuarios): usuarios de la institución activa.
 *  - Global (/sigue/usuarios, superadministrador): usuarios de todas las instituciones y las
 *    cuentas globales (administradores generales y depuradores del banco, sin institución).
 */
class UserController extends Controller
{
    /** Roles que no pertenecen a ninguna institución. */
    private const GLOBALES = [Role::SUPERADMIN, Role::DEPURADOR];

    private function global(): bool
    {
        return request()->routeIs('superadmin.*');
    }

    public function index(Request $request)
    {
        $global = $this->global();

        $items = User::with('roles:id,slug,name', 'institution:id,name')
            ->when(! $global, fn ($q) => $q->where('institution_id', Tenant::id())
                ->when(Tenant::campusId(), fn ($q, $c) => $q->where(fn ($w) => $w->whereNull('campus_id')->orWhere('campus_id', $c))))
            ->orderBy('name')->get();
        $campusNames = Campus::withoutGlobalScopes()->whereIn('id', $items->pluck('campus_id')->filter()->unique())->pluck('name', 'id');

        return Inertia::render('Admin/Usuarios/Index', [
            'global' => $global,
            'items' => $items->map(fn ($u) => [
                ...$u->only(['id', 'name', 'paternal_surname', 'maternal_surname', 'email', 'phone', 'is_active', 'campus_id', 'institution_id']),
                'full_name' => $u->full_name,
                'roles' => $u->roles->pluck('slug'),
                'role_names' => $u->roles->pluck('name'),
                'campus' => $u->campus_id ? $campusNames[$u->campus_id] ?? null : null,
                'institution' => $u->institution?->name,
                'last_login' => $u->last_login_at?->format('d/m/Y H:i'),
            ]),
            'filters' => [],
            'options' => [
                'roles' => $this->assignableRoles(),
                'globales' => self::GLOBALES,
                'campuses' => $global ? [] : Options::campuses(),
                'institutions' => $global ? Institution::orderBy('name')->get(['id', 'name'])->map(fn ($i) => [
                    'value' => $i->id, 'label' => $i->name,
                    'campuses' => Campus::withoutGlobalScopes()->where('institution_id', $i->id)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name'])
                        ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->all(),
                ])->all() : [],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = $data['password'] ?? Str::password(10, symbols: false);

        $user = User::create([
            ...collect($data)->except(['roles', 'password'])->all(),
            'password' => $password,
            'must_change_password' => empty($data['password']),
        ]);
        $user->roles()->sync($this->roleIds($data['roles']));

        return back()->with('success', 'Usuario creado.' . (empty($data['password']) ? " Contraseña temporal: {$password}" : ''));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureCanManage($user);
        $data = $this->validated($request, $user);
        $self = $user->id === $request->user()->id;
        // A uno mismo no se le cambia el rol ni la institución (no se quita la administración).
        if ($self) {
            unset($data['institution_id'], $data['campus_id']);
        }

        $user->update(collect($data)->except(['roles', 'password'])->all()
            + (! empty($data['password']) ? ['password' => $data['password']] : []));
        if (! $self) {
            $user->roles()->sync($this->roleIds($data['roles']));
        }

        return back()->with('success', 'Usuario actualizado.');
    }

    public function toggle(Request $request, User $user)
    {
        $this->ensureCanManage($user);
        abort_if($user->id === $request->user()->id, 422, 'No puedes desactivar tu propia cuenta.');
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Usuario activado.' : 'Usuario desactivado.');
    }

    public function resetPassword(User $user)
    {
        $this->ensureCanManage($user);
        $password = Str::password(10, symbols: false);
        $user->update(['password' => $password, 'must_change_password' => true]);

        return back()->with('success', "Contraseña restablecida. Temporal: {$password}");
    }

    private function ensureCanManage(User $user): void
    {
        if ($this->global()) {
            return;
        }
        abort_unless($user->institution_id === Tenant::id(), 404);
        // No se administran usuarios asignados a otro plantel.
        abort_if(Tenant::campusId() && $user->campus_id && $user->campus_id !== Tenant::campusId(), 403, 'El usuario pertenece a otro plantel.');
    }

    /** En la vista institucional no se asignan los roles globales. */
    private function allowedSlugs(): array
    {
        return Role::when(! $this->global(), fn ($q) => $q->whereNotIn('slug', self::GLOBALES))->pluck('slug')->all();
    }

    private function assignableRoles(): array
    {
        return Role::whereIn('slug', $this->allowedSlugs())->orderBy('level')->get()
            ->map(fn ($r) => ['value' => $r->slug, 'label' => $r->name, 'description' => $r->description])->all();
    }

    private function roleIds(array $slugs): array
    {
        return Role::whereIn('slug', $slugs)->whereIn('slug', $this->allowedSlugs())->pluck('id')->all();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $global = $this->global();
        $rol = $request->input('roles.0');
        $esGlobal = in_array($rol, self::GLOBALES, true);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'paternal_surname' => 'nullable|string|max:120',
            'maternal_surname' => 'nullable|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'digits:10'],
            'is_active' => 'boolean',
            'roles' => 'required|array|size:1',
            'roles.*' => Rule::in($this->allowedSlugs()),
            'password' => 'nullable|string|min:8',
            ...($global ? [
                'institution_id' => [$esGlobal ? 'nullable' : 'required', Rule::exists('institutions', 'id')],
                'campus_id' => ['nullable', Rule::exists('campuses', 'id')->where('institution_id', $request->input('institution_id'))],
            ] : [
                'campus_id' => ['nullable', Rule::in(array_filter([Tenant::campusId()]))],
            ]),
        ], [
            'roles.required' => 'Elige el rol del usuario.', 'roles.size' => 'Elige un solo rol.',
            'institution_id.required' => 'Elige la institución del usuario.', 'email.unique' => 'Ya existe una cuenta con ese correo.',
        ], ['institution_id' => 'institución', 'campus_id' => 'plantel']);

        $data['email'] = mb_strtolower($data['email']);
        if ($global) {
            // Las cuentas globales (administrador general, depurador) no pertenecen a ninguna institución.
            if ($esGlobal) {
                $data['institution_id'] = null;
                $data['campus_id'] = null;
            }
        } else {
            $data['institution_id'] = Tenant::id();
        }

        return $data;
    }
}
