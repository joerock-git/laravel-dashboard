<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ModuleRegistry;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user'              => fn () => $request->user()?->only(['id', 'name', 'email']),
                'roles'             => fn () => $request->user()?->getRoleNames() ?? [],
                'isAdmin'           => fn () => (bool) $request->user()?->isAdmin(),
                'department'        => fn () => $request->user()?->department?->only(['id', 'code', 'name']),
                'modulePermissions' => fn () => $this->modulePermissions($request),
                'modules'           => fn () => $request->user() ? $this->homeModules($request->user()) : [],
            ],
            'notifications' => [
                'unread' => fn () => Notifier::unreadCount($request->user()?->id),
                'latest' => fn () => Notifier::latest($request->user()?->id),
            ],
            'display' => [
                'fontSizePx' => 16,
                'theme'      => fn () => $request->user()?->theme ?? 'light',
                'avatarUrl'  => null,
            ],
            'upload' => ['maxMb' => 10],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                'info'    => fn () => $request->session()->get('info'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ]);
    }

    /** null = admin (ผ่านทุกอย่าง) · ไม่งั้นได้ { module: { action: true } } */
    private function modulePermissions(Request $request): ?array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }
        if ($user->isAdmin()) {
            return null;
        }

        $result = [];
        foreach ($user->getAllPermissions() as $p) {
            [$module, $action] = array_pad(explode('.', $p->name, 2), 2, null);
            if ($action !== null) {
                $result[$module][$action] = true;
            }
        }

        return $result;
    }

    private function homeModules(User $user): array
    {
        if ($user->isAdmin()) {
            return ModuleRegistry::forHome();
        }
        $perms = $user->getAllPermissions()->pluck('name');

        return array_values(array_filter(ModuleRegistry::forHome(), fn ($m) => $perms->contains($m['key'].'.view')));
    }
}
