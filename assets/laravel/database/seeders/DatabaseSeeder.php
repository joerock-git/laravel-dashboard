<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultRolesSeeder::class);

        $hq  = Department::create(['code' => 'HQ', 'name' => 'สำนักงานใหญ่']);
        $it  = Department::create(['code' => 'IT', 'name' => 'ฝ่ายไอที', 'parent_id' => $hq->id]);
        $acc = Department::create(['code' => 'ACC', 'name' => 'ฝ่ายบัญชี', 'parent_id' => $hq->id]);

        // รหัสผ่านทดสอบเดียวกันทุกบัญชี: password
        $admin  = User::create(['name' => 'ผู้ดูแลระบบ', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'department_id' => $hq->id]);
        $viewer = User::create(['name' => 'ผู้ดูข้อมูล', 'username' => 'viewer', 'email' => 'viewer@example.test', 'password' => 'password', 'department_id' => $hq->id]);
        $staff  = User::create(['name' => 'เจ้าหน้าที่ไอที', 'username' => 'staff', 'email' => 'staff@example.test', 'password' => 'password', 'department_id' => $it->id]);
        $nobody = User::create(['name' => 'ไม่มีบทบาท', 'username' => 'nobody', 'email' => 'nobody@example.test', 'password' => 'password', 'department_id' => $acc->id]);

        $admin->assignRole('admin');
        $viewer->assignRole('viewer');
        $staff->assignRole('staff');

        PurchaseOrder::create(['department_id' => $it->id, 'title' => 'คอมพิวเตอร์โน้ตบุ๊ก 5 เครื่อง', 'amount' => 125000]);
        PurchaseOrder::create(['department_id' => $it->id, 'title' => 'สวิตช์เครือข่าย', 'amount' => 18500, 'status' => 'approved']);
        PurchaseOrder::create(['department_id' => $acc->id, 'title' => 'กระดาษ A4 50 รีม', 'amount' => 6250]);

        Notifier::send($admin->id, 'มีใบสั่งซื้อรออนุมัติ', 'คอมพิวเตอร์โน้ตบุ๊ก 5 เครื่อง', '/purchase-order', $staff->id);
    }
}
