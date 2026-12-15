<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => $this->roles(),
            'user' => new User(['locale' => 'bn', 'is_active' => true]),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();
        $role = $validated['role'];
        unset($validated['role']);

        DB::transaction(function () use ($validated, $role): void {
            $user = User::create($validated);
            $user->syncRoles([$role]);

            AuditLogger::log('user.created', $user, [], $this->auditPayload($user));
        });

        return redirect()
            ->route('users.index')
            ->with('status', __('admin.messages.user_created'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'roles' => $this->roles(),
            'user' => $user->load('roles'),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();
        $role = $validated['role'];
        unset($validated['role']);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($user, $validated, $role): void {
            $oldValues = $this->auditPayload($user);

            $user->update($validated);
            $user->syncRoles([$role]);
            $user->refresh();

            AuditLogger::log('user.updated', $user, $oldValues, $this->auditPayload($user));
        });

        return redirect()
            ->route('users.index')
            ->with('status', __('admin.messages.user_updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $oldValues = $this->auditPayload($user);
            $user->syncRoles([]);
            $user->delete();

            AuditLogger::log('user.deleted', $user, $oldValues, []);
        });

        return redirect()
            ->route('users.index')
            ->with('status', __('admin.messages.user_deleted'));
    }

    /**
     * @return list<string>
     */
    private function roles(): array
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'locale' => $user->locale,
            'is_active' => (bool) $user->is_active,
            'roles' => $user->getRoleNames()->values()->all(),
        ];
    }
}
