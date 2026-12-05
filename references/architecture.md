# สถาปัตยกรรมและการตั้งโปรเจกต์ใหม่

## Stack

| ชั้น | ใช้ |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) ตั้งค่าใน `bootstrap/app.php` (ไม่มี Kernel) |
| สิทธิ์ | `spatie/laravel-permission` |
| เชื่อมหน้า | `inertiajs/inertia-laravel` + `@inertiajs/vue3` |
| route ฝั่ง JS | `tightenco/ziggy` (`@routes` ใน blade + `ZiggyVue`) |
| Frontend | Vue 3 (`<script setup>`) + Vite (`laravel-vite-plugin`, `@vitejs/plugin-vue`) |
| CSS | CSS เขียนเองด้วยตัวแปร ไฟล์เดียว `resources/css/app.css` (ดู ui-classes.md) |
| เสริม (ไม่ได้ติดตั้งมากับ assets) | `phpoffice/phpspreadsheet` (Excel), `mpdf/mpdf` (PDF ภาษาไทย), `chart.js` + `vue-chartjs` — ตัวอย่างใน assets ส่งออกเป็น CSV ไม่ต้องใช้ |
| ค่าเริ่มต้น | DB/session/cache/queue ใช้ driver `database` |

ไม่มี WebSocket (Reverb) — การแจ้งเตือนอัปเดตทุกครั้งที่เปลี่ยนหน้า ผ่านข้อมูลที่ Inertia share

## ติดตั้ง

ใช้คำสั่งและขั้นตอนใน SKILL.md หัวข้อ "ตั้งโปรเจกต์ใหม่" เท่านั้น
ไม่ต้องรัน `php artisan inertia:middleware` — `HandleInertiaRequests.php` มากับ `assets/laravel/` แล้ว

ไฟล์และโค้ดในเอกสารนี้มีไว้อธิบายว่าแต่ละไฟล์ใน assets ทำอะไร ไม่ใช่ให้เขียนใหม่

## โครงโฟลเดอร์

```
app/
  Http/Controllers/<Domain>/      Controller แยกโฟลเดอร์ตามโดเมน
  Http/Middleware/
    CheckModulePermission.php     ชั้น route (alias "module")
    HandleInertiaRequests.php     share auth / สิทธิ์ / flash ไปให้ Vue
  Services/
    ModuleRegistry.php            นิยาม module ที่เดียว
    Auditor.php                   บันทึก audit log
    Notifier.php                  แจ้งเตือนในระบบ (+ dispatch job ส่งอีเมล)
    <Feature>Export.php ...       business logic เป็นคลาสตามหน้าที่
  Support/
    DataScope.php                 ชั้นข้อมูล
    FileUpload.php ...            helper แบบ static
  Jobs/SendNotificationMail.php   งานผ่านคิว
database/seeders/DefaultRolesSeeder.php
lang/th/                          validation.php · passwords.php (ใช้เมื่อ APP_LOCALE=th)
routes/web.php                    route ทั้งหมด จัด group ตาม module
resources/
  views/app.blade.php             root view ของ Inertia
  css/app.css
  js/
    app.js
    Layouts/AppLayout.vue         sidebar + topbar + เมนูตามสิทธิ์
    Pages/<Module>/Index.vue      หน้าของแต่ละ module
    Pages/Error.vue               หน้า 403/404/419/503/500
    Components/                   Toast, CustomConfirmDialog, SearchSelect, DatePicker, FilePicker ...
    composables/                  usePermission, useToast, useConfirmDialog (โฟลเดอร์ตัวพิมพ์เล็ก)
```

## vite.config.js

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
    ],
    resolve: { alias: { '@': path.resolve(__dirname, 'resources/js') } },
});
```

## resources/js/app.js

```js
import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

createInertiaApp({
    title: (t) => (t ? `${t} - <App Name>` : '<App Name>'),
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).use(ZiggyVue).mount(el);
    },
    progress: { color: '#5B5FED' },
});

// ธีม/ขนาดตัวอักษรรายคน เปลี่ยนตามทันทีหลังเปลี่ยนหน้า
function applyDisplay(page) {
    const d = page?.props?.display;
    if (!d) return;
    if (d.fontSizePx) document.documentElement.style.fontSize = `${d.fontSizePx}px`;
    document.body.classList.toggle('dark', d.theme === 'dark');
}
router.on('navigate', (e) => applyDisplay(e.detail.page));
router.on('success',  (e) => applyDisplay(e.detail.page));
```

## resources/views/app.blade.php

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia><App Name></title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    @routes
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body @class(['dark' => auth()->user()?->theme === 'dark'])>
    @inertia
</body>
</html>
```

`@routes` ส่งรายการ route ทุกครั้งที่โหลดหน้า route ใหม่จึงใช้ได้ทันทีหลัง reload ไม่ต้อง generate ไฟล์

## bootstrap/app.php

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->web(append: [
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
    ]);
    $middleware->alias(['module' => CheckModulePermission::class]);
    $middleware->redirectUsersTo('/home');   // ล็อกอินอยู่แล้วเข้าหน้า guest (เช่น /login) → ไปหน้าแรก
})
->withExceptions(function (Exceptions $exceptions): void {
    // หน้า error ของระบบเองแทนหน้าขาวของ Laravel
    $exceptions->respond(function (Response $response, Throwable $e, $request) {
        $status = $response->getStatusCode();
        $custom = in_array($status, [403, 404, 419, 503], true)
            || ($status === 500 && ! config('app.debug'));

        if ($custom && ! $request->expectsJson()) {
            return Inertia::render('Error', [
                'status'   => $status,
                'path'     => '/'.ltrim($request->path(), '/'),   // Error.vue ใช้เลือกปุ่มกลับจาก SECTIONS
                'loggedIn' => (bool) $request->user(),
            ])->toResponse($request)->setStatusCode($status);
        }
        return $response;
    });
})
```

## รูปแบบ routes/web.php

```php
Route::get('/', [PublicBoardController::class, 'index'])->name('board');   // สาธารณะ (ถ้ามี)

Route::middleware('guest')->group(function () { /* login, forgot password */ });

Route::middleware('auth')->group(function () {
    // หน้าที่ทุกคนที่ login ใช้ได้ — ไม่ต้องมี module
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::prefix('profile')->name('profile.')->group(function () { /* ... */ });

    // ทุก module: middleware module:<key> + prefix kebab-case + name <key>.
    Route::middleware('module:kpi')->prefix('kpi')->name('kpi.')->group(function () {
        Route::get('/', [KpiController::class, 'index'])->name('index');
        // module ย่อยภายในใช้สิทธิ์เดียวกัน
        Route::prefix('category')->name('category.')->group(function () { /* ... */ });
    });
});
```

## บริการกลาง

**Auditor** — เรียกทุกครั้งที่ข้อมูลสำคัญเปลี่ยน ชื่อ action ใช้ `<module>.<action>`

```php
class Auditor {
    public static function log(string $action, ?Model $subject = null, ?array $old = null, ?array $new = null): void {
        AuditLog::create([
            'user_id' => Auth::id(), 'action' => $action,
            'subject_type' => $subject ? $subject::class : null, 'subject_id' => $subject?->getKey(),
            'old_values' => $old, 'new_values' => $new,
            'ip_address' => Request::instance()?->ip(), 'created_at' => now(),
        ]);
    }
}
```

**Notifier** — `send()` บันทึกแจ้งเตือนในตาราง `notifications` ของระบบเอง แล้ว dispatch job ส่งอีเมล
`unreadCount($userId)` / `latest($userId)` ถูก share ไปให้ topbar

**Job ผ่านคิว** — ทุกงานที่ช้าหรือพึ่งบริการภายนอก

```php
class SendNotificationMail implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable;
    public int $tries = 3;
    public int $backoff = 60;
    public function __construct(public int $notificationId) {}
    public function handle(): void {
        if (! MailSettings::notifyEnabled()) return;   // ตรวจสวิตช์ซ้ำตอนส่ง
        MailSettings::apply();                         // worker เป็น process แยก ต้องตั้ง SMTP ทุกครั้ง
        // ... ส่งเมล
    }
}
```

## คำสั่ง dev (composer.json)

```json
"dev": [
    "Composer\\Config::disableProcessTimeout",
    "npx concurrently \"php artisan serve\" \"php artisan queue:listen --tries=1 --timeout=0\" \"php artisan pail --timeout=0\" \"npm run dev\" --names=server,queue,logs,vite --kill-others"
]
```

## ลำดับตั้งโปรเจกต์ใหม่

ทำตาม SKILL.md หัวข้อ "ตั้งโปรเจกต์ใหม่" — ไฟล์ทุกตัวที่กล่าวถึงในเอกสารนี้ (`vite.config.js` `app.js` `app.blade.php`
`bootstrap/app.php` `app.css` RBAC `AppLayout.vue` `Home.vue` `Error.vue` หน้า login) มาจากการคัดลอก `assets/laravel/`
แล้วเพิ่ม module ด้วย Checklist ใน SKILL.md และ module-template.md
