<script setup>
/**
 * DatePicker — ปฏิทินไทย (พ.ศ.) เขียนด้วย Vue ล้วน ไม่ใช้ไลบรารีภายนอก
 *
 * สัญญาการใช้งาน (เหมือนเดิมทุกที่ที่เคยใช้ปฏิทินเดิม):
 *   v-model  = วันที่แบบ ค.ศ. รูปแบบ 'YYYY-MM-DD' (ตรงกับที่ MySQL เก็บ)
 *   แสดงผล/พิมพ์เอง = พ.ศ. รูปแบบ 'วว/ดด/ปปปป'  เช่น 13/08/2569
 *
 * <DatePicker v-model="form.start_date" placeholder="วันเริ่มต้น" />
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue:  { type: String,  default: '' },
    placeholder: { type: String,  default: 'วว/ดด/ปปปป' },
    error:       { type: Boolean, default: false },
    disabled:    { type: Boolean, default: false },
    clearable:   { type: Boolean, default: true },
    min:         { type: String,  default: '' },   // ค.ศ. 'YYYY-MM-DD'
    max:         { type: String,  default: '' },
});

const emit = defineEmits(['update:modelValue']);

const MONTHS_TH = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
];
const MONTHS_TH_SHORT = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
const DOW_TH = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 's'];
DOW_TH[6] = 'ส';

const BE_OFFSET = 543;

// ─── state ──────────────────────────────────────────────────────
const open      = ref(false);
const openUp    = ref(false);
const text      = ref('');          // ข้อความในช่อง (พ.ศ.)
const typeError = ref('');
const root      = ref(null);
const panel     = ref(null);
const panelTop  = ref(0);
const panelLeft = ref(0);

// เดือน/ปีที่ปฏิทินกำลังแสดง (เก็บเป็น ค.ศ.)
const viewYear  = ref(new Date().getFullYear());
const viewMonth = ref(new Date().getMonth());

// ─── helpers: แปลง ค.ศ. <-> ข้อความ พ.ศ. ────────────────────────
function pad(n) {
    return String(n).padStart(2, '0');
}

/** 'YYYY-MM-DD' (ค.ศ.) → 'วว/ดด/ปปปป' (พ.ศ.) */
function toDisplay(iso) {
    if (!iso) return '';
    const [y, m, d] = iso.substring(0, 10).split('-').map(Number);
    if (!y || !m || !d) return '';
    return `${pad(d)}/${pad(m)}/${y + BE_OFFSET}`;
}

/** 'วว/ดด/ปปปป' (พ.ศ.) → 'YYYY-MM-DD' (ค.ศ.) | null ถ้าไม่ถูกต้อง */
function parseDisplay(str) {
    const m = String(str).trim().match(/^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$/);
    if (!m) return null;

    const day = +m[1];
    const mon = +m[2];
    const be  = +m[3];

    // ปี <= 2300 แปลว่าผู้ใช้พิมพ์ ค.ศ. มา
    if (be <= 2300) return 'CE_YEAR';

    const ce = be - BE_OFFSET;
    const dt = new Date(ce, mon - 1, day);

    if (dt.getFullYear() !== ce || dt.getMonth() !== mon - 1 || dt.getDate() !== day) return null;

    return `${ce}-${pad(mon)}-${pad(day)}`;
}

function isoOf(y, m, d) {
    return `${y}-${pad(m + 1)}-${pad(d)}`;
}

// ─── ค่าที่เลือกอยู่ ────────────────────────────────────────────
const selected = computed(() => {
    if (!props.modelValue) return null;
    const [y, m, d] = props.modelValue.substring(0, 10).split('-').map(Number);
    return y && m && d ? { y, m: m - 1, d } : null;
});

const todayIso = isoOf(new Date().getFullYear(), new Date().getMonth(), new Date().getDate());

// ─── ตารางวันที่ 6 สัปดาห์ ──────────────────────────────────────
const days = computed(() => {
    const first     = new Date(viewYear.value, viewMonth.value, 1);
    const startDow  = first.getDay();                                    // 0 = อาทิตย์
    const daysInCur = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const daysInPre = new Date(viewYear.value, viewMonth.value, 0).getDate();

    const cells = [];

    // วันของเดือนก่อนหน้า
    for (let i = startDow - 1; i >= 0; i--) {
        cells.push({ day: daysInPre - i, outside: true, iso: null });
    }

    // วันของเดือนปัจจุบัน
    for (let d = 1; d <= daysInCur; d++) {
        cells.push({ day: d, outside: false, iso: isoOf(viewYear.value, viewMonth.value, d) });
    }

    // เติมให้ครบ 42 ช่อง
    let next = 1;
    while (cells.length < 42) {
        cells.push({ day: next++, outside: true, iso: null });
    }

    return cells;
});

const years = computed(() => {
    const list = [];
    for (let y = viewYear.value - 80; y <= viewYear.value + 20; y++) list.push(y);
    return list;
});

function disabledIso(iso) {
    if (!iso) return true;
    if (props.min && iso < props.min) return true;
    if (props.max && iso > props.max) return true;
    return false;
}

// ─── การเปิด/ปิดปฏิทิน ──────────────────────────────────────────

const PANEL_W = 270;

/**
 * วางแผงปฏิทินด้วย position:fixed แล้วคำนวณพิกัดจากช่องกรอก
 *
 * เดิมใช้ absolute ซึ่งถูกกล่องแม่ที่มี overflow ตัด (เช่นตารางที่เลื่อนแนวนอนได้)
 * และล้นขอบขวาจอเมื่อช่องกรอกอยู่ชิดขวา จึงต้องหลุดออกจาก flow แล้วหนีบไว้ในจอเอง
 */
function place() {
    const rect = root.value?.getBoundingClientRect();
    if (! rect) return;

    const h = panel.value?.offsetHeight ?? 320;
    const up = rect.bottom + h + 8 > window.innerHeight && rect.top > h + 8;

    openUp.value = up;
    panelTop.value = up ? rect.top - h - 6 : rect.bottom + 6;

    // ชิดซ้ายกับช่องกรอกเป็นหลัก แล้วหนีบไม่ให้ล้นขอบจอทั้งสองด้าน
    panelLeft.value = Math.max(8, Math.min(rect.left, window.innerWidth - PANEL_W - 8));
}

async function openPanel() {
    if (props.disabled) return;

    const base = selected.value ?? { y: new Date().getFullYear(), m: new Date().getMonth() };
    viewYear.value  = base.y;
    viewMonth.value = base.m;
    open.value      = true;

    await nextTick();
    place();

    // เลื่อนหน้าหรือเลื่อนตารางแล้วแผงต้องตามช่องกรอกไปด้วย
    window.addEventListener('scroll', place, true);
    window.addEventListener('resize', place);
}

function closePanel() {
    open.value = false;
    window.removeEventListener('scroll', place, true);
    window.removeEventListener('resize', place);
}

function toggle() {
    open.value ? closePanel() : openPanel();
}

function onOutside(e) {
    if (! open.value) return;

    // แผงถูก Teleport ไปที่ body จึงไม่ได้อยู่ใน root ต้องเช็คแยก
    const inside = root.value?.contains(e.target) || panel.value?.contains(e.target);

    if (! inside) closePanel();
}

function onEsc(e) {
    if (e.key === 'Escape') closePanel();
}

onMounted(() => {
    document.addEventListener('mousedown', onOutside);
    document.addEventListener('keydown', onEsc);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutside);
    document.removeEventListener('keydown', onEsc);
});

// ─── การเลือก / พิมพ์ ───────────────────────────────────────────
function pick(cell) {
    if (cell.outside || disabledIso(cell.iso)) return;
    typeError.value = '';
    emit('update:modelValue', cell.iso);
    closePanel();
}

function pickToday() {
    if (disabledIso(todayIso)) return;
    typeError.value = '';
    emit('update:modelValue', todayIso);
    closePanel();
}

function clear() {
    typeError.value = '';
    text.value = '';
    emit('update:modelValue', '');
    closePanel();
}

function commitText() {
    const raw = text.value.trim();

    if (raw === '') {
        typeError.value = '';
        emit('update:modelValue', '');
        return;
    }

    const parsed = parseDisplay(raw);

    if (parsed === 'CE_YEAR') {
        typeError.value = `กรุณาพิมพ์ปี พ.ศ. (เช่น ${new Date().getFullYear() + BE_OFFSET})`;
        text.value = toDisplay(props.modelValue);
        return;
    }

    if (!parsed) {
        typeError.value = 'รูปแบบวันที่ไม่ถูกต้อง (วว/ดด/ปปปป)';
        text.value = toDisplay(props.modelValue);
        return;
    }

    if (disabledIso(parsed)) {
        typeError.value = 'วันที่อยู่นอกช่วงที่กำหนด';
        text.value = toDisplay(props.modelValue);
        return;
    }

    typeError.value = '';
    emit('update:modelValue', parsed);
}

function prevMonth() {
    viewMonth.value === 0 ? (viewMonth.value = 11, viewYear.value--) : viewMonth.value--;
}

function nextMonth() {
    viewMonth.value === 11 ? (viewMonth.value = 0, viewYear.value++) : viewMonth.value++;
}

// sync ข้อความในช่องเมื่อค่าภายนอกเปลี่ยน
watch(() => props.modelValue, v => { text.value = toDisplay(v); }, { immediate: true });
</script>

<template>
    <div ref="root" class="dp" :class="{ 'dp-err': error || typeError, 'dp-disabled': disabled }">
        <div class="dp-field">
            <input
                v-model="text"
                class="dp-inp"
                :placeholder="placeholder"
                :disabled="disabled"
                inputmode="numeric"
                @focus="openPanel"
                @keydown.enter.prevent="commitText(); closePanel()"
                @blur="commitText"
            >
            <button v-if="clearable && modelValue && !disabled" type="button" class="dp-btn dp-clear" title="ล้างวันที่" @click="clear">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <button type="button" class="dp-btn" :disabled="disabled" title="เปิดปฏิทิน" @click="toggle">
                <svg viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </button>
        </div>

        <div v-if="typeError" class="dp-msg">{{ typeError }}</div>

        <Teleport to="body">
        <div v-if="open" ref="panel" class="dp-panel" :class="{ up: openUp }"
             :style="{ top: panelTop + 'px', left: panelLeft + 'px' }">
            <div class="dp-hdr">
                <button type="button" class="dp-nav" title="เดือนก่อนหน้า" @click="prevMonth">
                    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                </button>

                <select v-model.number="viewMonth" class="dp-sel">
                    <option v-for="(m, i) in MONTHS_TH" :key="m" :value="i">{{ m }}</option>
                </select>

                <select v-model.number="viewYear" class="dp-sel dp-sel-y">
                    <option v-for="y in years" :key="y" :value="y">{{ y + 543 }}</option>
                </select>

                <button type="button" class="dp-nav" title="เดือนถัดไป" @click="nextMonth">
                    <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>

            <div class="dp-dow">
                <div v-for="(d, i) in DOW_TH" :key="d" :class="{ we: i === 0 || i === 6 }">{{ d }}</div>
            </div>

            <div class="dp-grid">
                <button
                    v-for="(c, i) in days" :key="i"
                    type="button"
                    class="dp-day"
                    :class="{
                        out:      c.outside,
                        today:    c.iso === todayIso,
                        act:      c.iso && c.iso === modelValue,
                        we:       i % 7 === 0 || i % 7 === 6,
                        disabled: !c.outside && disabledIso(c.iso),
                    }"
                    :disabled="c.outside || disabledIso(c.iso)"
                    @click="pick(c)"
                >{{ c.day }}</button>
            </div>

            <div class="dp-foot">
                <span class="dp-hint">{{ MONTHS_TH_SHORT[viewMonth] }} {{ viewYear + 543 }}</span>
                <div class="dp-foot-btns">
                    <button type="button" class="dp-txt-btn" @click="pickToday">วันนี้</button>
                    <button v-if="clearable" type="button" class="dp-txt-btn" @click="clear">ล้าง</button>
                </div>
            </div>
        </div>
        </Teleport>
    </div>
</template>

<style scoped>
/* แผงปฏิทินถูก Teleport ไปที่ body จึงต้องประกาศนอก scope ไม่งั้นสไตล์ไม่ติด */
.dp{position:relative;width:100%}

.dp-field{display:flex;align-items:center;gap:.15rem;height:38px;padding:0 .35rem 0 .7rem;border-radius:9px;border:1px solid var(--border);background:var(--field-bg);transition:.15s}
.dp-field:focus-within{border-color:var(--accent)}
.dp-err .dp-field{border-color:var(--red)}
.dp-disabled .dp-field{opacity:.6}

.dp-inp{flex:1;min-width:0;height:100%;border:none;outline:none;background:transparent;color:var(--text);font-family:var(--font);font-size:.87rem}
.dp-inp::placeholder{color:var(--muted2)}

.dp-btn{width:26px;height:26px;border:none;background:transparent;border-radius:6px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--muted);flex-shrink:0}
.dp-btn:hover{background:var(--al);color:var(--accent)}
.dp-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.dp-clear svg{width:12px;height:12px}

.dp-msg{font-size:.74rem;color:var(--red);margin-top:.25rem}

/* ─── ปฏิทิน ─── */
.dp-panel{position:fixed;z-index:1200;width:270px;background:var(--bg3);border:1px solid var(--border);border-radius:12px;box-shadow:0 12px 28px rgba(0,0,0,.16);padding:.6rem}

.dp-hdr{display:flex;align-items:center;gap:.3rem;margin-bottom:.5rem}
.dp-nav{width:26px;height:26px;border:1px solid var(--border);background:transparent;border-radius:7px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--muted);flex-shrink:0}
.dp-nav:hover{border-color:var(--accent2);color:var(--accent);background:var(--al)}
.dp-nav svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.dp-sel{flex:1;min-width:0;height:26px;border:1px solid var(--border);border-radius:7px;background:var(--field-bg);color:var(--text);font-family:var(--font);font-size:.8rem;padding:0 .25rem;cursor:pointer}
.dp-sel-y{max-width:78px}

.dp-dow{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;margin-bottom:2px}
.dp-dow div{text-align:center;font-size:.68rem;font-weight:700;color:var(--muted2);padding:.2rem 0}
.dp-dow .we{color:var(--red)}

.dp-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px}
.dp-day{height:30px;border:1px solid transparent;border-radius:7px;background:transparent;color:var(--text2);font-family:var(--font);font-size:.82rem;cursor:pointer;transition:.1s}
.dp-day:hover:not(:disabled){background:var(--field-bg);color:var(--text)}
.dp-day.we{color:var(--red)}
.dp-day.out{visibility:hidden}
.dp-day.today{border-color:var(--accent2);font-weight:700}
.dp-day.act{background:var(--accent);border-color:var(--accent);color:#fff;font-weight:700}
.dp-day.act:hover{background:var(--accent)}
.dp-day.disabled{opacity:.3;cursor:not-allowed}

.dp-foot{display:flex;align-items:center;justify-content:space-between;margin-top:.5rem;padding-top:.45rem;border-top:1px solid var(--border)}
.dp-hint{font-size:.72rem;color:var(--muted)}
.dp-foot-btns{display:flex;gap:.35rem}
.dp-txt-btn{border:none;background:transparent;color:var(--accent);font-family:var(--font);font-size:.78rem;font-weight:600;cursor:pointer;padding:.15rem .4rem;border-radius:6px}
.dp-txt-btn:hover{background:var(--al)}
</style>
