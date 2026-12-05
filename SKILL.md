---
name: laravel-dashboard
description: Build or extend a modular admin dashboard on Laravel 12 + Vue 3 + Inertia + Ziggy + Vite with a fixed, bundled look — CSS, layout, login, components — plus module-based RBAC (spatie/laravel-permission, permission names "<module>.<action>", route middleware "module:<key>" that derives the action from the route-name suffix, data scoping by department, can() in Vue). Use when starting a new dashboard project, adding a module/page/menu/route to one, or setting roles and permissions in one. Triggers include "สร้าง dashboard", "เพิ่ม module", "เพิ่มเมนู", "เพิ่มหน้า", "ตั้งสิทธิ์", "role permission", "RBAC".
---

# Laravel Dashboard (Module + RBAC)

รูปแบบนี้ผ่านการใช้งานจริงมาแล้ว และทุกอย่างที่ต้องใช้อยู่ในโฟลเดอร์ skill นี้ครบ
ทุกโปรเจกต์ที่สร้างด้วย skill นี้ต้องหน้าตาและโครงสร้างเหมือนกัน — ใช้ไฟล์ใน `assets/laravel/` ตามที่ให้มา ไม่ออกแบบใหม่

## หลักของระบบ

1. **ModuleRegistry เป็นที่เดียวที่นิยาม module** (`app/Services/ModuleRegistry.php`)
   seeder สิทธิ์ · middleware · การ์ดหน้าแรก · เมนูใน `AppLayout.vue` อ่าน key จากที่นี่
2. **สิทธิ์ = `<module>.<action>`** เก็บใน spatie/laravel-permission
   action มี 6 ตัวเท่านั้น: `view` `create` `update` `delete` `approve` `export`
3. **ตรวจสิทธิ์ 3 ชั้น**
   - ชั้น route: `Route::middleware('module:<key>')` — action ถอดจาก suffix ของชื่อ route
   - ชั้นข้อมูล: `DataScope` — กรองว่าผู้ใช้เห็นข้อมูลของใคร (middleware กันได้แค่ว่าเข้าหน้าไหน)
   - ชั้น UI: `can('<key>','<action>')` ใน Vue ซ่อนเมนูและปุ่ม (UX เท่านั้น ไม่ใช่ความปลอดภัย)
4. **admin ผ่านทุกอย่าง** — PHP เช็ก `isAdmin()` · Vue ได้ `modulePermissions = null`
5. **ผู้ดูแลตั้งสิทธิ์เองจากหน้าจอ** — เมนู "บทบาทและสิทธิ์" (`/user/role`) เป็นตาราง checkbox module × action
   สร้าง/แก้/ลบบทบาทได้ไม่ต้องแก้โปรแกรม · `MATRIX` ใน seeder เป็นแค่ค่าตั้งต้น (ดู rbac.md ข้อ 5 และ 9)
   มอบหมายบทบาทให้ผู้ใช้ที่เมนู "ผู้ใช้งาน" (`/user`) — เพิ่ม/แก้บัญชีพร้อม checkbox บทบาท เลือกได้หลายบทบาท (ดู rbac.md ข้อ 10)

## เลือกงาน

- **เริ่มโปรเจกต์ใหม่** → ทำ "ตั้งโปรเจกต์ใหม่" ด้านล่าง
- **เพิ่ม module** → ทำ "Checklist: เพิ่ม module" ต้นแบบคือ module `purchase_order` (ดู [references/module-template.md](references/module-template.md))
- **ตั้งสิทธิ์ให้บทบาท** → ใช้หน้า "บทบาทและสิทธิ์" ในระบบ (ค่าตั้งต้นของบทบาทมาตรฐานแก้ที่ `MATRIX`)
- **มอบหมายบทบาทให้ผู้ใช้** → ใช้หน้า "ผู้ใช้งาน" ในระบบ (ดู rbac.md ข้อ 10)
- **เขียน/แก้หน้า Vue** → ใช้ class, component และ "กติกาหน้าจอ" จาก [references/ui-classes.md](references/ui-classes.md)

ในโปรเจกต์ที่มีอยู่แล้ว ให้อ่าน `ModuleRegistry.php`, `CheckModulePermission.php` และ group ใน `routes/web.php` ก่อน
ถ้าโปรเจกต์ทำต่างจาก skill นี้ ให้ยึดโปรเจกต์

## ตั้งโปรเจกต์ใหม่

`assets/laravel/` คือชุดไฟล์ที่วางทับโปรเจกต์ Laravel ใหม่ได้ทันที (โครงโฟลเดอร์เดียวกับ root ของโปรเจกต์)
มีครบทั้งหน้าตา RBAC login กล่องข้อความ โปรไฟล์ ผู้ใช้/บทบาท และ module ตัวอย่าง `purchase_order`
ห้ามเขียนไฟล์เหล่านี้ใหม่ — คัดลอกแล้วปรับเฉพาะส่วนที่บอกไว้
assets ทดสอบกับ Inertia 3 · Ziggy 2 · spatie/laravel-permission 6 — คำสั่งด้านล่างล็อก major version ไว้ ห้ามเอาออก
เวอร์ชันของ composer ใช้ `~X.0` ห้ามเปลี่ยนเป็น `^X` — บน Windows composer เป็น `.bat` cmd จะตัด `^` ทิ้ง
(`^6` เหลือ `6` = ล็อกที่ 6.0.0 พอดี ติดตั้งกับ Laravel 12 ไม่ได้)

```powershell
composer create-project laravel/laravel <project> "~12.0"
cd <project>
composer require "inertiajs/inertia-laravel:~3.0" "tightenco/ziggy:~2.0" "spatie/laravel-permission:~6.0"
npm i "vue@^3" "@inertiajs/vue3@^3" "@vitejs/plugin-vue@^6"
npm uninstall tailwindcss @tailwindcss/vite
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

1. คัดลอกทุกอย่างใน `assets/laravel/` ไปวางที่ root ของโปรเจกต์ ทับไฟล์เดิม
   (`<skill>` = โฟลเดอร์ของ skill นี้)
   ```powershell
   Copy-Item -Path "<skill>\assets\laravel\*" -Destination . -Recurse -Force
   ```
2. เปลี่ยนชื่อ `database/migrations/create_dashboard_tables.php` ให้มี timestamp นำหน้า **ต่อจาก migration ของ spatie 1 วินาที**
   (ต้องรันหลัง migration ของ spatie เพราะไปเพิ่มคอลัมน์ในตาราง `roles` / `permissions`)
   ห้ามใช้เวลาเครื่อง (`Get-Date`) — ตอน `vendor:publish` ยังไม่ได้ตั้ง timezone ไฟล์ของ spatie จึงได้เวลา UTC
   ถ้าเครื่องอยู่เขตเวลาที่ช้ากว่า UTC ไฟล์นี้จะเรียงก่อน spatie แล้ว migrate พัง
   ```powershell
   $spatie = (Get-ChildItem database\migrations\*_create_permission_tables.php | Select-Object -First 1).Name
   $ts = [datetime]::ParseExact($spatie.Substring(0, 17), 'yyyy_MM_dd_HHmmss', $null).AddSeconds(1).ToString('yyyy_MM_dd_HHmmss')
   Rename-Item database\migrations\create_dashboard_tables.php "${ts}_create_dashboard_tables.php"
   ```
3. ลบ `resources/views/welcome.blade.php` · ตั้ง `APP_NAME` ใน `.env`
   และให้มี `VITE_APP_NAME="${APP_NAME}"` (Laravel ใหม่มีอยู่แล้ว ห้ามใส่ซ้ำ)
   · ตั้งเขตเวลาไทย (ค่าเริ่มต้นเป็น UTC เวลาที่บันทึกจะช้ากว่าไทย 7 ชั่วโมง) — ต้องทำ 2 จุด:
     ใส่ `APP_TIMEZONE=Asia/Bangkok` ใน `.env`
     และแก้ `config/app.php` บรรทัด `'timezone' => 'UTC',` เป็น `'timezone' => env('APP_TIMEZONE', 'UTC'),`
   · ตั้งภาษาไทย: แก้ `APP_LOCALE=en` ใน `.env` เป็น `APP_LOCALE=th`
     (ข้อความ error ของ validation และรีเซ็ตรหัสผ่านมาจาก `lang/th/` ที่คัดลอกมาในข้อ 1 — ไม่ตั้งจะขึ้นภาษาอังกฤษ)
     ชื่อช่องภาษาไทยส่งเป็นอาร์กิวเมนต์ที่ 4 ของ `$request->validate()` (ดู module-template.md)
     (Laravel 12 เขียน `'UTC'` ไว้ตายตัว ตั้งแค่ใน `.env` จะไม่มีผล)
4. แก้ `resources/js/brand.js` — ชื่อระบบ หน่วยงาน โลโก้ กลุ่มโมดูล
   · assets มีโลโก้ชั่วคราว `public/images/logo.svg` — มีโลโก้จริงให้วางใน `public/images/` แล้วแก้ `BRAND.logo` ให้ชี้ไฟล์นั้น
   สีแผงซ้ายหน้า login อยู่ใน `<style scoped>` ของ `Pages/Auth/Login.vue` และ `Components/AuthShell.vue`
5. `php artisan migrate:fresh --seed` แล้ว `npm run build`
   `DatabaseSeeder` สร้างข้อมูลทดสอบ: หน่วยงาน 3 แห่ง · ผู้ใช้ `admin` `viewer` `staff` `nobody` รหัสผ่าน `password`
   · ใบสั่งซื้อ 3 รายการ — ลบหรือแก้ก่อนขึ้นระบบจริง
6. `php artisan serve` แล้วเข้า `/login` **และล็อกอินด้วย `admin` ให้เปิด `/home` ได้**
   (หน้า login ไม่ผ่าน layout หลัก ตรวจแค่หน้า login จะไม่เจอ error ที่เกิดหลังล็อกอิน)
7. module ตัวอย่าง `purchase_order` ใช้เป็นต้นแบบ ไม่ใช้ก็ลบได้ — ต้องลบ/แก้ครบทุกจุด ไม่งั้นระบบพัง:
   - `app/Services/ModuleRegistry.php` — entry `purchase_order`
   - `database/seeders/DefaultRolesSeeder.php` — `purchase_order` ใน `MATRIX` และคำอธิบายบทบาท `staff` ใน `ROLES`
   - `database/seeders/DatabaseSeeder.php` — `use App\Models\PurchaseOrder` · `PurchaseOrder::create(...)` · `Notifier::send(...)` ที่ลิงก์ไป `/purchase-order`
   - `routes/web.php` — `use ...PurchaseOrderController` และ group `module:purchase_order`
   - `resources/js/Layouts/AppLayout.vue` — เมนู `purchase_order` ใน `modules`
   - `app/Http/Controllers/PurchaseOrderController.php` · `resources/js/Pages/PurchaseOrder/` · `app/Models/PurchaseOrder.php`
   - `database/migrations/*_create_dashboard_tables.php` — `Schema::create('purchase_orders')` และ `dropIfExists('purchase_orders')`
   - `app/Support/DataScope.php` — `purchaseOrder()` และ `ownsPurchaseOrder()`
   - `app/Http/Controllers/DashboardController.php` + `resources/js/Pages/Dashboard/Index.vue` — ตัวเลขแดชบอร์ดมาจากใบสั่งซื้อ
     ให้เปลี่ยนไปใช้ข้อมูลของ module ใหม่ (ถ้ายังไม่มี ให้ส่ง `stats` ว่างและเอาการ์ดออก)

   ตรวจว่าลบครบ: ค้นคำ `purchase` (ไม่สนตัวพิมพ์ จึงครอบคลุม `PurchaseOrder`) ใน `app` `database` `routes` `resources/js` ต้องไม่เหลือ
   — ข้ามไฟล์ `*.sqlite` เพราะฐานข้อมูลเก่ายังมีข้อความค้าง ไม่ใช่โค้ดที่ลืมลบ
   ```powershell
   Get-ChildItem app, database, routes, resources\js -Recurse -File -Exclude *.sqlite | Select-String -Pattern 'purchase'
   ```
   จากนั้นสร้างฐานข้อมูลและ build ใหม่ แล้วล็อกอิน `admin` เปิด `/home` อีกครั้ง (ข้อ 5–6 ทำไว้ตอนยังมี `purchase_order`)
   ```powershell
   php artisan migrate:fresh --seed
   npm run build
   ```
8. บทบาทตัวอย่าง (`viewer` `staff`) ไม่ตรงกับระบบ → เปลี่ยนให้ครบ 4 จุดพร้อมกัน:
   `ROLES` และ `MATRIX` ใน `DefaultRolesSeeder` · ผู้ใช้ทดสอบและ `assignRole` ใน `DatabaseSeeder`
   · `GLOBAL_ROLES` ใน `DataScope` (บทบาทที่เห็นข้อมูลทุกหน่วยงาน — ใส่ชื่อที่ไม่มีอยู่จริงจะไม่ error แต่ไม่มีผล)

ไฟล์ที่ได้และหน้าที่ของแต่ละตัวอธิบายใน [references/architecture.md](references/architecture.md) และ [references/rbac.md](references/rbac.md)

## Checklist: เพิ่ม module

1. key เป็น **snake_case** (`purchase_order`) · URL เป็น **kebab-case** (`purchase-order`) · ไฟล์ Controller/Vue เป็น **PascalCase**
2. ตาราง: สร้าง migration ใหม่ของ module (`php artisan make:migration create_<table>_table`) ไม่ใส่รวมใน `create_dashboard_tables`
   · model ใน `app/Models/` พร้อม `$fillable` / `$casts` (ดู `PurchaseOrder.php`)
   · คอลัมน์วันที่ เทียบ/กรองช่วงด้วย `whereDate()` เท่านั้น ไม่ใช่ `where` / `whereBetween` (ดู module-template.md ข้อ 0)
   · ข้อมูลผูกหน่วยงาน → มีคอลัมน์ `department_id` และเพิ่มเมธอดใน `DataScope` · ข้อมูลกลาง → ไม่ต้องมี แต่เขียนคอมเมนต์ใน controller
   · ข้อมูลตัวอย่าง (ถ้ามี) ใส่ใน `DatabaseSeeder`
3. เพิ่ม entry ใน `ModuleRegistry::all()` (key, label, color, route, desc, icon, group, in_home)
   · ไอคอนใหม่เพิ่มใน `ICON` ของ `ModuleRegistry.php` (path ของ SVG แบบ stroke)
   · ไอคอนมี 2 ชุด ต้องเพิ่มให้ครบ: `ICON` (registry) ใช้กับการ์ดหน้าแรก และรายการโมดูลในเมนูข้างตอนอยู่นอกโมดูล
     · `ICO` ใน `AppLayout.vue` ใช้กับเมนูย่อยตอนอยู่ในโมดูล (ข้อ 9) — ใช้ path เดียวกันได้ ภาพจะได้ตรงกัน
4. เพิ่มบทบาทที่ได้สิทธิ์ใน `MATRIX` ของ `DefaultRolesSeeder` แล้วรัน `php artisan db:seed --class=DefaultRolesSeeder`
   (สร้างสิทธิ์ของ module ใหม่ · บทบาทเดิมได้เพิ่มเฉพาะสิทธิ์ใหม่ ไม่ทับที่ติ๊กไว้ในหน้าบทบาทและสิทธิ์)
   · แถวของ module ใหม่ขึ้นในหน้า "บทบาทและสิทธิ์" เอง ไม่ต้องแก้หน้านั้น
5. เพิ่ม route group ใต้ `auth`: `Route::middleware('module:<key>')->prefix('<url>')->name('<key>.')->group(...)`
6. ชื่อ route ทุกตัวลงท้ายด้วย suffix ที่มีใน `SUFFIX_MAP` (index, show, store, update, destroy, approve, export ...)
   ระวัง suffix ที่ความหมายชนกัน เช่น `cancel` = `delete` — "ยกเลิกบิล/ยกเลิกเอกสาร" ที่ต้องใช้สิทธิ์ `approve` ห้ามตั้งชื่อ `cancel`
   suffix ที่ต้องการยังไม่มี → เพิ่มใน `SUFFIX_MAP` พร้อมคอมเมนต์ (วิธีหลัก) เช่น `'void' => 'approve'`
   ห้ามใส่ `->middleware('module:<key>,<action>')` ให้ route ที่อยู่ใน group `module:<key>` อยู่แล้ว —
   middleware จะทำงานสองชั้น และชั้นของ group ยังถอด action จาก suffix เหมือนเดิม
   ถ้าจำเป็นต้องบังคับ action ตรง ๆ ให้ประกาศ route นั้นนอก group แล้วใส่ `module:<key>,<action>` ตัวเดียว
7. Controller: `Inertia::render('<Module>/Index', [...])` · query ข้อมูลผูกหน่วยงานผ่าน `DataScope`
   · `Auditor::log('<key>.<action>', $model, $old, $new)` · ตอบด้วย `back()->with('success', '...')`
8. หน้า Vue: คัดลอก `resources/js/Pages/PurchaseOrder/Index.vue` เป็น `resources/js/Pages/<Module>/Index.vue` แล้วปรับ
   ครอบด้วย `<AppLayout>` · ทุกปุ่มมี `v-if="can('<key>','<action>')"` · URL ผ่าน `route()` ของ Ziggy เท่านั้น
9. เพิ่มเมนูใน `modules` ของ `AppLayout.vue` ด้วย key เดียวกับ registry · ถ้ามีหน้า error ให้เพิ่มใน `SECTIONS` ของ `Error.vue`
   · `icon` ของเมนูและรายการย่อยมาจาก `ICO` ใน `AppLayout.vue` ไม่ใช่ `ICON` ของ registry — ไอคอนใหม่ให้เพิ่มใน `ICO` ด้วย (ดูข้อ 3)
10. ตรวจ: `php artisan migrate` · `npm run build` ผ่าน · `php artisan route:list --name=<key>` ครบ
    · ล็อกอินทุกบทบาท → ผู้มีสิทธิ์เปิดได้ 200 · ผู้ไม่มีสิทธิ์ เมนูหายและเข้า URL ตรง ๆ ได้ 403
    · route `POST /login` จำกัด 10 ครั้งต่อนาที (`throttle:10,1`) — ทดสอบหลายบทบาทติดกันแล้วได้ 429 ให้รอ 1 นาทีแล้วทำต่อ ห้ามแก้ throttle

## กฎเหล็ก

- ห้ามสร้าง action นอก 6 ตัว — `edit` ใช้ `update` · ส่งออกรายงานใช้ `export`
  · เปิด/ดาวน์โหลดไฟล์หลักฐานนับเป็น `view` (suffix `download`)
- หน้าแสดงฟอร์ม `create` / `edit` (GET) เป็น `view` · `store` เป็น `create` · `update` เป็น `update`
- route ที่ต้อง login ทุกตัวอยู่ใน group ที่มี `module:<key>` ยกเว้น home, profile, notification
- key ใน ModuleRegistry, middleware, MATRIX, เมนู Vue และ `can()` ต้องตรงกันทุกตัวอักษร
- ห้ามเช็กสิทธิ์แค่ฝั่ง Vue · ห้าม query ข้อมูลรายหน่วยงานโดยไม่ผ่าน DataScope
- งานช้า (อีเมล, ไฟล์ใหญ่) ทำเป็น Job (`ShouldQueue`)
- **หน้าตา**: ใช้ `app.css` + component ใน assets เท่านั้น ไม่ใช้ Tailwind หรือ UI library อื่น
  · ช่องเลือกทุกตัวใช้ component ของ assets: dropdown → `SearchSelect` (ค้นหาได้) · วันที่ → `DatePicker` · เวลา → `TimePicker` (24 ชั่วโมง)
    ห้ามใช้ `<select>` `<input type="date">` `<input type="time">` ของเบราว์เซอร์ (ค้นหาไม่ได้ · แสดง ค.ศ. / AM-PM ตามภาษาเครื่อง)
  · สีมาจากตัวแปร (`var(--accent)`) เท่านั้น · ห้ามประกาศ `.inp` `.btn` `.card` `.tbl` ทับใน scoped
  · class ที่ใช้หน้าเดียวเขียนใน `<style scoped>` ได้ ใช้ซ้ำหน้าที่สองให้ย้ายขึ้น `app.css`
- ข้อความบนหน้าจอเป็นภาษาไทย สั้น: ชื่อหน้า ปุ่ม สถานะ ไม่อธิบายระบบภายใน
