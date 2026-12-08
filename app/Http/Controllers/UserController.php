<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\College;
use App\Models\Employee;
use App\Models\LoginHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /**
     * Users the current user may manage.
     *
     * Non-Super-Admins see only:
     *  - users of the colleges in their scope, and (Trust Admins only) trust-level users of their own trust;
     *  - users whose most powerful role is strictly LESS powerful than their own
     *    (never peers, never superiors; v1.0.1 fix: a College Admin can no longer reach the Trust Admin).
     */
    protected function scoped()
    {
        $me = auth()->user();
        $q = User::query()->with(['roles', 'college']);
        if (! $me->isSuperAdmin()) {
            $ids = array_values(array_filter(Tenancy::scopeIds() ?? []));
            $trustLevel = $me->isTrustLevelAdmin();
            $q->where(function ($w) use ($ids, $me, $trustLevel) {
                $w->whereIn('college_id', $ids ?: [0]);
                if ($trustLevel) {
                    $w->orWhere(fn ($x) => $x->whereNull('college_id')->where('trust_id', $me->trust_id));
                }
            })->whereDoesntHave('roles', fn ($r) => $r->where('level', '<=', $me->roleLevel()));
        } elseif ($active = Tenancy::activeCollegeId()) {
            $q->where(fn ($w) => $w->where('college_id', $active)->orWhereNull('college_id'));
        }

        return $q;
    }

    /** Roles the current user may assign (not more powerful than their own). */
    protected function assignableRoles()
    {
        $me = auth()->user();
        $minLevel = $me->isSuperAdmin() ? 0 : ($me->roles->min('level') ?? 99);

        return Role::where('level', $me->isSuperAdmin() ? '>=' : '>', $minLevel)->orderBy('level')->get();
    }

    public function index(Request $request)
    {
        $users = $this->scoped()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')->orWhere('username', 'like', '%'.$request->q.'%')))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('roles.id', $request->role)))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')->paginate($this->perPage())->withQueryString();

        return view('users.index', ['users' => $users, 'roles' => Role::orderBy('level')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles(), 'colleges' => College::orderBy('name')->get(),
            'employees' => Employee::orderBy('first_name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data + ['must_change_password' => $request->boolean('must_change_password', true)]);
        $user->roles()->sync($request->input('roles', []));
        ActivityLogger::log('users', 'create', "User {$user->email} created", $user, ['roles' => $user->roles->pluck('slug')], $user->college_id);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $this->authorizeUser($user);

        return view('users.form', ['user' => $user->load('roles'), 'roles' => $this->assignableRoles(), 'colleges' => College::orderBy('name')->get(),
            'employees' => Employee::orderBy('first_name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeUser($user);
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === auth()->id()) {
            unset($data['is_active']); // cannot deactivate yourself
        }
        $user->update($data);
        if ($user->id !== auth()->id()) {
            $user->roles()->sync($request->input('roles', []));
        }
        ActivityLogger::log('users', 'update', "User {$user->email} updated", $user, ['roles' => $user->fresh()->roles->pluck('slug')], $user->college_id);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $this->authorizeUser($user);
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own account.');
        $user->update(['is_active' => false]);
        $user->delete();
        ActivityLogger::log('users', 'delete', "User {$user->email} deleted", $user, [], $user->college_id);

        return back()->with('success', 'User deleted.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->authorizeUser($user);
        $request->validate(['password' => ['nullable', Password::min(8)->letters()->numbers()]]);
        $temp = $request->input('password') ?: 'Cs@'.Str::upper(Str::random(3)).random_int(1000, 9999);
        $user->forceFill(['password' => $temp, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        ActivityLogger::log('users', 'reset_password', "Password reset for {$user->email}", $user, [], $user->college_id);

        return back()->with('success', "Password for {$user->name} reset. Temporary password: {$temp} (user must change it at next login).");
    }

    public function toggle(User $user)
    {
        $this->authorizeUser($user);
        abort_if($user->id === auth()->id(), 422, 'You cannot deactivate your own account.');
        $user->update(['is_active' => ! $user->is_active]);
        ActivityLogger::log('users', 'toggle', "User {$user->email} ".($user->is_active ? 'activated' : 'deactivated'), $user, [], $user->college_id);

        return back()->with('success', 'User '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function loginHistory(Request $request)
    {
        $userIds = $this->scoped()->pluck('id');
        $rows = LoginHistory::with('user')
            ->where(fn ($q) => $q->whereIn('user_id', $userIds)->when(auth()->user()->isSuperAdmin(), fn ($x) => $x->orWhereNull('user_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('login', 'like', '%'.$request->q.'%'))
            ->latest('id')->paginate(30)->withQueryString();

        return view('users.login-history', compact('rows'));
    }

    public function activityLogs(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->module))
            ->when($request->filled('q'), fn ($q) => $q->where('description', 'like', '%'.$request->q.'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id')->paginate(30)->withQueryString();
        $modules = ActivityLog::query()->distinct()->orderBy('module')->pluck('module');

        return view('users.activity', compact('logs', 'modules'));
    }

    public function roles()
    {
        return view('users.roles', ['roles' => Role::withCount(['users', 'permissions'])->orderBy('level')->get()]);
    }

    public function editRole(Role $role)
    {
        abort_if($role->slug === 'super-admin', 403, 'Super Admin always has every permission.');

        return view('users.role-permissions', ['role' => $role->load('permissions'), 'modules' => Permission::orderBy('module')->orderBy('slug')->get()->groupBy('module')]);
    }

    public function updateRole(Request $request, Role $role)
    {
        abort_if($role->slug === 'super-admin', 403);
        $request->validate(['permissions' => ['array'], 'permissions.*' => ['integer', 'exists:permissions,id']]);
        $role->permissions()->sync($request->input('permissions', []));
        ActivityLogger::log('roles', 'update', "Permissions of role {$role->name} updated", $role, ['permissions' => $role->permissions()->pluck('slug')]);

        return redirect()->route('roles.index')->with('success', "Permissions for {$role->name} saved.");
    }

    protected function authorizeUser(User $user): void
    {
        abort_unless($this->scoped()->whereKey($user->id)->exists() || $user->id === auth()->id(), 403);
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        $collegeIds = College::pluck('id')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user?->id)],
            'username' => ['nullable', 'alpha_dash', 'max:60', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'college_id' => [auth()->user()->isSuperAdmin() ? 'nullable' : 'required', Rule::in($collegeIds)],
            'employee_id' => ['nullable', Rule::in(Employee::pluck('id')->all())],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in($this->assignableRoles()->pluck('id')->all())],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['trust_id'] = $data['college_id'] ? College::find($data['college_id'])?->trust_id : (auth()->user()->isSuperAdmin() ? null : auth()->user()->trust_id);
        $isTrustAdmin = Role::whereIn('id', $request->input('roles', []))->where('slug', 'trust-admin')->exists();
        if ($isTrustAdmin && ! $data['trust_id']) {
            $data['trust_id'] = auth()->user()->trust_id ?? \App\Models\Trust::value('id');
        }
        unset($data['roles']);

        return $data;
    }
}
