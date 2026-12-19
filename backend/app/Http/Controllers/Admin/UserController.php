<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();
        $canUpdate = $actor->can('users.update');
        $canDelete = $actor->can('users.delete');

        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(15)
            ->through(function (User $user) use ($actor, $canUpdate, $canDelete): array {
                $role = $user->getRoleNames()->first();
                $row = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'role_label' => $role !== null ? __('admin.roles.'.$role) : '—',
                    'locale' => $user->locale,
                    'locale_label' => strtoupper((string) $user->locale),
                    'is_active' => (bool) $user->is_active,
                ];

                if ($canUpdate) {
                    $row['edit_url'] = route('users.edit', $user);
                }

                if ($canDelete && $actor->isNot($user)) {
                    $row['destroy_url'] = route('users.destroy', $user);
                }

                return $row;
            });

        return Inertia::render('Users/Index', [
            'title' => __('admin.users.title'),
            'records' => $users,
            'can' => [
                'create' => $actor->can('users.create'),
                'update' => $canUpdate,
                'delete' => $canDelete,
            ],
            'urls' => [
                'index' => route('users.index'),
                'create' => route('users.create'),
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', User::class);

        return Inertia::render('Users/Create', [
            'title' => __('admin.users.create_title'),
            'roles' => $this->roles(),
            'record' => [
                'name' => '',
                'email' => '',
                'role' => '',
                'locale' => 'bn',
                'is_active' => true,
            ],
            'urls' => [
                'store' => route('users.store'),
                'index' => route('users.index'),
            ],
            'labels' => $this->labels(),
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

    public function edit(User $user): InertiaResponse
    {
        $this->authorize('update', $user);

        $role = $user->getRoleNames()->first();

        return Inertia::render('Users/Edit', [
            'title' => __('admin.users.edit_title'),
            'roles' => $this->roles(),
            'record' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role,
                'locale' => $user->locale,
                'is_active' => (bool) $user->is_active,
            ],
            'urls' => [
                'update' => route('users.update', $user),
                'index' => route('users.index'),
            ],
            'labels' => $this->labels(),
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
     * @return list<array{value: string, label: string}>
     */
    private function roles(): array
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (string $role): array => [
                'value' => $role,
                'label' => __('admin.roles.'.$role),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function labels(): array
    {
        return [
            'new' => __('admin.users.new'),
            'create_title' => __('admin.users.create_title'),
            'edit_title' => __('admin.users.edit_title'),
            'name' => __('admin.users.name'),
            'email' => __('admin.users.email'),
            'password' => __('admin.users.password'),
            'password_confirmation' => __('admin.users.password_confirmation'),
            'password_hint' => __('admin.users.password_hint'),
            'role' => __('admin.users.role'),
            'locale' => __('admin.users.locale'),
            'is_active' => __('admin.users.is_active'),
            'status' => __('admin.common.status'),
            'actions' => __('admin.common.actions'),
            'edit' => __('admin.common.edit'),
            'delete' => __('admin.common.delete'),
            'save' => __('admin.common.save'),
            'cancel' => __('admin.common.cancel'),
            'back' => __('admin.common.back'),
            'active' => __('admin.common.active'),
            'inactive' => __('admin.common.inactive'),
            'no_records' => __('admin.common.no_records'),
            'confirm_delete' => __('admin.common.confirm_delete'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
            'bangla' => __('admin.common.bangla'),
            'english' => __('admin.common.english'),
        ];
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
