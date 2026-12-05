<?php

namespace Database\Seeders;

use App\Services\ModuleRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DefaultRolesSeeder extends Seeder
{
    private const ROLES = [
        'admin'  => ['ผู้ดูแลระบบ', 'จัดการผู้ใช้ สิทธิ์ และทุกโมดูล'],
        'viewer' => ['ผู้ดูข้อมูล', 'ดูและส่งออกรายงานอย่างเดียว'],
        'staff'  => ['เจ้าหน้าที่', 'สร้างและแก้ไขใบสั่งซื้อของหน่วยงานตน'],
    ];

    /** [role => [module => [action, ...]]] · admin ไม่ต้องระบุ ได้ทุกสิทธิ์ */
    private const MATRIX = [
        'viewer' => [
            'dashboard'      => ['view'],
            'purchase_order' => ['view', 'export'],
        ],
        'staff' => [
            'dashboard'      => ['view'],
            'purchase_order' => ['view', 'create', 'update'],
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. สร้าง permission ทุก module × action จาก ModuleRegistry
        $permissions = [];
        $newPerms = [];   // สิทธิ์ที่เพิ่งสร้างรอบนี้ (module ใหม่)
        foreach (ModuleRegistry::all() as $m) {
            foreach (ModuleRegistry::ACTIONS as $a) {
                $name = "{$m['key']}.{$a}";
                $permissions[$name] = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                if ($permissions[$name]->wasRecentlyCreated) $newPerms[$name] = true;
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
        // MATRIX คือค่าตั้งต้น — หลังจากนั้นผู้ดูแลติ๊กสิทธิ์จากหน้า "บทบาทและสิทธิ์" (RoleController)
        // รันซ้ำจึงไม่ทับสิทธิ์ที่ติ๊กไว้: บทบาทที่มีอยู่แล้วได้เพิ่มเฉพาะสิทธิ์ของ module ใหม่ที่อยู่ใน MATRIX
        // ต้องการรีเซ็ตกลับเป็น MATRIX ทั้งหมด: ตั้ง env RBAC_RESET=1 ตอนรัน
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
                $roles[$roleName]->syncPermissions($grant);
            } else {
                $roles[$roleName]->givePermissionTo(array_values(array_filter($grant, fn ($p) => isset($newPerms[$p->name]))));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
