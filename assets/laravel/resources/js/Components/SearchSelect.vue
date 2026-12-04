<script setup>
/**
 * ช่องเลือกที่ค้นหาได้
 *
 * <select> ของเบราว์เซอร์ค้นได้แค่พิมพ์ตัวอักษรแรกให้ตรงกัน พอรายการยาวเป็นร้อย
 * (ตัวชี้วัดมี 288 ตัว ชื่อยาว ๆ ขึ้นต้นคล้ายกัน) การหาตัวที่ต้องการกลายเป็นการไถหา
 * ช่องนี้พิมพ์คำไหนก็ได้ที่อยู่ในรหัสหรือชื่อ แล้วกรองให้ทันที
 *
 * ใช้ปุ่มกับรายการที่วาดเอง ไม่ใช่ <select> เพราะเบราว์เซอร์ไม่ให้ใส่ช่องค้นหาข้างใน
 * แต่ยังเดินด้วยคีย์บอร์ดได้ครบ ขึ้น/ลง เลือก Enter ปิด Esc
 *
 * รายการลอยด้วย position:fixed และคำนวณตำแหน่งเอง เพราะอยู่ในกล่องซ้อนที่มี overflow
 * ถ้าใช้ absolute รายการจะถูกขอบกล่องตัด — ปัญหาเดียวกับที่ DatePicker เคยเจอ
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: null },
    /** รายการตัวเลือก — [{ value, label, hint }] */
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: 'เลือกรายการ' },
    searchPlaceholder: { type: String, default: 'พิมพ์เพื่อค้นหา' },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    /** md = สูง 38px เท่า .inp · sm = สูง 30px เท่า .inp-sm */
    size: { type: String, default: 'md' },
});

const emit = defineEmits(['update:modelValue']);

const open    = ref(false);
const term    = ref('');
const active  = ref(0);
const root    = ref(null);
const search  = ref(null);
const listBox = ref(null);
const pos     = ref({ top: 'auto', bottom: 'auto', left: 0, width: 0 });

const selected = computed(
    () => props.options.find(o => String(o.value) === String(props.modelValue)) ?? null,
);

const shown = computed(() => {
    const t = term.value.trim().toLowerCase();

    if (! t) return props.options;

    // ตัดคำด้วยช่องว่าง ต้องเจอครบทุกคำ จะได้พิมพ์ "res ตีพิมพ์" แล้วเจอ
    const words = t.split(/\s+/);

    return props.options.filter((o) => {
        const hay = `${o.label} ${o.hint ?? ''}`.toLowerCase();

        return words.every(w => hay.includes(w));
    });
});

/** วางรายการใต้ช่อง ถ้าที่ว่างด้านล่างไม่พอก็พลิกขึ้นบน */
function place() {
    const el = root.value;
    if (! el) return;

    const r      = el.getBoundingClientRect();
    const below  = window.innerHeight - r.bottom;
    const needed = 300;

    const up = below < needed && r.top > below;

    pos.value = {
        top:    up ? 'auto' : (r.bottom + 4) + 'px',
        bottom: up ? (window.innerHeight - r.top + 4) + 'px' : 'auto',
        left:   r.left + 'px',
        width:  r.width + 'px',
    };
}

async function show() {
    if (props.disabled) return;

    term.value  = '';
    active.value = Math.max(0, shown.value.findIndex(o => o === selected.value));
    open.value  = true;

    place();
    await nextTick();
    search.value?.focus();
    scrollToActive();
}

function hide() {
    open.value = false;
}

function pick(option) {
    emit('update:modelValue', option.value);
    hide();
}

function clear() {
    emit('update:modelValue', null);
    hide();
}

function move(step) {
    if (! shown.value.length) return;

    active.value = (active.value + step + shown.value.length) % shown.value.length;
    scrollToActive();
}

function scrollToActive() {
    nextTick(() => {
        listBox.value?.querySelector('.opt-row.on')?.scrollIntoView({ block: 'nearest' });
    });
}

function onKey(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
    else if (e.key === 'Enter') { e.preventDefault(); if (shown.value[active.value]) pick(shown.value[active.value]); }
    else if (e.key === 'Escape') { e.preventDefault(); hide(); }
}

// พิมพ์ค้นใหม่แล้วต้องชี้ตัวแรกเสมอ ไม่ใช่ค้างที่ลำดับเดิมซึ่งอาจเป็นคนละตัวแล้ว
watch(term, () => { active.value = 0; scrollToActive(); });

function onOutside(e) {
    if (! open.value) return;

    if (! root.value?.contains(e.target) && ! listBox.value?.contains(e.target)) hide();
}

onMounted(() => {
    document.addEventListener('mousedown', onOutside);
    window.addEventListener('scroll', place, true);
    window.addEventListener('resize', place);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutside);
    window.removeEventListener('scroll', place, true);
    window.removeEventListener('resize', place);
});
</script>

<template>
    <div ref="root" class="ss" :class="[size === 'sm' ? 'ss-sm' : '', { open, disabled }]">
        <button type="button" class="ss-btn" :class="{ 'is-invalid': invalid, ph: ! selected }"
                :disabled="disabled" @click="open ? hide() : show()">
            <span class="ss-txt">
                <template v-if="selected">
                    <span v-if="selected.hint" class="ss-hint">{{ selected.hint }}</span>{{ selected.label }}
                </template>
                <template v-else>{{ placeholder }}</template>
            </span>
            <svg class="ss-caret" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M6 9l6 6 6-6" fill="none" stroke="currentColor"
                      stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <Teleport to="body">
            <div v-if="open" ref="listBox" class="ss-pop" :style="pos">
                <div class="ss-search">
                    <input ref="search" v-model="term" class="inp"
                           :placeholder="searchPlaceholder" @keydown="onKey">
                </div>

                <div class="ss-list">
                    <button v-for="(o, i) in shown" :key="o.value" type="button"
                            class="opt-row"
                            :class="{ on: i === active, sel: selected && String(o.value) === String(selected.value) }"
                            @mouseenter="active = i" @click="pick(o)">
                        <span v-if="o.hint" class="ss-hint">{{ o.hint }}</span>{{ o.label }}
                    </button>

                    <div v-if="! shown.length" class="ss-empty">ไม่พบรายการที่ตรงกับ “{{ term }}”</div>
                </div>

                <div class="ss-foot">
                    <span>{{ shown.length }} จาก {{ options.length }} รายการ</span>
                    <button v-if="selected" type="button" class="ss-clear" @click="clear">ล้างที่เลือก</button>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.ss{position:relative;width:100%}

.ss-btn{display:flex;align-items:center;gap:.5rem;width:100%;height:38px;
        padding:0 .7rem;text-align:left;cursor:pointer;
        background:var(--field-bg);border:1px solid var(--border);border-radius:8px;
        color:var(--text);font-family:var(--font);font-size:.87rem}
.ss-sm .ss-btn{height:30px;font-size:.8rem;padding:0 .55rem}
.ss-sm .ss-hint{font-size:.76rem}
.ss-btn:hover:not(:disabled){border-color:var(--accent2)}
.ss-btn:disabled{background:var(--bg2);color:var(--muted);cursor:not-allowed}
.ss.open .ss-btn{border-color:var(--accent)}
.ss-btn.is-invalid{border-color:var(--red)}
.ss-btn.ph{color:var(--muted)}

.ss-txt{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
/* วาดเป็น svg ไม่ใช่ตัวอักษร ▾ เพราะขนาดของตัวอักษรขึ้นกับฟอนต์ที่เครื่องมี
   บางเครื่องจึงได้ลูกศรจิ๋วจนมองไม่เห็น */
.ss-caret{flex:0 0 auto;width:16px;height:16px;color:var(--muted);
          transition:transform .15s ease}
.ss-sm .ss-caret{width:14px;height:14px}
.ss-btn:hover:not(:disabled) .ss-caret{color:var(--text2)}
.ss.open .ss-caret{transform:rotate(180deg);color:var(--accent)}

/* สูงกว่ากล่องซ้อน (z-index 500) เท่ากับที่ DatePicker ใช้ */
.ss-pop{position:fixed;z-index:1200;background:var(--white);
        border:1px solid var(--border);border-radius:12px;
        box-shadow:0 14px 34px rgba(0,0,0,.18);overflow:hidden}
.ss-search{padding:.5rem;border-bottom:1px solid var(--border)}
.ss-search .inp{width:100%}

.ss-list{max-height:240px;overflow-y:auto;padding:.25rem}
.opt-row{display:block;width:100%;text-align:left;border:0;background:none;cursor:pointer;
         padding:.42rem .55rem;border-radius:.4rem;color:var(--text);
         font-family:var(--font);font-size:.87rem;line-height:1.5;
         overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.opt-row.on{background:var(--bg2)}
.opt-row.sel{color:var(--accent);font-weight:600}
.ss-hint{display:inline-block;margin-right:.45rem;font-family:monospace;
         font-size:.82rem;color:var(--muted)}
.opt-row.sel .ss-hint{color:var(--accent)}

.ss-empty{padding:.9rem .6rem;text-align:center;font-size:.85rem;color:var(--muted)}

.ss-foot{display:flex;align-items:center;justify-content:space-between;gap:.5rem;
         padding:.4rem .6rem;border-top:1px solid var(--border);
         font-size:.74rem;color:var(--muted)}
.ss-clear{border:0;background:none;cursor:pointer;font:inherit;font-size:.74rem;color:var(--accent)}
</style>
