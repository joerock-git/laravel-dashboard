<?php

namespace App\Http\Middleware;

use App\Services\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ชั้นที่ 1: ตรวจสิทธิ์ก่อนเข้าทุก route
 *   Route::middleware('module:kpi')              → action ถอดจาก suffix ชื่อ route
 *   Route::middleware('module:kpi_result,approve') → บังคับ action ตรง ๆ
 */
class CheckModulePermission
{
    /** suffix ท้ายชื่อ route → action · ไม่ตรงตัวไหนเลย fallback ไปดู HTTP method */
    private const SUFFIX_MAP = [
        // view — อ่านอย่างเดียว รวมหน้าแสดงฟอร์มและการเปิดไฟล์หลักฐาน
        'index' => 'view', 'list' => 'view', 'show' => 'view', 'dashboard' => 'view',
        'create' => 'view', 'edit' => 'view',          // หน้าแสดงฟอร์ม
        'search' => 'view', 'history' => 'view', 'chart' => 'view', 'drilldown' => 'view',
        'summary' => 'view', 'compare' => 'view', 'preview' => 'view',
        'download' => 'view',                          // เปิดไฟล์หลักฐาน ≠ ส่งออกรายงาน
        // create
        'store' => 'create', 'import' => 'create', 'import-preview' => 'create',
        'attach' => 'create', 'duplicate' => 'create', 'copy' => 'create',
        // update
        'update' => 'update', 'toggle' => 'update', 'reorder' => 'update',
        'open' => 'update', 'close' => 'update', 'lock' => 'update', 'unlock' => 'update',
        'submit' => 'update', 'save' => 'update', 'save-draft' => 'update', 'recalculate' => 'update',
        // delete
        'destroy' => 'delete', 'detach' => 'delete', 'cancel' => 'delete',
        // approve
        'approve' => 'approve', 'reject' => 'approve', 'unapprove' => 'approve',
        'verify' => 'approve', 'send-back' => 'approve',
        // export
        'export' => 'export', 'export-excel' => 'export', 'export-pdf' => 'export',
    ];

    public function handle(Request $request, Closure $next, string $module, ?string $action = null): Response
    {
        $user = $request->user();
        if (! $user) abort(403);

        // กันพิมพ์ชื่อ module ผิดตอนพัฒนา
        if (app()->isLocal() && ! in_array($module, ModuleRegistry::keys(), true)) {
            abort(500, "ModuleRegistry ไม่รู้จัก module: {$module}");
        }

        if ($user->isAdmin()) return $next($request);

        $resolved = $action ?? $this->resolveAction($request);
        abort_unless($user->can("{$module}.{$resolved}"), 403, "ไม่มีสิทธิ์: {$module}.{$resolved}");

        return $next($request);
    }

    private function resolveAction(Request $request): string
    {
        $name = $request->route()?->getName() ?? '';
        if ($name !== '') {
            $dot = strrpos($name, '.');
            $suffix = $dot === false ? $name : substr($name, $dot + 1);
            if (isset(self::SUFFIX_MAP[$suffix])) return self::SUFFIX_MAP[$suffix];
        }
        return match ($request->method()) {
            'GET', 'HEAD'  => 'view',
            'POST'         => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE'       => 'delete',
            default        => 'view',
        };
    }
}
