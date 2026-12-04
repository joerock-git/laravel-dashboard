# สารบัญ class และ component (จาก `resources/css/app.css` ใน `assets/laravel/`)

ใช้ชื่อในรายการนี้ก่อนเสมอ อย่าตั้งชื่อ class ใหม่ที่ทำหน้าที่เดียวกัน
ใช้เฉพาะตัวแปรที่มีในตารางนี้ — ตัวแปรที่ไม่ได้ประกาศไว้ CSS จะเงียบ ไม่ error แต่สีหาย
สีทุกค่าต้องมาจากตัวแปร dark mode จึงทำงานเอง (สลับด้วย `body.dark`)

## ตัวแปร (`:root` / `body.dark`)

| ตัวแปร | ใช้กับ |
|---|---|
| `--bg` `--bg2` `--bg3` `--bg4` `--white` `--card` `--field-bg` | พื้นหลังหน้า · พื้นป้าย/แถบรอง (`.tag`) · แถบบน/modal · การ์ด · ช่องกรอก |
| `--border` `--border2` | เส้นขอบ |
| `--text` `--text2` `--muted` `--muted2` | ข้อความหลัก → รอง → จาง |
| `--accent` `--accent2` `--al` `--alb` | สีหลัก (#5B5FED) และพื้นอ่อนของมัน |
| `--green/--gs` `--red/--rs` `--amber/--as` `--purple/--ps` `--teal/--ts` | สีสถานะ + พื้นอ่อนคู่กัน |
| `--r` `--r2` `--sh` | มุมโค้ง 14px / 16px · เงา |
| `--font` `--font-mono` | IBM Plex Sans Thai / IBM Plex Mono |
| `--nav-h` `--sb-w` | ความสูงแถบบน · ความกว้าง sidebar |

## โครงหน้า

| class | ใช้ |
|---|---|
| `.page-hdr` > `div` (`h2` + `p`) + `.hdr-actions` | หัวหน้า: ชื่อ + คำอธิบายซ้าย · ปุ่มขวา |
| `.ctx` > `.ctx-left` / `.ctx-right` · `.ctx-k` · `.sep` | แถบสรุปตัวเลข + ตัวกรอง เหนือตาราง |
| `.card` > `.card-hdr` (`.card-hdr-title`) + `.card-body` | กล่องเนื้อหา · การ์ดที่วางต่อกันเว้นระยะให้เอง |
| `.grid2` | 2 คอลัมน์ (จอแคบเหลือ 1) |
| `.coming-soon` | หน้าที่ยังไม่ทำ |

## ปุ่ม (`.btn` + แบบ + ขนาด)

| class | ใช้กับ action |
|---|---|
| `.btn-primary` | เพิ่ม / บันทึก (`create`, ปุ่มหลักในฟอร์ม) |
| `.btn-ghost` | แก้ไข · ส่งออก · ยกเลิก (`update`, `export`) |
| `.btn-soft` | ปุ่มรองที่ต้องเด่นกว่า ghost เช่น อนุมัติ (`approve`) |
| `.btn-ghost.btn-del` | ลบในแถวตาราง (`delete`) — ขึ้นแดงตอน hover |
| `.btn-danger` | ยืนยันลบ / งานอันตรายในกล่องยืนยัน |
| `.btn-sm` `.btn-xs` | ปุ่มในแถวตาราง |

## ตาราง

| class | ใช้ |
|---|---|
| `table.tbl` (อยู่ใน `.card`) | ตารางทุกหน้า |
| `th.tc` `th.tr` `.tc` `.tr` | จัดกลาง / ขวา (ตัวเลขชิดขวา) |
| `.name` + `.sub` | ชื่อหลักในเซลล์ + บรรทัดรอง |
| `tr.off` | แถวที่ปิดใช้งาน (จาง) |
| `.td-empty` หรือ `.empty` | แถว "ยังไม่มีข้อมูล" |
| `.nowrap` | เซลล์ปุ่มจัดการ |
| `.pager` | แบ่งหน้าใต้ตาราง |
| `HScrollTable` (component) | ตารางกว้างที่ต้องเลื่อนแนวนอน |

## ฟอร์ม

| class | ใช้ |
|---|---|
| `.lbl` (+ `.req` = ช่องบังคับ มี * แดง) · `.lbl-xs` | ป้ายชื่อช่อง |
| `.inp` `.inp-sm` (input/select/textarea) | ช่องกรอก ความสูงเท่ากันทุกชนิด |
| `.is-invalid` + `.err` | ขอบแดง + ข้อความ error (ผูกกับ `form.errors`) |
| `.hint` `.lenhint` | คำอธิบายใต้ช่อง · ตัวนับความยาว |
| `.chk` | checkbox + ข้อความ |
| `.upload-row` | แถวเลือกไฟล์ + คำอธิบาย + ปุ่ม |
| `.alert-danger` | สรุปข้อผิดพลาดบนฟอร์ม |

## Modal

```html
<div v-if="show" class="modal-bg">
  <div class="modal">
    <div class="modal-hdr"><h3>หัวข้อ</h3><button class="x" @click="show = false">✕</button></div>
    <div class="modal-body"> ...ช่องกรอก... </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" @click="show = false">ยกเลิก</button>
      <button class="btn btn-primary" :disabled="form.processing" @click="submit">บันทึก</button>
    </div>
  </div>
</div>
```

## ป้ายและข้อความ

| class | ใช้ |
|---|---|
| `.pill` + `.ok` `.off-pill` `.info` `.warn` `.danger` `.purple` `.teal` | ป้ายสถานะในตาราง |
| `.tag` | ป้ายเทาเรียบ |
| `.sw` (+ `.on`) > `.dot` | สวิตช์เปิด/ปิดในตาราง |
| `.alert-warn` `.alert-ok` | แถบแจ้งเตือนบนหน้า |
| `.link` `.mono` | ลิงก์ในข้อความ · ตัวเลข/รหัสแบบ monospace |

## Component (`resources/js/Components/`)

| component | ใช้ |
|---|---|
| `AlertNote` (`kind="warn|info|ok|danger"`) | กล่องหมายเหตุบนหน้า |
| `SearchSelect` (`v-model`, `:options="[{value,label,hint}]"`) | dropdown ค้นหาได้ |
| `DatePicker` (`v-model` = 'YYYY-MM-DD', แสดง พ.ศ.) | เลือกวันที่ |
| `FilePicker` (`v-model`, `multiple`, `accept`) | เลือกไฟล์ |
| `HScrollTable` | ห่อตารางกว้าง |
| `Toast` / `CustomConfirmDialog` | วางไว้ใน AppLayout แล้ว ไม่ต้องใส่เอง |

## Composable / util

| | ใช้ |
|---|---|
| `usePermission().can(key, action)` | ซ่อนปุ่ม/เมนู |
| `useConfirmDialog()` → `confirmDelete` `confirmDanger` `confirmWarning` `confirmInfo` `alertWarning` `alertInfo` `confirmDialog({...})` | กล่องยืนยัน คืน Promise<boolean> |
| `useToast().toast('success'\|'error'\|'info'\|'warning', 'ข้อความ')` | แจ้งผลแบบลอย (flash จาก backend แสดงเองอยู่แล้ว) |
| `@/utils/form` → `requireFields(form, {field: 'ชื่อช่อง'})` | ตรวจช่องบังคับก่อนส่ง |
| `@/utils/date` → `fmtDate` `fmtDateShort` `fmtDateTime` `fmtDateRange` `toIsoDate` | วันที่ภาษาไทย พ.ศ. |
| `@/utils/number` → `fmtNum` `fmtUnit` `fmtPercent` | ตัวเลขมีจุลภาค |

## `<style scoped>` ใช้เมื่อไร

เฉพาะสิ่งที่มีหน้าเดียวใช้ ถ้าเริ่มเขียนซ้ำในหน้าที่สอง ให้ย้ายขึ้น `app.css` ส่วน "ส่วนประกอบของหน้า"
ห้ามประกาศ `.inp` `.btn` `.card` `.tbl` ทับใน scoped
