/*
 * ข้อมูลแบรนด์ของระบบ — แก้ที่ไฟล์นี้ที่เดียว
 * ใช้โดย AppLayout (โลโก้/ชื่อบนแถบบน), Login + AuthShell (แผงซ้าย), Home + AppLayout (หัวกลุ่มโมดูล)
 */
export const BRAND = {
    appShort: 'APP',               // ตัวหนาบนแถบบน
    appRest:  'Dashboard',         // ตัวสีอ่อนต่อท้าย
    logo:     '/images/logo.svg',  // โลโก้ชั่วคราว — วางโลโก้จริงใน public/images/ แล้วแก้ path นี้
    logoAlt:  'ตราสัญลักษณ์',
    orgName:  'ชื่อหน่วยงาน',
    orgSub:   'ชื่อองค์กรแม่',
    eyebrow:  'APP DASHBOARD',
    heroTop:  'ข้อมูลที่ขับเคลื่อน',
    heroName: 'ชื่อหน่วยงาน',
    tagline:  'ระบบสารสนเทศเพื่อการบริหารจัดการ',
    features: [
        'ติดตามข้อมูลสำคัญในที่เดียว',
        'บันทึกและอนุมัติเป็นขั้นตอน ตรวจย้อนหลังได้',
        'สิทธิ์แยกตามบทบาทและหน่วยงาน',
    ],
    storageKey: 'app-dashboard-sb', // จำสถานะ sidebar ใน localStorage
};

/*
 * กลุ่มของโมดูล — key ต้องตรงกับ 'group' ใน ModuleRegistry.php
 * ใช้เป็นหัวข้อการ์ดหน้าแรกและหัวข้อเมนูข้าง
 */
export const GROUPS = [
    { key: 'main',   label: 'ระบบงาน' },
    { key: 'system', label: 'ผู้ดูแลระบบ' },
];
