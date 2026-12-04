/**
 * มาตรฐานการบังคับกรอกข้อมูลฝั่งหน้าจอ — ใช้ร่วมกันทุกฟอร์มในระบบ
 *
 * วิธีใช้ในหน้า Vue
 *   1. label ที่บังคับกรอก ใส่ class "req"  → ระบบเติมเครื่องหมาย * สีแดงให้เอง
 *   2. ช่องกรอกผูก :class="{ 'is-invalid': form.errors.x }" → ขอบแดงเมื่อกดบันทึกแล้วไม่ครบ
 *   3. ก่อน submit เรียก requireFields()    → กันการส่งข้อมูลไม่ครบไปถึงเซิร์ฟเวอร์
 *
 *   if (! requireFields(form, { code: 'รหัสตัวชี้วัด', name: 'ชื่อตัวชี้วัด' })) return;
 *
 * ฝั่งเซิร์ฟเวอร์ยังตรวจซ้ำเสมอ — ตัวนี้เป็นเพียงชั้นแรกเพื่อให้ผู้ใช้เห็นทันที
 */

/** ค่าว่างหรือไม่ (รองรับทั้งข้อความ ตัวเลข อาร์เรย์ และ null) */
function isEmpty(value) {
    if (value === null || value === undefined) return true;
    if (typeof value === 'string') return value.trim() === '';
    if (Array.isArray(value)) return value.length === 0;

    return false;
}

/**
 * ตรวจว่าฟิลด์ที่บังคับกรอกครบหรือไม่ ถ้าไม่ครบจะใส่ข้อความผิดพลาดลงในฟอร์มให้
 *
 * @param {object} form   Inertia useForm
 * @param {object} fields { ชื่อฟิลด์: 'ชื่อที่แสดงให้ผู้ใช้' }
 * @returns {boolean} true = ครบถ้วน
 */
export function requireFields(form, fields) {
    const errors = {};

    Object.entries(fields).forEach(([key, label]) => {
        if (isEmpty(form[key])) {
            errors[key] = `กรุณาระบุ${label}`;
        }
    });

    // ผ่านแล้วต้องล้างข้อความผิดพลาดเดิมทิ้ง ไม่ให้ขอบแดงค้างจากการกดครั้งก่อน
    if (Object.keys(errors).length === 0) {
        Object.keys(fields).forEach(key => form.clearErrors(key));

        return true;
    }

    if (Object.keys(errors).length > 0) {
        form.setError(errors);

        // เลื่อนไปยังช่องแรกที่ยังไม่ได้กรอก
        requestAnimationFrame(() => {
            document.querySelector('.is-invalid, [aria-invalid="true"]')
                ?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        });

        return false;
    }

    return true;
}
