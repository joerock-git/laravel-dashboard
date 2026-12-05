<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\Auditor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * หน้าผู้ใช้งาน — เพิ่ม/แก้ไขบัญชี และมอบหมายบทบาท (ต้นแบบจาก la_dashboard)
 * บัญชีผู้ใช้เป็นข้อมูลระดับระบบ ผู้ดูแลต้องเห็นทุกหน่วยงาน — ไม่ผ่าน DataScope
 * เลือกได้หลายบทบาท สิทธิ์รวมกันแบบ union (spatie getAllPermissions)
 * สิทธิ์ของ route: index = user.view · store = user.create · update = user.update · destroy = user.delete
 * หน้าบทบาทและสิทธิ์ (ติ๊ก module × action) อยู่ใน RoleController
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->trim()->value();
        $role = $request->string('role')->value();

        $users = User::with('department:id,name', 'roles:id,name,display_name')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($role !== '', fn ($w) => $w->whereHas('roles', fn ($r) => $r->where('name', $role)))
            ->orderBy('id')->get();

        return Inertia::render('User/Index', [
            'users'       => $users,
            'roles'       => Role::orderBy('id')->get(['id', 'name', 'display_name', 'description']),
            'departments' => Department::orderBy('code')->get(['id', 'code', 'name']),
            'filters'     => ['q' => $q, 'role' => $role],
            'adminRole'   => User::ROLE_ADMIN,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $roles = $data['roles'] ?? [];
        $this->guardAdminRole($request, $roles);

        $user = User::create(collect($data)->except('roles')->all());
        $user->syncRoles($roles);
        Auditor::log('user.create', $user, null, ['username' => $user->username, 'roles' => $roles]);

        return back()->with('success', 'เพิ่มผู้ใช้งานเรียบร้อย');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        $roles = $data['roles'] ?? [];
        $oldRoles = $user->getRoleNames()->all();
        if ($user->isAdmin() && ! $request->user()->isAdmin()) {
            return back()->with('error', 'แก้ไขบัญชีผู้ดูแลระบบได้เฉพาะผู้ดูแลระบบ');
        }
        $this->guardAdminRole($request, $roles);

        // ห้ามถอดบทบาทผู้ดูแลระบบของตัวเอง และต้องเหลือผู้ดูแลระบบอย่างน้อย 1 คน
        if (in_array(User::ROLE_ADMIN, $oldRoles, true) && ! in_array(User::ROLE_ADMIN, $roles, true)) {
            if ($user->id === $request->user()->id) {
                return back()->with('error', 'ถอดบทบาทผู้ดูแลระบบของตนเองไม่ได้');
            }
            if (User::role(User::ROLE_ADMIN)->count() <= 1) {
                return back()->with('error', 'ต้องมีผู้ดูแลระบบอย่างน้อย 1 คน');
            }
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);   // เว้นว่าง = คงรหัสผ่านเดิม
        }

        $user->update(collect($data)->except('roles')->all());
        $user->syncRoles($roles);
        Auditor::log('user.update', $user, ['roles' => $oldRoles], ['roles' => $roles] + collect($user->getChanges())->except('password')->all());

        return back()->with('success', 'แก้ไขผู้ใช้งานเรียบร้อย');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'ลบบัญชีตนเองไม่ได้');
        }
        if ($user->isAdmin() && ! $request->user()->isAdmin()) {
            return back()->with('error', 'ลบบัญชีผู้ดูแลระบบได้เฉพาะผู้ดูแลระบบ');
        }
        if ($user->isAdmin() && User::role(User::ROLE_ADMIN)->count() <= 1) {
            return back()->with('error', 'ต้องมีผู้ดูแลระบบอย่างน้อย 1 คน');
        }

        Auditor::log('user.delete', $user, ['username' => $user->username, 'roles' => $user->getRoleNames()->all()]);
        $user->delete();

        return back()->with('success', 'ลบผู้ใช้งานเรียบร้อย');
    }

    /**
     * กันยกระดับสิทธิ์: ผู้มี user.create/update ที่ไม่ใช่ admin ให้บทบาท admin ไม่ได้
     * (admin ผ่านทุกสิทธิ์ ถ้าปล่อยไว้ ใครแก้ผู้ใช้ได้ก็ตั้งตัวเองเป็น admin ได้)
     */
    private function guardAdminRole(Request $request, array $newRoles): void
    {
        if (! $request->user()->isAdmin() && in_array(User::ROLE_ADMIN, $newRoles, true)) {
            throw ValidationException::withMessages(['roles' => 'บทบาทผู้ดูแลระบบกำหนดได้เฉพาะผู้ดูแลระบบ']);
        }
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'username'      => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'password'      => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'roles'         => ['array'],
            'roles.*'       => ['string', 'exists:roles,name'],
        ], [], [
            'username' => 'ชื่อผู้ใช้', 'name' => 'ชื่อ-นามสกุล', 'email' => 'อีเมล',
            'department_id' => 'หน่วยงาน', 'password' => 'รหัสผ่าน', 'roles' => 'บทบาท',
        ]);
    }
}
