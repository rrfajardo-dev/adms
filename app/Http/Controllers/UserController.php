<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\Rank;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Higher number means a more privileged HR role. */
    private const ROLE_RANK = [
        'super admin' => 4,
        'admin'       => 3,
        'editor'      => 2,
        'user'        => 1,
    ];

    public function list()
    {
        $users = User::with(['rank', 'office'])
            ->orderByDesc('rank_id')
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();

        return view('user.list', compact('users'));
    }

    public function new()
    {
        return view('user.new', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validatedUserData($request);
        $role = $validated['role'] ?? 'user';
        unset($validated['role']);
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);
        $user->syncRoles([$role]);

        app(AuditLogger::class)->record(
            'user.created',
            "Created HR user {$user->email}",
            ['email' => $user->email, 'status' => $user->status, 'role' => $role],
            $user,
        );

        return redirect()->route('user/list')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        return view('user.show', [
            'user' => $user->load(['rank', 'office']),
        ]);
    }

    public function edit(User $user)
    {
        return view('user.new', array_merge($this->formData($user), compact('user')));
    }

    public function update(Request $request, User $user)
    {
        $validated = $this->validatedUserData($request, $user);
        $role = $validated['role'] ?? null;
        unset($validated['role']);

        if (blank($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        $previousRole = $this->currentRoleName($user);

        $user->update($validated);

        if ($role && $role !== $previousRole) {
            $user->syncRoles([$role]);

            app(AuditLogger::class)->record(
                'user.role_changed',
                "Changed role of HR user {$user->email} from {$previousRole} to {$role}",
                ['email' => $user->email, 'old_role' => $previousRole, 'new_role' => $role],
                $user,
            );
        }

        app(AuditLogger::class)->record(
            'user.updated',
            "Updated HR user {$user->email}",
            ['email' => $user->email, 'status' => $user->status, 'role' => $role ?: $previousRole],
            $user,
        );

        return redirect()->route('user/list')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $email = $user->email;
        $userId = $user->id;
        $user->delete();

        app(AuditLogger::class)->record(
            'user.deleted',
            "Deleted HR user {$email}",
            ['email' => $email, 'user_id' => $userId],
        );

        return redirect()->route('user/list')->with('success', 'User deleted successfully.');
    }

    private function formData(?User $user = null): array
    {
        $actor = request()->user();
        $assignable = $this->assignableRoles($actor);
        $currentRole = $user ? $this->currentRoleName($user) : 'user';

        return [
            'ranks'          => Rank::orderBy('id')->get(),
            'offices'        => Office::orderBy('id')->get(),
            'roles'          => $assignable,
            'currentRole'    => $currentRole,
            'canAssignRole'  => $assignable->contains(fn (Role $role) => $role->name === $currentRole)
                || (! $user && $assignable->isNotEmpty()),
        ];
    }

    private function validatedUserData(Request $request, ?User $user = null): array
    {
        $passwordRules = $user
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        $assignable = $this->assignableRoles($request->user())->pluck('name')->all();
        $currentRole = $user ? $this->currentRoleName($user) : null;
        $canChangeRole = $assignable !== [] && ($user === null || in_array($currentRole, $assignable, true));

        $rules = [
            'acct_nr' => ['required', 'string', 'max:255'],
            'fname' => ['required', 'string', 'max:255'],
            'mname' => ['required', 'string', 'max:255'],
            'lname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'office_id' => ['nullable', 'integer', 'exists:offices,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'qual' => ['nullable', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['Male', 'Female', 'Other'])],
            'bdate' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'password' => $passwordRules,
        ];

        if ($canChangeRole) {
            $rules['role'] = ['required', 'string', Rule::in($assignable)];
        }

        $validated = $request->validate($rules);

        if ($canChangeRole && $user && ($validated['role'] ?? null) !== $currentRole) {
            $this->guardLastSuperAdmin($user, $validated['role']);
        }

        return $validated;
    }

    /** @return Collection<int, Role> */
    private function assignableRoles(?User $actor): Collection
    {
        if (! $actor?->can('assign role')) {
            return collect();
        }

        $actorRank = $this->roleRank($actor);

        return Role::query()
            ->where('guard_name', 'web')
            ->get()
            ->filter(fn (Role $role) => (self::ROLE_RANK[$role->name] ?? 0) <= $actorRank)
            ->sortByDesc(fn (Role $role) => self::ROLE_RANK[$role->name] ?? 0)
            ->values();
    }

    private function currentRoleName(User $user): string
    {
        $roles = $user->getRoleNames()->map(fn ($role) => strtolower($role));

        foreach (array_keys(self::ROLE_RANK) as $role) {
            if ($roles->contains($role)) {
                return $role;
            }
        }

        return 'user';
    }

    private function roleRank(User $user): int
    {
        return $user->getRoleNames()
            ->map(fn ($role) => self::ROLE_RANK[strtolower($role)] ?? 0)
            ->max() ?? 0;
    }

    private function guardLastSuperAdmin(User $user, string $newRole): void
    {
        if (! $user->hasRole('super admin') || $newRole === 'super admin') {
            return;
        }

        $remaining = User::role('super admin')->where('id', '!=', $user->id)->count();

        if ($remaining === 0) {
            throw ValidationException::withMessages([
                'role' => 'The last super admin cannot be assigned a different role.',
            ]);
        }
    }
}
