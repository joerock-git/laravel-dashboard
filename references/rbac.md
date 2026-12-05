# RBAC: module + action + data scope

ลำดับการทำในโปรเจกต์ใหม่: ModuleRegistry → migration → User → CheckModulePermission → seeder → share → usePermission → DataScope

## 1. ModuleRegistry (`app/Services/ModuleRegistry.php`)

```php
namespace App\Services;

/**
 * Single source of truth ของ module
 * ใช้โดย: DefaultRolesSeeder · CheckModulePermission · HandleInertiaRequests (การ์ดหน้าแรก) · AppLayout.vue (เมนู)
 * เพิ่ม module → เพิ่มที่นี่ แล้วรัน db:seed --class=DefaultRolesSeeder
 */
class ModuleRegistry
{
    public const ACTIONS = ['view', 'create', 'update', 'delete', 'approve', 'export'];

    private const ICON = [
        'dashboard' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'user'      => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zM16 11l2 2 4-4',
        // path ของ SVG แบบ stroke ใช้ร่วมกันทั้งการ์ดหน้าแรกและเมนู
    ];

    public static function all(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'แดชบอร์ด', 'color' => '#5B5FED', 'route' => 'dashboard',
             'desc' => 'ภาพรวม', 'icon' => self::ICON['dashboard'], 'group' => 'main', 'in_home' => true],
            // ... module ของงาน
            ['key' => 'user', 'label' => 'ผู้ใช้งานและสิทธิ์', 'color' => '#475569', 'route' => 'user.index',
             'desc' => 'บัญชีผู้ใช้ บทบาท สิทธิ์', 'icon' => self::ICON['user'], 'group' => 'system', 'in_home' => true],
        ];
    }

    public static function keys(): array { return array_column(self::all(), 'key'); }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $m) if ($m['key'] === $key) return $m;
        return null;
    }

    public static function forHome(): array
    {
        return array_values(array_filter(self::all(), fn ($m) => $m['in_home']));
    }
}
```

## 2. Migration เพิ่มคอลัมน์ให้ตารางของ spatie (ใช้จัดกลุ่มในหน้าตั้งสิทธิ์)

```php
Schema::table('roles', function (Blueprint $t) {
    $t->string('display_name')->nullable()->after('name');      // ชื่อบทบาทภาษาไทย
    $t->string('description', 255)->nullable()->after('display_name');
    $t->boolean('is_system')->default(false)->after('description'); // บทบาทมาตรฐาน ห้ามลบ
});
Schema::table('permissions', function (Blueprint $t) {
    $t->string('module', 50)->nullable()->after('name');
    $t->string('action', 50)->nullable()->after('module');
});
```

ตาราง `users` เพิ่ม `department_id` (FK ไป `departments` ที่มี `parent_id`) สำหรับ DataScope

## 3. User

```php
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public function isAdmin(): bool { return $this->hasRole(self::ROLE_ADMIN); }
    public function department() { return $this->belongsTo(Department::class); }
}
```

## 4. CheckModulePermission (`app/Http/Middleware/CheckModulePermission.php`)

```php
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
```

ลงทะเบียน alias `module` ใน `bootstrap/app.php` (ดู architecture.md)

**action ที่ไม่ตรง suffix** — เพิ่ม suffix ใหม่ใน `SUFFIX_MAP` พร้อมคอมเมนต์ (เช่น `'void' => 'approve'` สำหรับยกเลิกบิล)
อย่าใช้ `cancel` ถ้าต้องการสิทธิ์ `approve` เพราะ `cancel` แมปเป็น `delete`
`module:<key>,<action>` ใช้กับ route ที่อยู่**นอก** group `module:<key>` เท่านั้น — ถ้าซ้อนใน group middleware จะทำงานสองชั้น
และชั้นของ group ยังถอด action จาก suffix อยู่

ถ้าระบบมีสิทธิ์ที่มาจาก "งานที่ได้รับมอบหมาย" แทน "บทบาท" (เช่น ผู้ประเมินเปิดใบของคนที่ตนประเมินได้)
ให้เพิ่มเงื่อนไข `|| <Duty>::allows($user, $module, $action)` ใน `abort_unless` ข้างบน
และรวมสิทธิ์นั้นเข้า `modulePermissions()` ด้วย เพื่อให้ฝั่ง Vue เห็นตรงกัน

## 5. DefaultRolesSeeder

```php
class DefaultRolesSeeder extends Seeder
{
    private const ROLES = [
        'admin'  => ['ผู้ดูแลระบบ', 'จัดการผู้ใช้ สิทธิ์ และทุกโมดูล'],
        'viewer' => ['ผู้ดูข้อมูล', 'ดูและส่งออกรายงานอย่างเดียว'],
        // ...
    ];

    /** [role => [module => [action, ...]]] · admin ไม่ต้องระบุ ได้ทุกสิทธิ์ */
    private const MATRIX = [
        'viewer' => [
            'dashboard' => ['view'],
            'report'    => ['view', 'export'],
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. สร้าง permission ทุก module × action จาก ModuleRegistry
        $permissions = [];
        $newPerms = [];
        foreach (ModuleRegistry::all() as $m) {
            foreach (ModuleRegistry::ACTIONS as $a) {
                $name = "{$m['key']}.{$a}";
                $permissions[$name] = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                if ($permissions[$name]->wasRecentlyCreated) $newPerms[$name] = true;   // module ใหม่
                $permissions[$name]->forceFill(['module' => $m['key'], 'action' => $a])->save();
            }
        }
        // ลบสิทธิ์ของ module ที่ไม่มีใน registry แล้ว
        Permission::where('guard_name', 'web')->whereNotIn('name', array_keys($permissions))->get()->each->delete();

        // 2. บทบาทมาตรฐาน
        $roles = [];
        foreach (self::ROLES as $name => [$display, $desc]) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->forceFill(['display_name' => $display, 'description' => $desc, 'is_system' => true])->save();
            $roles[$name] = $role;
        }

        // 3. admin ได้ทุกสิทธิ์ · 4. บทบาทอื่นตาม MATRIX
        $reset = (bool) env('RBAC_RESET', false);
        $roles['admin']->syncPermissions(array_values($permissions));
        foreach (self::MATRIX as $roleName => $modules) {
            $grant = [];
            foreach ($modules as $key => $actions) {
                foreach ($actions as $a) {
                    $name = "{$key}.{$a}";
                    if (! isset($permissions[$name])) throw new \RuntimeException("ไม่พบสิทธิ์ {$name}");
                    $grant[] = $permissions[$name];
                }
            }
            if ($reset || $roles[$roleName]->wasRecentlyCreated) {
                $roles[$roleName]->syncPermissions($grant);          // บทบาทใหม่ / สั่งรีเซ็ต → ตาม MATRIX
            } else {
                // บทบาทเดิม: เพิ่มเฉพาะสิทธิ์ของ module ใหม่ ไม่ทับที่ผู้ดูแลติ๊กไว้ในหน้าบทบาทและสิทธิ์
                $roles[$roleName]->givePermissionTo(array_values(array_filter($grant, fn ($p) => isset($newPerms[$p->name]))));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
```

MATRIX คือ**ค่าตั้งต้น**เท่านั้น — หลังติดตั้ง ผู้ดูแลปรับสิทธิ์จากหน้า "บทบาทและสิทธิ์" (ข้อ 9)
- รัน `php artisan db:seed --class=DefaultRolesSeeder` ซ้ำ (เช่น หลังเพิ่ม module) → สร้างสิทธิ์ของ module ใหม่
  และให้บทบาทตาม MATRIX เฉพาะสิทธิ์ใหม่นั้น สิทธิ์เดิมที่ติ๊กไว้ไม่ถูกทับ
- ต้องการรีเซ็ตทุกบทบาทกลับเป็น MATRIX: `$env:RBAC_RESET=1; php artisan db:seed --class=DefaultRolesSeeder; Remove-Item Env:RBAC_RESET`

## 6. HandleInertiaRequests — share ไปให้ Vue

```php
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
    if (! $user) return [];
    if ($user->isAdmin()) return null;

    $result = [];
    foreach ($user->getAllPermissions() as $p) {          // รวมสิทธิ์ทุกบทบาท + สิทธิ์รายบุคคล
        [$module, $action] = array_pad(explode('.', $p->name, 2), 2, null);
        if ($action !== null) $result[$module][$action] = true;
    }
    return $result;
}

/** การ์ดหน้าแรก / กลุ่มเมนู — เฉพาะ module ที่มี view */
private function homeModules(User $user): array
{
    if ($user->isAdmin()) return ModuleRegistry::forHome();
    $perms = $user->getAllPermissions()->pluck('name');
    return array_values(array_filter(ModuleRegistry::forHome(), fn ($m) => $perms->contains($m['key'].'.view')));
}
```

ค่าที่ไฟล์ใน assets อ่านเพิ่ม (ต้อง share ให้ครบ):
- `display` → `{ fontSizePx, theme: 'light'|'dark', avatarUrl }` (AppLayout, app.js)
- `notifications.latest` → แต่ละรายการ `{ id, title, body, read, actor, at }` (กระดิ่งใน AppLayout)
- `upload.maxMb` (FilePicker)

ทุกค่าเป็น closure (lazy) — คำนวณเฉพาะตอนส่งจริง และ partial reload ข้ามได้

## 7. usePermission (`resources/js/composables/usePermission.js`)

```js
import { usePage } from '@inertiajs/vue3';

export function usePermission() {
    const page = usePage();

    function can(module, action = 'view') {
        const perms = page.props.auth?.modulePermissions;
        if (perms === null) return true;   // admin
        if (!perms) return false;
        return perms?.[module]?.[action] === true;
    }

    return { can };
}
```

ใช้: `const { can } = usePermission();` แล้ว `v-if="can('kpi','create')"`

## 8. DataScope (`app/Support/DataScope.php`)

middleware ตอบได้แค่ "เข้าหน้านี้ได้ไหม" DataScope ตอบ "เห็นแถวไหนได้"
ทุก controller ที่ query ข้อมูลผูกหน่วยงาน ต้องผ่านเมธอดของคลาสนี้

```php
class DataScope
{
    /** บทบาทที่เห็นข้อมูลทั้งองค์กร */
    private const GLOBAL_ROLES = ['admin', 'data_manager', 'viewer'];

    /** หน่วยงานตนเอง + หน่วยงานลูกทุกชั้น (departments.parent_id) */
    public static function departmentIds(User $user): array
    {
        if (! $user->department_id) return [];
        $ids = $frontier = [(int) $user->department_id];
        while ($frontier !== []) {
            $frontier = DB::table('departments')->whereIn('parent_id', $frontier)
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids = array_merge($ids, $frontier);
        }
        return array_values(array_unique($ids));
    }

    /** ตัวอย่าง: แถวที่อยู่ในหน่วยงานที่ดูแล หรือที่ตนเป็นเจ้าของ */
    public static function kpi($query, User $user, string $alias = 'kpis')
    {
        if ($user->hasAnyRole(self::GLOBAL_ROLES)) return $query;
        $deptIds = self::departmentIds($user);
        return $query->where(fn ($q) => $q
            ->whereIn("{$alias}.department_id", $deptIds ?: [0])
            ->orWhere("{$alias}.owner_id", $user->id));
    }

    /** ใช้ตรวจรายแถวก่อนแก้ไข/ลบ */
    public static function ownsKpi(User $user, ?int $deptId, ?int $ownerId): bool
    {
        if ($user->hasAnyRole(self::GLOBAL_ROLES)) return true;
        return $ownerId === $user->id || in_array($deptId, self::departmentIds($user), true);
    }
}
```

- ทุก entity ที่ผูกหน่วยงาน มีเมธอด `<entity>($query, $user, $alias)` สำหรับรายการ และ `owns<Entity>()` สำหรับตรวจรายแถว
- `?: [0]` กันกรณีไม่มีหน่วยงาน ไม่ให้ `whereIn([])` คืนทุกแถวหรือ error
- `GLOBAL_ROLES` ต้องเป็นชื่อบทบาทที่มีอยู่จริงใน `DefaultRolesSeeder::ROLES` — เปลี่ยนบทบาทแล้วต้องแก้ตรงนี้ด้วย
- ใน controller: `DataScope::kpi(Kpi::query(), $request->user())->...`
  และก่อน update/delete: `abort_unless(DataScope::ownsKpi($user, $kpi->department_id, $kpi->owner_id), 403);`
- ข้อมูลระดับองค์กร (เช่น ทะเบียนกลาง) ไม่ต้องผ่าน DataScope แต่ให้เขียนคอมเมนต์ไว้ที่ controller ว่าทำไม

## 9. หน้าบทบาทและสิทธิ์ (`RoleController` + `Pages/User/Role.vue`)

หน้าที่ผู้ดูแลสร้างบทบาทและติ๊กสิทธิ์เองโดยไม่ต้องแก้โปรแกรม — มากับ `assets/laravel/` ใช้ตามนั้น ไม่ต้องเขียนใหม่

| route (ใน group `module:user`) | action | ทำอะไร |
|---|---|---|
| `GET /user/role` → `user.role.index` | view | รายชื่อบทบาท + ตาราง checkbox module × action |
| `POST /user/role` → `user.role.store` | create | สร้างบทบาท (`name` snake_case · `is_system = false`) แล้ว redirect `?role=<id>` |
| `PUT /user/role/{role}` → `user.role.update` | update | `syncPermissions()` + ชื่อ/คำอธิบาย · ห้ามแก้ `admin` (ตอบ flash `error`) |
| `DELETE /user/role/{role}` → `user.role.destroy` | delete | ลบได้เฉพาะบทบาทที่ไม่ใช่ `is_system` และไม่มีผู้ใช้ |

- แถวของตาราง = `ModuleRegistry::all()` จัดกลุ่มตาม `GROUPS` ใน `brand.js` · คอลัมน์ = `ModuleRegistry::ACTIONS`
  เพิ่ม module ใน registry แล้วแถวขึ้นเอง ไม่ต้องแก้หน้านี้
- กดหัวคอลัมน์ = ติ๊ก/เอาออกทั้งคอลัมน์ · ช่อง "ทั้งแถว" = ทุก action ของ module นั้น
- บทบาท `admin` แสดงอย่างเดียว (ติ๊กครบ) เพราะ `isAdmin()` ผ่านทุกสิทธิ์อยู่แล้ว
- ปุ่มและช่องแก้ไขผูก `can('user', 'create' | 'update' | 'delete')` — ตรงกับ action ของ route ด้านบน
- บันทึก/สร้าง/ลบ ล้าง cache ของ spatie (`forgetCachedPermissions`) และเขียน `Auditor::log('user.<action>', $role, ...)`
- บทบาทที่สร้างจากหน้าจอไม่อยู่ใน `GLOBAL_ROLES` ของ DataScope — เห็นข้อมูลเฉพาะหน่วยงานตน

## 10. หน้าผู้ใช้งาน — มอบหมายบทบาท (`UserController` + `Pages/User/Index.vue`)

ต้นแบบจาก la_dashboard — มากับ `assets/laravel/` ใช้ตามนั้น ไม่ต้องเขียนใหม่
หน้า "บทบาทและสิทธิ์" (ข้อ 9) ตั้งว่าบทบาทไหนทำอะไรได้ · หน้านี้ตั้งว่าใครมีบทบาทไหน

| route (ใน group `module:user`) | action | ทำอะไร |
|---|---|---|
| `GET /user` → `user.index` | view | รายชื่อผู้ใช้ + บทบาท · กรองด้วยคำค้นและบทบาท |
| `POST /user` → `user.store` | create | เพิ่มบัญชี + `syncRoles()` |
| `PUT /user/{user}` → `user.update` | update | แก้บัญชี + `syncRoles()` · รหัสผ่านเว้นว่าง = คงเดิม |
| `DELETE /user/{user}` → `user.destroy` | delete | ลบบัญชี |

- route ของผู้ใช้ประกาศหลัง group `role` และมี `->whereNumber('user')` กัน `/user/role` ไปชน `{user}`
- ฟอร์มเป็น modal ในหน้า Index: ชื่อผู้ใช้ · อีเมล · ชื่อ · หน่วยงาน (`SearchSelect`) · รหัสผ่าน + ยืนยัน · checkbox บทบาท
  เลือกได้หลายบทบาท สิทธิ์รวมกัน (`getAllPermissions()`) · แสดง `display_name` และ `description` ของบทบาท
- บัญชีผู้ใช้เป็นข้อมูลระดับระบบ ไม่ผ่าน DataScope (มีคอมเมนต์ใน controller)
- กฎที่เซิร์ฟเวอร์ตรวจ (ฝั่ง Vue ซ่อน/ล็อกให้ตรงกัน แต่ไม่ใช่ตัวกัน):
  - ผู้ที่ไม่ใช่ admin ให้บทบาท `admin` ไม่ได้ → error ใต้ช่องบทบาท — กันคนที่มี `user.update` ตั้งตัวเองเป็น admin
  - ผู้ที่ไม่ใช่ admin แก้/ลบบัญชีของ admin ไม่ได้ → flash `error`
  - ถอดบทบาท admin ของตัวเอง · ลบบัญชีตัวเอง · ทำให้ไม่เหลือ admin สักคน → flash `error`
- เขียน `Auditor::log('user.<action>', $user, ...)` พร้อมบทบาทก่อน/หลัง (ไม่บันทึกรหัสผ่าน)
- ผู้ใช้ที่ไม่มีบทบาทเลย ล็อกอินได้แต่เห็นแค่หน้าแรก กล่องข้อความ และโปรไฟล์
