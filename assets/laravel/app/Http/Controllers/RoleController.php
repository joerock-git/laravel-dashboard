<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auditor;
use App\Services\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * หน้าบทบาทและสิทธิ์ — ผู้ดูแลระบบสร้างบทบาทและติ๊กสิทธิ์ได้เองโดยไม่ต้องแก้โปรแกรม
 * ตารางสิทธิ์ = ModuleRegistry::all() × ModuleRegistry::ACTIONS → หน้าจอแสดงเป็น checkbox matrix
 * สิทธิ์ของ route: user.role.index = user.view · store = user.create · update = user.update · destroy = user.delete
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('User/Role', [
            'roles'   => Role::with('permissions:id,name')->withCount('users')->orderBy('id')->get(),
            'modules' => collect(ModuleRegistry::all())
                ->map(fn ($m) => ['key' => $m['key'], 'label' => $m['label'], 'group' => $m['group']])
                ->values(),
            'actions' => ModuleRegistry::ACTIONS,
            'adminRole' => User::ROLE_ADMIN,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // รหัสบทบาทถูกอ้างอิงในโค้ด (DataScope, seeder) — บังคับ snake_case ตัวเล็ก
            'name'          => ['required', 'string', 'max:125', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('roles', 'name')],
            'display_name'  => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [], ['name' => 'รหัสบทบาท', 'display_name' => 'ชื่อบทบาท', 'description' => 'คำอธิบาย']);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->forceFill([
            'display_name' => $data['display_name'],
            'description'  => $data['description'] ?? null,
            'is_system'    => false,
        ])->save();
        $role->syncPermissions($data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Auditor::log('user.create', $role, null, ['role' => $role->name, 'permissions' => $data['permissions'] ?? []]);

        return redirect()->route('user.role.index', ['role' => $role->id])->with('success', 'สร้างบทบาทเรียบร้อย');
    }

    public function update(Request $request, Role $role)
    {
        // admin ผ่านทุกสิทธิ์อยู่แล้ว (isAdmin) — ติ๊กออกก็ไม่มีผล จึงไม่ให้แก้ กันเข้าใจผิด
        // ปฏิเสธด้วย flash error (Toast) — abort(422) ไม่ถูกแปลงเป็นหน้า Error ผู้ใช้จะเห็นหน้าขาว
        if ($role->name === User::ROLE_ADMIN) {
            return back()->with('error', 'สิทธิ์ของผู้ดูแลระบบแก้ไขไม่ได้');
        }

        $data = $request->validate([
            'display_name'  => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [], ['display_name' => 'ชื่อบทบาท', 'description' => 'คำอธิบาย']);

        $old = $role->permissions()->pluck('name')->all();

        $role->forceFill([
            'display_name' => $data['display_name'],
            'description'  => $data['description'] ?? null,
        ])->save();
        $role->syncPermissions($data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Auditor::log('user.update', $role, ['permissions' => $old], ['permissions' => $data['permissions'] ?? []]);

        return back()->with('success', 'บันทึกสิทธิ์เรียบร้อย');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'บทบาทมาตรฐานลบไม่ได้');
        }
        if ($role->users()->exists()) {
            return back()->with('error', 'บทบาทนี้ยังมีผู้ใช้งานอยู่');
        }

        Auditor::log('user.delete', $role, ['role' => $role->name]);
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('user.role.index')->with('success', 'ลบบทบาทเรียบร้อย');
    }
}
