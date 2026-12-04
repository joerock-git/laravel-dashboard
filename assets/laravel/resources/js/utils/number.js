/**
 * การแสดงตัวเลขให้เหมือนกันทั้งระบบ
 *
 * ฐานข้อมูลเก็บเป็น decimal ทศนิยม 4 ตำแหน่ง (เช่น 90.0000) แต่หน้าจอต้องอ่านง่าย
 * จึงตัดศูนย์ท้ายทิ้ง ใส่ตัวคั่นหลักพัน และเว้นวรรคก่อนหน่วยนับเสมอ
 */

/**
 * ตัวเลขทั่วไป — 90.0000 → "90" · 86.6667 → "86.67" · 12000 → "12,000"
 *
 * @param {*} value              ค่าที่จะแสดง (null/undefined/'' คืน fallback)
 * @param {object} options
 * @param {number} options.max   ทศนิยมสูงสุดที่ยอมให้แสดง (ค่าตั้งต้น 2)
 * @param {string} options.fallback ข้อความเมื่อไม่มีค่า (ค่าตั้งต้น '-')
 */
export function fmtNum(value, { max = 2, fallback = '-' } = {}) {
    if (value === null || value === undefined || value === '') return fallback;

    const n = Number(value);

    if (Number.isNaN(n)) return fallback;

    return n.toLocaleString('th-TH', { maximumFractionDigits: max });
}

/** ตัวเลขพร้อมหน่วยนับ — 90.0000 + "ร้อยละ" → "90 ร้อยละ" */
export function fmtUnit(value, unit, options = {}) {
    const text = fmtNum(value, options);

    return unit && text !== (options.fallback ?? '-') ? `${text} ${unit}` : text;
}

/** ร้อยละความสำเร็จ — 103.3300 → "103.33%" */
export function fmtPercent(value, { max = 2, fallback = '-' } = {}) {
    const text = fmtNum(value, { max, fallback });

    return text === fallback ? text : `${text}%`;
}

/**
 * เป้าหมายตามทิศทางของตัวชี้วัด (10 ต.ค. 69)
 *
 *   อยู่ในช่วง    → "20–30"  (เกณฑ์ขั้นต่ำ = ขอบล่าง · เป้าหมาย = ขอบบน)
 *   เท่ากับค่ากำหนด → "= 12"
 *   อื่น ๆ         → "30" เหมือนเดิม
 *
 * ใช้ทุกจุดที่แสดงเป้าหมาย ไม่งั้นตัวชี้วัดแบบช่วงจะเห็นแค่ขอบบนแล้วเข้าใจว่าเป้าคือ 30
 */
export function fmtTarget(target, direction, threshold = null, { max = 2, fallback = '-' } = {}) {
    if (target === null || target === undefined || target === '') return fallback;

    if (direction === 'in_range' && threshold !== null && threshold !== undefined && threshold !== '') {
        const [lo, hi] = [Number(threshold), Number(target)].sort((a, b) => a - b);

        return `${fmtNum(lo, { max })}–${fmtNum(hi, { max })}`;
    }

    return direction === 'equal' ? `= ${fmtNum(target, { max })}` : fmtNum(target, { max, fallback });
}
