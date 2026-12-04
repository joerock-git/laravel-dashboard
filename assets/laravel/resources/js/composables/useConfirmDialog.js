import { ref } from 'vue';

const show        = ref(false);
const type        = ref('warning');   // danger | warning | info — สีของกล่อง
const icon        = ref('question');  // trash | power | warn | info | question
const title       = ref('');
const message     = ref('');
const confirmText = ref('ยืนยัน');
const cancelText  = ref('ยกเลิก');
const showCancel  = ref(true);
let   resolver    = null;

/** ไอคอนตั้งต้นของแต่ละชนิด ถ้าผู้เรียกไม่ระบุ */
const DEFAULT_ICON = { danger: 'warn', warning: 'warn', info: 'info' };

export function useConfirmDialog() {
    /**
     * กล่องยืนยันกลางของทั้งระบบ — คืนค่า Promise<boolean>
     *
     *   const ok = await confirmDialog('ยืนยันการบันทึก?');
     *   const ok = await confirmDialog({ title, message, type: 'danger', icon: 'trash', confirmText: 'ลบ' });
     *
     * หมายเหตุ: ข้อความปุ่มตั้งต้นคือ "ยืนยัน" เสมอ — คำว่า "ลบ" จะขึ้นก็ต่อเมื่อ
     * เป็นการลบจริง ๆ (confirmDelete) เพื่อไม่ให้ปุ่มสื่อความหมายผิดกับงานอื่น
     */
    function confirmDialog(opts) {
        const o = typeof opts === 'string' ? { message: opts } : (opts || {});

        type.value        = o.type        || 'warning';
        icon.value        = o.icon        || DEFAULT_ICON[type.value] || 'question';
        title.value       = o.title       || 'ยืนยัน';
        message.value     = o.message     || '';
        confirmText.value = o.confirmText || 'ยืนยัน';
        cancelText.value  = o.cancelText  || 'ยกเลิก';
        showCancel.value  = o.showCancel !== false;
        show.value        = true;

        return new Promise(resolve => { resolver = resolve; });
    }

    function _resolve(value) {
        show.value = false;
        if (resolver) { resolver(value); resolver = null; }
    }

    return {
        show, type, icon, title, message, confirmText, cancelText, showCancel,
        confirmDialog,
        _confirm: () => _resolve(true),
        _cancel:  () => _resolve(showCancel.value ? false : true),

        // ─── ลบข้อมูลจริง — ไอคอนถังขยะ ปุ่ม "ลบ" ───
        confirmDelete: (message = 'ยืนยันการลบรายการนี้?', title = 'ยืนยันการลบ') =>
            confirmDialog({ type: 'danger', icon: 'trash', title, message, confirmText: 'ลบ' }),

        // ─── งานที่ส่งผลกว้างแต่ไม่ใช่การลบ เช่น ปิดใช้งาน/ยกเลิก ───
        confirmDanger: (message, title = 'ยืนยัน', confirmText = 'ยืนยัน') =>
            confirmDialog({ type: 'danger', icon: 'warn', title, message, confirmText }),

        confirmWarning: (message, title = 'ยืนยัน') =>
            confirmDialog({ type: 'warning', title, message }),

        confirmInfo: (message, title = 'ยืนยัน') =>
            confirmDialog({ type: 'info', title, message }),

        // ─── แจ้งให้ทราบอย่างเดียว ปุ่มเดียวคือ "รับทราบ" ───
        alertWarning: (message, title = 'แจ้งเตือน') =>
            confirmDialog({ type: 'warning', title, message, confirmText: 'รับทราบ', showCancel: false }),

        alertInfo: (message, title = 'แจ้งให้ทราบ') =>
            confirmDialog({ type: 'info', title, message, confirmText: 'รับทราบ', showCancel: false }),
    };
}
