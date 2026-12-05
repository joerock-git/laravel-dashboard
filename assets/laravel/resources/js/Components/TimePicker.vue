<script setup>
/**
 * TimePicker — เลือกเวลาแบบ 24 ชั่วโมง หน้าตาและการทำงานชุดเดียวกับ DatePicker
 * ไม่ใช้ <input type="time"> เพราะเบราว์เซอร์แสดง AM/PM ตามภาษาเครื่องผู้ใช้
 *
 *   v-model = 'HH:MM' เช่น '13:30' · ว่าง = ''
 *   <TimePicker v-model="form.start_time" :step="15" :min-hour="6" :max-hour="22" :error="!! form.errors.start_time" />
 *
 * คลิกชั่วโมง → เลือกค้างไว้ · คลิกนาที → บันทึกแล้วปิดแผง · พิมพ์เองได้ (13:30 / 1330 / 13.30)
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue:  { type: String,  default: '' },
    placeholder: { type: String,  default: 'ชช:นน' },
    step:        { type: Number,  default: 15 },   // ช่วงนาทีในแผง: 5 · 10 · 15 · 30
    minHour:     { type: Number,  default: 0 },
    maxHour:     { type: Number,  default: 23 },
    error:       { type: Boolean, default: false },
    disabled:    { type: Boolean, default: false },
    clearable:   { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

const pad = (n) => String(n).padStart(2, '0');

// ─── state ──────────────────────────────────────────────────────
const open      = ref(false);
const text      = ref('');
const typeError = ref('');
const root      = ref(null);
const panel     = ref(null);
const panelTop  = ref(0);
const panelLeft = ref(0);
const hour      = ref(null);   // ชั่วโมงที่เลือกค้างในแผง

const HOURS   = Array.from({ length: 24 }, (_, h) => h);
const minutes = computed(() => {
    const list = [];
    for (let m = 0; m < 60; m += props.step) list.push(m);
    return list;
});

const curH = computed(() => (props.modelValue ? +props.modelValue.slice(0, 2) : null));
const curM = computed(() => (props.modelValue ? +props.modelValue.slice(3, 5) : null));

const hourDisabled = (h) => h < props.minHour || h > props.maxHour;

/** '13:30' · '1330' · '13.30' · '9' → 'HH:MM' | null */
function parse(str) {
    const m = String(str).trim().match(/^(\d{1,2})(?:[:.]?(\d{2}))?$/);
    if (! m) return null;
    const h = +m[1];
    const mi = m[2] === undefined ? 0 : +m[2];
    if (h > 23 || mi > 59) return null;
    return `${pad(h)}:${pad(mi)}`;
}

// ─── เปิด/ปิดแผง (วางแบบ fixed เหมือน DatePicker ไม่ถูก overflow ของกล่องแม่ตัด) ───
const PANEL_W = 250;

function place() {
    const rect = root.value?.getBoundingClientRect();
    if (! rect) return;
    const h = panel.value?.offsetHeight ?? 260;
    const up = rect.bottom + h + 8 > window.innerHeight && rect.top > h + 8;
    panelTop.value = up ? rect.top - h - 6 : rect.bottom + 6;
    panelLeft.value = Math.max(8, Math.min(rect.left, window.innerWidth - PANEL_W - 8));
}

async function openPanel() {
    if (props.disabled) return;
    hour.value = curH.value;
    open.value = true;
    await nextTick();
    place();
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
function pickHour(h) {
    if (hourDisabled(h)) return;
    hour.value = h;
    typeError.value = '';
    emit('update:modelValue', `${pad(h)}:${pad(curM.value ?? 0)}`);
}

function pickMinute(m) {
    const h = hour.value ?? curH.value ?? props.minHour;
    typeError.value = '';
    emit('update:modelValue', `${pad(h)}:${pad(m)}`);
    closePanel();
}

function pickNow() {
    const d = new Date();
    const m = Math.round(d.getMinutes() / props.step) * props.step;
    const h = m === 60 ? (d.getHours() + 1) % 24 : d.getHours();
    if (hourDisabled(h)) return;
    typeError.value = '';
    emit('update:modelValue', `${pad(h)}:${pad(m % 60)}`);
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
    const parsed = parse(raw);
    if (! parsed) {
        typeError.value = 'รูปแบบเวลาไม่ถูกต้อง (ชช:นน เช่น 13:30)';
        text.value = props.modelValue;
        return;
    }
    if (hourDisabled(+parsed.slice(0, 2))) {
        typeError.value = `เลือกได้ ${pad(props.minHour)}:00–${pad(props.maxHour)}:59 น.`;
        text.value = props.modelValue;
        return;
    }
    typeError.value = '';
    emit('update:modelValue', parsed);
}

watch(() => props.modelValue, v => { text.value = v ?? ''; }, { immediate: true });
</script>

<template>
    <div ref="root" class="tp" :class="{ 'tp-err': error || typeError, 'tp-disabled': disabled }">
        <div class="tp-field">
            <input
                v-model="text"
                class="tp-inp"
                :placeholder="placeholder"
                :disabled="disabled"
                inputmode="numeric"
                maxlength="5"
                @focus="openPanel"
                @keydown.enter.prevent="commitText(); closePanel()"
                @blur="commitText"
            >
            <span v-if="modelValue" class="tp-unit">น.</span>
            <button v-if="clearable && modelValue && !disabled" type="button" class="tp-btn tp-clear" title="ล้างเวลา" @click="clear">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <button type="button" class="tp-btn" :disabled="disabled" title="เลือกเวลา" @click="toggle">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </button>
        </div>

        <div v-if="typeError" class="tp-msg">{{ typeError }}</div>

        <Teleport to="body">
        <div v-if="open" ref="panel" class="tp-panel" :style="{ top: panelTop + 'px', left: panelLeft + 'px' }">
            <div class="tp-lbl">ชั่วโมง</div>
            <div class="tp-grid tp-h">
                <button
                    v-for="h in HOURS" :key="h" type="button" class="tp-cell"
                    :class="{ act: h === hour, disabled: hourDisabled(h) }"
                    :disabled="hourDisabled(h)"
                    @click="pickHour(h)"
                >{{ pad(h) }}</button>
            </div>

            <div class="tp-lbl">นาที</div>
            <div class="tp-grid tp-m">
                <button
                    v-for="m in minutes" :key="m" type="button" class="tp-cell"
                    :class="{ act: m === curM && hour === curH }"
                    @click="pickMinute(m)"
                >{{ pad(m) }}</button>
            </div>

            <div class="tp-foot">
                <span class="tp-hint">{{ hour !== null ? pad(hour) + ':' + pad(curM ?? 0) + ' น.' : 'เลือกชั่วโมง' }}</span>
                <div class="tp-foot-btns">
                    <button type="button" class="tp-txt-btn" @click="pickNow">ตอนนี้</button>
                    <button v-if="clearable" type="button" class="tp-txt-btn" @click="clear">ล้าง</button>
                </div>
            </div>
        </div>
        </Teleport>
    </div>
</template>

<style scoped>
/* ชุดเดียวกับ DatePicker (.dp-*) — แก้หน้าตาให้แก้คู่กัน */
.tp{position:relative;width:100%}

.tp-field{display:flex;align-items:center;gap:.15rem;height:38px;padding:0 .35rem 0 .7rem;border-radius:9px;border:1px solid var(--border);background:var(--field-bg);transition:.15s}
.tp-field:focus-within{border-color:var(--accent)}
.tp-err .tp-field{border-color:var(--red)}
.tp-disabled .tp-field{opacity:.6}

.tp-inp{flex:1;min-width:0;height:100%;border:none;outline:none;background:transparent;color:var(--text);font-family:var(--font);font-size:.87rem}
.tp-inp::placeholder{color:var(--muted2)}
.tp-unit{font-size:.8rem;color:var(--muted);margin-right:.15rem}

.tp-btn{width:26px;height:26px;border:none;background:transparent;border-radius:6px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--muted);flex-shrink:0}
.tp-btn:hover{background:var(--al);color:var(--accent)}
.tp-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.tp-clear svg{width:12px;height:12px}

.tp-msg{font-size:.74rem;color:var(--red);margin-top:.25rem}

/* ─── แผงเลือกเวลา ─── */
.tp-panel{position:fixed;z-index:1200;width:250px;background:var(--bg3);border:1px solid var(--border);border-radius:12px;box-shadow:0 12px 28px rgba(0,0,0,.16);padding:.6rem}

.tp-lbl{font-size:.68rem;font-weight:700;color:var(--muted2);margin:.1rem 0 .3rem}
.tp-grid{display:grid;gap:2px;margin-bottom:.45rem}
.tp-h{grid-template-columns:repeat(6,1fr)}
.tp-m{grid-template-columns:repeat(4,1fr)}
.tp-cell{height:30px;border:1px solid transparent;border-radius:7px;background:transparent;color:var(--text2);font-family:var(--font);font-size:.82rem;cursor:pointer;transition:.1s}
.tp-cell:hover:not(:disabled){background:var(--field-bg);color:var(--text)}
.tp-cell.act{background:var(--accent);border-color:var(--accent);color:#fff;font-weight:700}
.tp-cell.act:hover{background:var(--accent)}
.tp-cell.disabled{opacity:.3;cursor:not-allowed}

.tp-foot{display:flex;align-items:center;justify-content:space-between;padding-top:.45rem;border-top:1px solid var(--border)}
.tp-hint{font-size:.72rem;color:var(--muted)}
.tp-foot-btns{display:flex;gap:.35rem}
.tp-txt-btn{border:none;background:transparent;color:var(--accent);font-family:var(--font);font-size:.78rem;font-weight:600;cursor:pointer;padding:.15rem .4rem;border-radius:6px}
.tp-txt-btn:hover{background:var(--al)}
</style>
