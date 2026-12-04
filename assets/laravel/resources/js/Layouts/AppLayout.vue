<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import Toast from '@/Components/Toast.vue';
import CustomConfirmDialog from '@/Components/CustomConfirmDialog.vue';
import { usePermission } from '@/composables/usePermission';
import { BRAND, GROUPS } from '@/brand';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { fmtDateTime } from '@/utils/date';

const { can } = usePermission();

// ธีมผูกกับบัญชี (หน้าโปรไฟล์) — ปุ่มบนแถบบนสลับแล้วบันทึกลงบัญชีด้วย ไปเครื่องไหนก็เหมือนเดิม
const isDark = computed(() => page.props.display?.theme === 'dark');
const sbCollapsed = ref(false);

const page = usePage();
const user       = computed(() => page.props.auth?.user);
const department = computed(() => page.props.auth?.department ?? null);

// ─── ไอคอนที่ใช้ซ้ำ ────────────────────────────────────────────
const ICO = {
    dash:   'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    kpi:    'M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM21 16c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z',
    tag:    'M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7h.01',
    upload: 'M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12',
    cal:    'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    check:  'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11',
    chart:  'M3 3v18h18M7 14l4-4 4 4 6-6',
    map:    'M4 6h4v4H4zM16 6h4v4h-4zM10 16h4v4h-4zM8 8h8M12 10v6',
    report: 'M9 17v-6h13M9 17H4V7h5m0 10V7m0 0h13v4H9M3 21h18',
    users:  'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
    shield: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4',
    form:   'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    doc:    'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M16 13H8M16 17H8M10 9H8',
    star:   'M12 2l2.39 7.36H22l-6.18 4.49L18.21 22 12 17.27 5.79 22l2.39-8.15L2 9.36h7.61z',
    clock:  'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    key:    'M15 7h3a5 5 0 015 5 5 5 0 01-5 5h-3m-6 0H6a5 5 0 01-5-5 5 5 0 015-5h3m-2 5h8',
    gear:   'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
};

/* ─── เมนู ───────────────────────────────────────────────────────
 * key ต้องตรงกับ ModuleRegistry (backend) เป๊ะ ๆ เพราะ:
 *   - itemVisible() ใช้ can(sub.perm ?? module.key, sub.action ?? 'view') กรองเมนู
 *   - middleware module:<key> ใน routes/web.php ใช้ key เดียวกัน
 * เพิ่มโมดูลใหม่ → เพิ่มที่ ModuleRegistry.php ก่อน แล้วค่อยเพิ่มที่นี่
 * ------------------------------------------------------------- */
const modules = [
    { key: 'dashboard', label: 'แดชบอร์ด', route: 'dashboard', icon: ICO.dash,
      aliases: ['dashboard'], items: [
        { label: 'ภาพรวม', route: 'dashboard', icon: ICO.dash },
    ] },

    /* ตัวอย่าง module ที่มีหน้าย่อย · หัวข้อคั่น · หน้าที่ต้องใช้สิทธิ์อื่นที่ไม่ใช่ view
    { key: 'kpi', label: 'ทะเบียนตัวชี้วัด', route: 'kpi.index', icon: ICO.kpi,
      aliases: ['kpi'], items: [
        { label: 'ทะเบียนตัวชี้วัด', route: 'kpi.index',          icon: ICO.kpi },
        { header: 'ตั้งค่า' },
        { label: 'หมวดตัวชี้วัด',    route: 'kpi.category.index', icon: ICO.tag },
        { label: 'นำเข้าจาก Excel',  route: 'kpi.import-form',    icon: ICO.upload, action: 'create' },
    ] },
    */

    { key: 'purchase_order', label: 'ใบสั่งซื้อ', route: 'purchase_order.index', icon: ICO.doc,
      aliases: ['purchase_order'], items: [
        { label: 'ใบสั่งซื้อ', route: 'purchase_order.index', icon: ICO.doc },
    ] },

    { key: 'user', label: 'ผู้ใช้งานและสิทธิ์', route: 'user.index', icon: ICO.key,
      aliases: ['user'], items: [
        { label: 'ผู้ใช้งาน', route: 'user.index',      icon: ICO.users },
        { label: 'บทบาทและสิทธิ์', route: 'user.role.index', icon: ICO.key },
    ] },
];

const currentModule = computed(() => {
    return modules.find(m => {
        try {
            if (route().current(m.route) || route().current(m.route.replace('.index', '') + '.*')) return true;
            return (m.aliases ?? []).some(a => route().current(a) || route().current(a + '.*'));
        } catch { return false; }
    }) ?? null;
});

function isActive(r) {
    try { return route().current(r) || route().current(r + '.*'); }
    catch { return false; }
}

// alt = ชื่อ route อื่นที่ให้ไฮไลต์เมนูนี้ด้วย
// แสดง item ตามสิทธิ์ — header แสดงเสมอ, link เช็ค can(perm ?? module.key, action ?? 'view')
// เมนูที่เป็นงานเขียนข้อมูล เช่น "นำเข้าจาก Excel" ระบุ action: 'create' ไว้
// จะได้ไม่โผล่ให้ผู้ใช้ที่เปิดหน้านั้นแล้วโดน 403 อยู่ดี
function itemVisible(sub) {
    if (sub.header) return true;
    return can(sub.perm ?? currentModule.value?.key, sub.action ?? 'view');
}
const visibleItems = computed(() => (currentModule.value?.items ?? []).filter(itemVisible));
// แสดง section ของ module ก็ต่อเมื่อมี item ที่เห็นได้อย่างน้อย 1
const canSeeModule = computed(() => visibleItems.value.some(s => !s.header));

/*
 * นอกโมดูล (หน้าหลัก · กล่องข้อความ) — รายการโมดูลแยกตามกลุ่มระบบ
 *
 * ใช้ auth.modules (ModuleRegistry) ชุดเดียวกับการ์ดหน้าแรก ลำดับ/ชื่อ/ไอคอนจึงตรงกันเสมอ
 * กรองด้วย can(key,'view') ตัวเดียวกับ middleware module:<key> — กลุ่มที่ไม่เหลือโมดูลไม่แสดงหัว
 */

const moduleGroups = computed(() => {
    const mods = (page.props.auth?.modules ?? []).filter(m => can(m.key, 'view'));

    return GROUPS
        .map(g => ({ ...g, items: mods.filter(m => m.group === g.key) }))
        .filter(g => g.items.length);
});

function userInitials() {
    const name = user.value?.name ?? '';
    return name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase() || 'U';
}

const mobileMq = window.matchMedia('(max-width: 768px)');

onMounted(() => {
    if (mobileMq.matches) {
        sbCollapsed.value = true;
    } else {
        const sbSaved = localStorage.getItem(BRAND.storageKey);
        sbCollapsed.value = sbSaved === '0';
    }
    mobileMq.addEventListener('change', e => { if (e.matches) sbCollapsed.value = true; });

});

/* ─── กล่องข้อความ ─── */
const bellOpen = ref(false);

const unread = computed(() => page.props.notifications?.unread ?? 0);
const notifications = computed(() => page.props.notifications?.latest ?? []);

/** กดแล้วทำเครื่องหมายว่าอ่าน แล้วให้เซิร์ฟเวอร์พาไปหน้าที่ต้องทำ */
function openNotification(n) {
    bellOpen.value = false;
    router.post(route('notification.read', n.id));
}

function readAll() {
    router.post(route('notification.read-all'), {}, { preserveScroll: true });
}

/** คลิกที่อื่นให้ปิดกลุ่ม ไม่งั้นค้างทับเนื้อหา */
function closeBell(e) {
    if (! e.target.closest('.bell-wrap')) bellOpen.value = false;
}

onMounted(() => document.addEventListener('click', closeBell));
onUnmounted(() => document.removeEventListener('click', closeBell));

function toggleTheme() {
    router.put(route('profile.theme'), { theme: isDark.value ? 'light' : 'dark' }, { preserveScroll: true, preserveState: true });
}
function toggleSidebar() {
    sbCollapsed.value = !sbCollapsed.value;
    localStorage.setItem(BRAND.storageKey, sbCollapsed.value ? '0' : '1');
}
</script>

<template>
    <div class="app-wrap">
        <!-- Topnav -->
        <nav class="topnav">
            <div class="nav-logo has-sidebar">
                <img :src="BRAND.logo" :alt="BRAND.logoAlt" class="lmark">
                <a href="/home" class="ltxt">{{ BRAND.appShort }}<span>{{ BRAND.appRest }}</span></a>
                <button class="sb-toggle-btn" @click="toggleSidebar">
                    <svg viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
            </div>

            <!-- หน่วยงานที่สังกัด — เป็นขอบเขตข้อมูล (Data Scope) ของผู้ใช้ อ่านอย่างเดียว -->
            <div v-if="department" class="nav-branch-badge">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                {{ department.name }}
            </div>

            <div class="nav-right">
                <span v-if="user?.name" class="nav-role">{{ user.name }}</span>

                <!-- กระดิ่ง — เห็นได้ทุกหน้า บอกว่ามีงานค้างกี่เรื่อง -->
                <div class="bell-wrap">
                    <button class="theme-btn bell-btn" title="กล่องข้อความ" @click="bellOpen = ! bellOpen">
                        <svg viewBox="0 0 24 24">
                            <path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 01-3.46 0"/>
                        </svg>
                        <span v-if="unread > 0" class="bell-dot">{{ unread > 99 ? '99+' : unread }}</span>
                    </button>

                    <div v-if="bellOpen" class="bell-pop">
                        <div class="bell-hd">
                            <b>กล่องข้อความ</b>
                            <button v-if="unread > 0" class="bell-all" @click="readAll">อ่านทั้งหมด</button>
                        </div>

                        <div v-if="! notifications.length" class="bell-empty">ไม่มีข้อความที่ยังไม่อ่าน</div>

                        <button v-for="n in notifications" :key="n.id" class="bell-row"
                                :class="{ unread: ! n.read }" @click="openNotification(n)">
                            <div class="bell-t">{{ n.title }}</div>
                            <div v-if="n.body" class="bell-b">{{ n.body }}</div>
                            <div class="bell-m">
                                <span v-if="n.actor">{{ n.actor }} · </span>{{ fmtDateTime(n.at) }}
                            </div>
                        </button>

                        <Link :href="route('notification.index')" class="bell-more" @click="bellOpen = false">
                            ดูข้อความทั้งหมด →
                        </Link>
                    </div>
                </div>

                <button class="theme-btn" @click="toggleTheme">
                    <svg v-if="!isDark" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                    <svg v-else viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>
                <Link :href="route('profile.show')" class="nav-avatar" title="โปรไฟล์ของฉัน">
                    <img v-if="page.props.display?.avatarUrl" :src="page.props.display.avatarUrl" alt="">
                    <template v-else>{{ userInitials() }}</template>
                </Link>
                <Link :href="route('logout')" method="post" as="button" class="nav-icon-btn" title="ออกจากระบบ">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </Link>
            </div>
        </nav>

        <!-- Body -->
        <div class="app-body">
            <aside class="sidebar" :class="{ collapsed: sbCollapsed }">
                <Link href="/home" class="sb-item sb-back">
                    <svg class="sb-ico" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                    หน้าหลัก
                </Link>

                <!-- กล่องข้อความเป็นของทุกคนที่ล็อกอินได้ ไม่ผูกกับสิทธิ์โมดูลใด -->
                <Link :href="route('notification.index')" class="sb-item"
                      :class="{ act: isActive('notification.index') }">
                    <svg class="sb-ico" viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 01-3.46 0"/>
                    </svg>
                    กล่องข้อความ
                    <span v-if="unread > 0" class="sb-badge">{{ unread > 99 ? '99+' : unread }}</span>
                </Link>

                <div class="sb-divider"></div>

                <template v-if="currentModule && canSeeModule">
                    <div class="sb-section">{{ currentModule.label }}</div>
                    <template v-for="(sub, i) in visibleItems" :key="sub.route ?? `h-${i}`">
                        <div v-if="sub.header" class="sb-sub-section">{{ sub.header }}</div>
                        <Link
                            v-else
                            :href="route(sub.route)"
                            class="sb-item"
                            :class="{ act: isActive(sub.route) || (sub.alt ?? []).some(isActive) }"
                        >
                            <svg class="sb-ico" viewBox="0 0 24 24"><path :d="sub.icon"/></svg>
                            {{ sub.label }}
                        </Link>
                    </template>
                    <div class="sb-divider"></div>
                </template>

                <template v-else-if="! currentModule">
                    <template v-for="g in moduleGroups" :key="g.key">
                        <div class="sb-section">{{ g.label }}</div>
                        <Link v-for="m in g.items" :key="m.key" :href="route(m.route)" class="sb-item">
                            <svg class="sb-ico" viewBox="0 0 24 24"><path :d="m.icon"/></svg>
                            {{ m.label }}
                        </Link>
                    </template>
                    <div class="sb-divider"></div>
                </template>

                <slot name="sidebar" />

                <div class="sb-footer">
                    <Link href="/logout" method="post" as="button" class="sb-item">
                        <svg class="sb-ico" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        ออกจากระบบ
                    </Link>
                </div>
            </aside>

            <main class="main">
                <slot />
            </main>
        </div>
    </div>
    <Toast />
    <CustomConfirmDialog />
</template>

<style scoped>
.app-wrap{height:100vh;display:flex;flex-direction:column}
.app-body{display:flex;flex:1;overflow:hidden}

/* Topnav */
.topnav{height:var(--nav-h);background:var(--bg3);border-bottom:1px solid var(--border);z-index:300;display:flex;align-items:center;padding:0 1.25rem 0 0;gap:.75rem;flex-shrink:0}
.nav-logo{display:flex;align-items:center;gap:.6rem;padding:0 1rem 0 1.25rem;height:100%}
.nav-logo.has-sidebar{width:var(--sb-w);flex-shrink:0;border-right:1px solid var(--border);transition:width .28s cubic-bezier(.32,.72,0,1)}
.lmark{height:30px;width:auto;flex-shrink:0;display:block}
.ltxt{font-size:1.15rem;font-weight:800;color:var(--text);letter-spacing:-.02em;flex:1;white-space:nowrap}
.ltxt span{color:var(--accent)}
.sb-toggle-btn{width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;color:var(--muted);flex-shrink:0}
.sb-toggle-btn:hover{border-color:var(--accent2);color:var(--accent);background:var(--al)}
.sb-toggle-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

/* หน่วยงานที่สังกัด (read-only) */
.nav-branch-badge{display:flex;align-items:center;gap:.45rem;padding:.4rem .8rem;border-radius:8px;background:var(--field-bg);border:1px solid var(--border);font-size:.82rem;font-weight:600;color:var(--text2);white-space:nowrap}
.nav-branch-badge svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;opacity:.6}

/* Nav right */
.nav-right{margin-left:auto;display:flex;align-items:center;gap:.6rem}
.nav-role{font-size:.72rem;font-weight:600;color:var(--muted);background:var(--al);border:1px solid var(--alb);padding:.2rem .55rem;border-radius:6px;white-space:nowrap}
.nav-icon-btn{width:36px;height:36px;border-radius:9px;border:1px solid var(--border);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;color:var(--muted)}
.nav-icon-btn:hover{border-color:#ef4444;color:#ef4444;background:rgba(239,68,68,.1)}
.nav-icon-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sb-badge{margin-left:auto;min-width:18px;height:18px;padding:0 5px;border-radius:999px;
          background:var(--red);color:#fff;font-size:.64rem;font-weight:700;
          display:flex;align-items:center;justify-content:center;line-height:1}

.bell-wrap{position:relative}
.bell-btn:hover{transform:none}
.bell-dot{position:absolute;top:-4px;right:-4px;min-width:17px;height:17px;padding:0 4px;
          border-radius:999px;background:var(--red);color:#fff;font-size:.62rem;font-weight:700;
          display:flex;align-items:center;justify-content:center;line-height:1}
.bell-pop{position:absolute;top:calc(100% + .5rem);right:0;width:330px;max-height:420px;
          overflow-y:auto;z-index:60;border-radius:12px;border:1px solid var(--border);
          background:var(--card);box-shadow:0 16px 40px rgba(15,21,35,.18)}
.bell-hd{display:flex;align-items:center;justify-content:space-between;gap:.5rem;
         padding:.7rem .9rem;border-bottom:1px solid var(--border);font-size:.86rem}
.bell-all{border:0;background:transparent;color:var(--accent);font-family:var(--font);
          font-size:.76rem;font-weight:700;cursor:pointer}
.nav-avatar img{width:100%;height:100%;object-fit:cover;display:block}
.bell-empty{padding:1.4rem .9rem;text-align:center;font-size:.8rem;color:var(--muted)}
.bell-row{display:block;width:100%;text-align:left;padding:.65rem .9rem;border:0;
          border-bottom:1px solid var(--border);background:transparent;cursor:pointer;
          font-family:var(--font);color:var(--text)}
.bell-row:hover{background:var(--bg2)}
.bell-row.unread{background:var(--al)}
.bell-t{font-size:.83rem;font-weight:700;line-height:1.45}
.bell-b{margin-top:.15rem;font-size:.76rem;color:var(--text2);line-height:1.6}
.bell-m{margin-top:.2rem;font-size:.7rem;color:var(--muted)}
.bell-more{display:block;padding:.6rem .9rem;text-align:center;font-size:.78rem;
           font-weight:700;color:var(--accent)}

.theme-btn{width:36px;height:36px;border-radius:9px;border:1px solid var(--border);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;color:var(--muted2)}
.theme-btn:hover{border-color:var(--accent);color:var(--accent);transform:rotate(15deg)}
.theme-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.nav-avatar{width:36px;height:36px;border-radius:50%;overflow:hidden;text-decoration:none;flex-shrink:0;background:linear-gradient(135deg,var(--accent),var(--purple));display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff;cursor:pointer}

/* Sidebar */
.sidebar{width:var(--sb-w);flex-shrink:0;background:var(--bg3);border-right:1px solid var(--border);display:flex;flex-direction:column;overflow-y:auto;overflow-x:hidden;padding:.75rem .6rem 1.25rem;transition:width .28s cubic-bezier(.32,.72,0,1),padding .28s,opacity .18s,border-right-width .28s;scrollbar-width:thin;scrollbar-color:var(--border) transparent}
.sidebar.collapsed{width:0;padding-left:0;padding-right:0;opacity:0;pointer-events:none;border-right-width:0}
.sb-back{color:var(--muted);font-size:.88rem}
.sb-divider{height:1px;background:var(--border);margin:.5rem .5rem .75rem}
.sb-section{font-size:.68rem;font-weight:700;color:var(--muted2);text-transform:uppercase;letter-spacing:.1em;padding:.75rem .7rem .3rem;white-space:nowrap}
.sb-sub-section{font-size:.62rem;font-weight:700;color:var(--muted2);text-transform:uppercase;letter-spacing:.08em;padding:.85rem .75rem .25rem;white-space:nowrap;opacity:.7;border-top:1px solid var(--border);margin:.3rem .25rem 0}
.sb-sub-section:first-of-type{border-top:none;margin-top:0}
.sb-item{display:flex;align-items:center;gap:.6rem;padding:.55rem .75rem;border-radius:8px;font-size:.92rem;font-weight:500;color:var(--muted);transition:.12s;user-select:none;border:1px solid transparent;white-space:nowrap;background:none;width:100%;text-align:left;cursor:pointer}
.sb-item:hover{background:var(--field-bg);color:var(--text)}
.sb-item.act{background:var(--al);color:var(--accent);border-color:var(--alb);font-weight:600}
.sb-ico{width:16px;height:16px;flex-shrink:0;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sb-footer{margin-top:auto;padding-top:.75rem;border-top:1px solid var(--border)}

.main{flex:1;overflow-y:auto;padding:1.5rem 1.75rem;min-width:0}
.main::-webkit-scrollbar{width:5px}
.main::-webkit-scrollbar-track{background:transparent}
.main::-webkit-scrollbar-thumb{background:var(--border2);border-radius:9999px}

/* ─── Mobile (<768px) ─── */
@media (max-width: 768px) {
    .ltxt { display: none !important; }
    .nav-logo.has-sidebar { width: auto !important; padding: 0 .6rem !important; border-right: none !important; gap: .45rem; }
    .sidebar:not(.collapsed) { position: fixed; top: var(--nav-h); left: 0; bottom: 0; z-index: 100; box-shadow: 0 8px 24px rgba(0,0,0,.15); }
    .main { padding: 1rem .9rem; }
    .nav-branch-badge { font-size: .75rem; padding: .25rem .5rem; }
    .nav-role { display: none; }
}
</style>
