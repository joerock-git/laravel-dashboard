/**
 * ตัวจัดรูปแบบวันที่กลางของระบบ — ใช้ทุกหน้าจอ ห้ามพิมพ์ค่าดิบจากฐานข้อมูลลงหน้าเว็บโดยตรง
 *
 * ฐานข้อมูลเก็บเป็น ค.ศ. (ISO) แต่หน้าจอทุกที่ต้องแสดงเป็น พ.ศ.
 * รองรับค่าที่ Laravel ส่งมาได้ทุกแบบ:
 *   '2025-10-01'                        (cast date)
 *   '2025-10-01T00:00:00.000000Z'       (cast datetime / ISO)
 *   '2025-10-01 08:30:00'               (ไม่ได้ cast)
 */

const BE_OFFSET = 543;

const MONTHS_TH_SHORT = [
    'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
    'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.',
];

const pad = (n) => String(n).padStart(2, '0');

/** แยกส่วนวัน-เวลาออกจากค่าที่รับมา โดยไม่แปลง timezone (ค่าจากฐานข้อมูลเป็นเวลาท้องถิ่นอยู่แล้ว) */
function parse(value) {
    if (!value) return null;

    const s = String(value);
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
    if (!m) return null;

    return {
        year:   Number(m[1]),
        month:  Number(m[2]),
        day:    Number(m[3]),
        hour:   m[4] ?? null,
        minute: m[5] ?? null,
    };
}

/** 2025-10-01… → 01/10/2568 */
export function fmtDate(value, fallback = '-') {
    const d = parse(value);
    if (!d) return fallback;

    return `${pad(d.day)}/${pad(d.month)}/${d.year + BE_OFFSET}`;
}

/** 2025-10-01… → 1 ต.ค. 2568 */
export function fmtDateShort(value, fallback = '-') {
    const d = parse(value);
    if (!d) return fallback;

    return `${d.day} ${MONTHS_TH_SHORT[d.month - 1]} ${d.year + BE_OFFSET}`;
}

/** 2025-10-01T08:30… → 01/10/2568 08:30 น. */
export function fmtDateTime(value, fallback = '-') {
    const d = parse(value);
    if (!d) return fallback;

    const date = `${pad(d.day)}/${pad(d.month)}/${d.year + BE_OFFSET}`;

    return d.hour === null ? date : `${date} ${d.hour}:${d.minute} น.`;
}

/** ช่วงวันที่ เช่น 01/10/2568 – 31/12/2568 */
export function fmtDateRange(from, to, fallback = '-') {
    const a = fmtDate(from, '');
    const b = fmtDate(to, '');

    if (!a && !b) return fallback;
    if (!a) return `ถึง ${b}`;
    if (!b) return `ตั้งแต่ ${a}`;

    return `${a} – ${b}`;
}

/** ตัดเหลือ YYYY-MM-DD สำหรับส่งเข้า DatePicker / ฟอร์ม · รับทั้งสตริงจากฐานข้อมูลและ Date (ใช้วันที่ตามเวลาเครื่อง) */
export function toIsoDate(value) {
    if (value instanceof Date) {
        return isNaN(value) ? '' : `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}`;
    }
    const d = parse(value);

    return d ? `${d.year}-${pad(d.month)}-${pad(d.day)}` : '';
}
