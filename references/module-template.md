# แม่แบบ module (CRUD + สิทธิ์)

ตัวอย่างนี้ใช้ module `purchase_order` (URL `purchase-order`, ไฟล์ `PurchaseOrder`) แทนชื่อจริงเวลาใช้

## 0. ตารางและ model

migration แยกไฟล์ของ module (`php artisan make:migration create_purchase_orders_table`) — ไม่ใส่รวมใน `create_dashboard_tables`
ตัวอย่างใน assets อยู่ใน `create_dashboard_tables` เพื่อให้ลบง่ายตอนไม่ใช้เท่านั้น

```php
Schema::create('purchase_orders', function (Blueprint $t) {
    $t->id();
    $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete(); // ผูกหน่วยงาน → ผ่าน DataScope
    $t->string('title');
    $t->decimal('amount', 14, 2)->default(0);
    $t->string('status', 20)->default('draft');
    $t->timestamps();
});
```

model: `app/Models/PurchaseOrder.php` (`$fillable`, `$casts`, `department()`)

**คอลัมน์วันที่** (`$t->date(...)` + cast `'date:Y-m-d'`) — ห้ามใช้ cast `'date'` เฉย ๆ: ส่งไป Vue เป็นเวลา UTC
(`APP_TIMEZONE=Asia/Bangkok` → `2026-12-04T17:00:00Z` แทน `2026-12-05`) `fmtDate` ไม่แปลงเขตเวลา จอจึงแสดงวันก่อนหน้า
Eloquent บันทึกเป็น `Y-m-d 00:00:00` บน SQLite (ฐานข้อมูลเริ่มต้น)
การเทียบกับสตริง `'Y-m-d'` ด้วย `where` / `whereBetween` จึงผิดแบบเงียบ (วันสุดท้ายของช่วงหลุด · ช่วงที่ชนกันพอดีถูกนับว่าซ้อน)
ให้เทียบด้วย `whereDate()` ทุกครั้ง — ใช้ได้ทั้ง SQLite และ MySQL:

```php
// ช่วงวันที่ (ส่งออก/กรอง)
$q->whereDate('doc_date', '>=', $from)->whereDate('doc_date', '<=', $to);

// ห้ามซ้อน: [start, end) ของรายการใหม่ทับรายการเดิม — ต่อกันพอดี (end เดิม = start ใหม่) ไม่นับว่าซ้อน
$overlap = Model::where('resource_id', $id)
    ->whereDate('start_date', '<', $data['end_date'])
    ->whereDate('end_date', '>', $data['start_date'])
    ->when($current, fn ($w) => $w->whereKeyNot($current->id))   // ตอนแก้ไข ไม่เทียบกับตัวเอง
    ->exists();
```

## 1. ModuleRegistry

```php
['key' => 'purchase_order', 'label' => 'ใบสั่งซื้อ', 'color' => '#0284C7', 'route' => 'purchase_order.index',
 'desc' => 'สร้าง ติดตาม และอนุมัติใบสั่งซื้อ', 'icon' => self::ICON['form'], 'group' => 'main', 'in_home' => true],
```

## 2. Seeder (MATRIX) แล้วรัน `php artisan db:seed --class=DefaultRolesSeeder`

```php
'viewer'  => [ /* ... */ 'purchase_order' => ['view', 'export'] ],
'manager' => [ /* ... */ 'purchase_order' => ['view', 'create', 'update', 'delete', 'approve', 'export'] ],
```

## 3. Routes (`routes/web.php` ภายใน `Route::middleware('auth')`)

```php
Route::middleware('module:purchase_order')->prefix('purchase-order')->name('purchase_order.')
    ->controller(PurchaseOrderController::class)->group(function () {
        Route::get('/', 'index')->name('index');                       // view
        Route::post('/', 'store')->name('store');                      // create
        Route::put('/{order}', 'update')->name('update');              // update
        Route::delete('/{order}', 'destroy')->name('destroy');         // delete
        Route::post('/{order}/approve', 'approve')->name('approve');   // approve
        Route::get('/export', 'export')->name('export');               // export
    });
```

- ฟอร์มเพิ่ม/แก้ไขเป็น modal ในหน้า Index (แบบมาตรฐานของ skill นี้) จึงไม่มี route `create`/`edit`
  ถ้าแยกหน้า ให้เพิ่ม `GET /create → create` และ `GET /{order}/edit → edit` (ทั้งคู่เป็น view)
- route ที่ไม่มี `{param}` (เช่น `/export`) ต้องประกาศก่อน `/{order}` ถ้า method เดียวกัน

## 4. Controller (`app/Http/Controllers/PurchaseOrderController.php`)

```php
class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->trim()->value();

        $orders = DataScope::purchaseOrder(PurchaseOrder::query(), $request->user())   // ชั้นข้อมูล
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->latest()->get();

        return Inertia::render('PurchaseOrder/Index', [
            'orders'  => $orders,
            'filters' => ['q' => $q],
        ]);
    }

    public function store(Request $request)
    {
        $order = PurchaseOrder::create($this->validated($request) + ['department_id' => $request->user()->department_id]);
        Auditor::log('purchase_order.create', $order, null, $order->toArray());

        return back()->with('success', 'เพิ่มใบสั่งซื้อเรียบร้อย');
    }

    public function update(Request $request, PurchaseOrder $order)
    {
        $this->authorizeRow($request, $order);
        $old = $order->toArray();
        $order->update($this->validated($request));
        Auditor::log('purchase_order.update', $order, $old, $order->getChanges());

        return back()->with('success', 'แก้ไขใบสั่งซื้อเรียบร้อย');
    }

    public function destroy(Request $request, PurchaseOrder $order)
    {
        $this->authorizeRow($request, $order);
        Auditor::log('purchase_order.delete', $order, $order->toArray());
        $order->delete();

        return back()->with('success', 'ลบใบสั่งซื้อเรียบร้อย');
    }

    public function approve(Request $request, PurchaseOrder $order) { /* ... */ }
    public function export(Request $request) { /* streamDownload CSV (มี BOM ให้ Excel อ่านภาษาไทยได้) — ดูไฟล์จริงใน assets */ }

    private function authorizeRow(Request $request, PurchaseOrder $order): void
    {
        abort_unless(DataScope::ownsPurchaseOrder($request->user(), $order->department_id), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'  => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
        ], [], [
            'title' => 'ชื่อรายการ', 'amount' => 'จำนวนเงิน',   // ชื่อช่องภาษาไทยในข้อความ error
        ]);
    }
}
```

ปฏิเสธการทำงานในฝั่ง controller:
- ไม่มีสิทธิ์ในแถวนั้น (DataScope) → `abort(403)` — ได้หน้า Error ของระบบ
- ช่องกรอกผิดหรือผิดกฎ (ซ้อน เกินจำนวน ฯลฯ) → `$request->validate()` หรือ `throw ValidationException::withMessages(['<ช่อง>' => '...'])` — ข้อความขึ้นใต้ช่องในฟอร์ม
- สถานะของข้อมูลไม่ให้ทำ (อนุมัติไปแล้ว ปิดงวดแล้ว ล็อกแล้ว ฯลฯ) → `return back()->with('error', '...');` — Toast แสดงเอง
  ฝั่ง Vue ปิด modal ด้วย `onSuccess: closeIfOk` ให้ modal เปิดค้างเมื่อมี flash error (ดู ui-classes.md "กติกาหน้าจอ" ข้อ 3)
- ห้ามใช้ `abort(422)` หรือรหัสอื่นนอก 403/404/419/503/500 — `bootstrap/app.php` ไม่แปลงเป็นหน้า Error ผู้ใช้จะเห็นหน้าขาวของ Laravel

## 5. หน้า Vue (`resources/js/Pages/PurchaseOrder/Index.vue`)

คัดลอก `resources/js/Pages/PurchaseOrder/Index.vue` (มากับ `assets/laravel/` ทำตามแม่แบบนี้ครบ) แล้วแก้:
- `props` → ข้อมูลของ module ใหม่
- `route('purchase_order.*')` และ `can('purchase_order', ...)` → key ของ module ใหม่
- คอลัมน์ตาราง · ช่องในฟอร์ม · ข้อความ

โครงที่ต้องคงไว้ (ทำให้ทุกหน้าหน้าตาเหมือนกัน):

```vue
<template>
    <Head title="ใบสั่งซื้อ" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>ใบสั่งซื้อ</h2>
                <p>คำอธิบายสั้น ๆ ของหน้า</p>
            </div>
            <div class="hdr-actions">
                <a v-if="can('purchase_order','export')" :href="route('purchase_order.export')" class="btn btn-ghost">ส่งออก CSV</a>
                <button v-if="can('purchase_order','create')" class="btn btn-primary" @click="openCreate">+ เพิ่มใบสั่งซื้อ</button>
            </div>
        </div>

        <!-- แถบสรุป + ตัวกรอง (.ctx อยู่ใน app.css ไม่ต้องเขียน style) -->

        <div class="card">
            <table class="tbl">
                <thead><tr><th>รายการ</th><th class="tr">จำนวนเงิน</th><th class="tr">จัดการ</th></tr></thead>
                <tbody>
                    <tr v-for="o in orders" :key="o.id">
                        <td>{{ o.title }}<div class="sub">{{ o.note }}</div></td>
                        <td class="tr">{{ fmtNumber(o.amount) }}</td>
                        <td class="tr nowrap">
                            <button v-if="can('purchase_order','approve')" class="btn btn-soft btn-sm" @click="approve(o)">อนุมัติ</button>
                            <button v-if="can('purchase_order','update')"  class="btn btn-ghost btn-sm" @click="openEdit(o)">แก้ไข</button>
                            <button v-if="can('purchase_order','delete')"  class="btn btn-ghost btn-sm btn-del" @click="destroy(o)">ลบ</button>
                        </td>
                    </tr>
                    <tr v-if="! orders.length"><td colspan="3" class="td-empty">ยังไม่มีใบสั่งซื้อ</td></tr>
                </tbody>
            </table>
        </div>

        <!-- modal ฟอร์ม: ใช้ useForm + requireFields แล้ว form.post / form.put ด้วย route() -->
    </AppLayout>
</template>
```

สคริปต์ที่ใช้ซ้ำ:
- `const { can } = usePermission();`
- `const { confirmDelete, confirmDanger, alertWarning } = useConfirmDialog();` — คืน Promise<boolean>
- `requireFields(form, { field: 'ชื่อช่อง' })` จาก `@/utils/form` — เช็กช่องบังคับก่อนส่ง
- ตัวกรอง: `router.get(route('<key>.index'), { q }, { preserveState: true, replace: true })` หน่วง 300ms
- ลบ/อนุมัติ: `router.delete(route(...), { preserveScroll: true })`
- ข้อความสำเร็จมาจาก `back()->with('success')` → Toast แสดงเอง ไม่ต้องเขียนเพิ่ม
- ปิด modal หลังบันทึกด้วย `onSuccess: closeIfOk` ไม่ใช่ปิดทุกครั้ง
- dropdown ใช้ `SearchSelect` · วันที่ `DatePicker` · เวลา `TimePicker` — ห้าม `<select>` / `type="date"` / `type="time"`
- กติกาหน้าจอทั้งหมดอยู่ใน [ui-classes.md](ui-classes.md) หัวข้อ "กติกาหน้าจอ"

## 6. เมนู (`AppLayout.vue` → array `modules`)

```js
{ key: 'purchase_order', label: 'ใบสั่งซื้อ', route: 'purchase_order.index', icon: ICO.doc,
  aliases: ['purchase_order'], items: [
    { label: 'ใบสั่งซื้อ', route: 'purchase_order.index', icon: ICO.doc },
] },
```

## 7. DataScope

เพิ่ม `purchaseOrder($query, $user, $alias)` และ `ownsPurchaseOrder($user, $deptId)` ตามรูปแบบใน rbac.md
ถ้าข้อมูลเป็นระดับองค์กร (ทุกคนเห็นเหมือนกัน) ไม่ต้องเพิ่ม แต่ให้เขียนคอมเมนต์ใน controller ว่าทำไม
