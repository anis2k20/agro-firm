<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template rendered on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version from the Vite manifest.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the shared prop allowlist.
     *
     * Only the authenticated user identity, permission names, flash messages,
     * locale and application name are shared. The framework adds the
     * validation error bag on top of this list (required by Inertia forms).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'role' => $user->getRoleNames()->first(),
                ],
                'permissions' => fn (): array => $user === null
                    ? []
                    : $user->getAllPermissions()->pluck('name')->values()->all(),
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('status'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
            'locale' => app()->getLocale(),
            'appName' => fn (): ?string => Setting::value('farm_name', config('app.name')),
        ]);
    }
}
