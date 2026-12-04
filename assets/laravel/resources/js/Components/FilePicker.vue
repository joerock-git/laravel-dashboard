<script setup>
/**
 * ช่องเลือกไฟล์ของระบบ
 *
 * ช่อง <input type="file"> ของเบราว์เซอร์แสดงปุ่ม "Choose File / No file chosen"
 * เป็นภาษาอังกฤษเสมอ เปลี่ยนข้อความไม่ได้ และหน้าตาไม่เข้ากับช่องกรอกอื่นในระบบ
 *
 * จึงซ่อนช่องจริงไว้แล้ววาดปุ่มกับชื่อไฟล์เอง ช่องจริงยังทำงานตามปกติทุกอย่าง
 * ทั้งการเลือกไฟล์ การกรองชนิดไฟล์ และการล้างค่า
 *
 * รองรับการลากไฟล์มาวางด้วย เพราะงานแนบหลักฐานมักลากมาจากโฟลเดอร์สแกน
 */
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    /** ไฟล์เดียว = File · multiple = Array<File> */
    modelValue: { type: [File, Array, null], default: null },
    /** เลือกได้หลายไฟล์ — modelValue เป็นอาร์เรย์ */
    multiple: { type: Boolean, default: false },
    /** ชนิดไฟล์ที่รับ ส่งต่อให้ช่องจริงตรง ๆ เช่น ".xlsx,.csv" */
    accept: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    /** ข้อความเมื่อยังไม่ได้เลือกไฟล์ */
    placeholder: { type: String, default: 'ยังไม่ได้เลือกไฟล์' },
    /** เพดานขนาดไฟล์เป็นเมกะไบต์ ไม่ส่งมาจะใช้ค่ากลางของระบบ */
    maxMb: { type: Number, default: null },
    /** md = สูง 38px เท่า .inp · sm = สูง 30px เท่า .inp-sm */
    size: { type: String, default: 'md' },
});

const emit = defineEmits(['update:modelValue']);

const page = usePage();

/*
 * เพดานเดียวกับที่เซิร์ฟเวอร์ตรวจ ส่งมาจาก App\Support\FileUpload
 * ตรวจฝั่งนี้ก่อนเพื่อบอกผู้ใช้ทันที ไม่ต้องรออัปโหลดเสร็จแล้วค่อยโดนปฏิเสธ
 * แต่ของจริงยังตรวจซ้ำที่เซิร์ฟเวอร์เสมอ ฝั่งหน้าจอเลี่ยงได้
 */
const limitMb = computed(() => props.maxMb ?? page.props.upload?.maxMb ?? 5);

const input = ref(null);
const dragging = ref(false);
const tooBig = ref(false);

const list = computed(() => Array.isArray(props.modelValue) ? props.modelValue : (props.modelValue ? [props.modelValue] : []));

const name = computed(() => {
    if (! list.value.length) return null;

    return list.value.length === 1 ? list.value[0].name : `${list.value.length} ไฟล์: ` + list.value.map(f => f.name).join(', ');
});

const sizeText = computed(() => {
    const bytes = list.value.reduce((s, f) => s + (f.size ?? 0), 0);
    if (! bytes) return null;

    return bytes < 1024 * 1024
        ? Math.max(1, Math.round(bytes / 1024)) + ' KB'
        : (bytes / 1024 / 1024).toFixed(1) + ' MB';
});

function take(file) {
    tooBig.value = false;

    if (! file) {
        emit('update:modelValue', null);

        return;
    }

    if (limitMb.value && file.size > limitMb.value * 1024 * 1024) {
        tooBig.value = true;
        clear();

        return;
    }

    emit('update:modelValue', file);
}

/** หลายไฟล์ — ไฟล์ใดใหญ่เกินเพดาน ไม่รับทั้งชุด บอกที่ช่องเหมือนไฟล์เดียว */
function takeMany(files) {
    tooBig.value = false;

    if (! files.length) {
        emit('update:modelValue', null);

        return;
    }

    if (limitMb.value && files.some(f => f.size > limitMb.value * 1024 * 1024)) {
        tooBig.value = true;
        clear();

        return;
    }

    emit('update:modelValue', files);
}

function pick(e) {
    props.multiple ? takeMany([...e.target.files]) : take(e.target.files[0] ?? null);
}

function drop(e) {
    dragging.value = false;

    if (props.disabled) return;

    props.multiple ? takeMany([...e.dataTransfer.files]) : take(e.dataTransfer.files[0] ?? null);
}

function clear() {
    // ต้องล้างช่องจริงด้วย ไม่งั้นเลือกไฟล์ชื่อเดิมซ้ำจะไม่เกิด event
    if (input.value) input.value.value = '';

    emit('update:modelValue', null);
}

defineExpose({ clear });
</script>

<template>
    <div class="fp" :class="['fp-' + size, { on: name, drag: dragging, off: disabled }]"
         @dragover.prevent="dragging = ! disabled"
         @dragleave.prevent="dragging = false"
         @drop.prevent="drop">
        <input ref="input" type="file" class="real" :accept="accept" :multiple="multiple" :disabled="disabled" @change="pick">

        <button type="button" class="fp-btn" :disabled="disabled" @click="input.click()">
            <svg viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            เลือกไฟล์
        </button>

        <span v-if="name" class="fp-name" :title="name">
            {{ name }}<span v-if="sizeText" class="fp-size"> · {{ sizeText }}</span>
        </span>
        <span v-else class="fp-empty">{{ placeholder }}</span>

        <button v-if="name && ! disabled" type="button" class="fp-x" title="เอาไฟล์ออก" @click="clear">
            <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>

        <span v-if="tooBig" class="fp-err">{{ multiple ? 'มีไฟล์ใหญ่เกิน' : 'ไฟล์ใหญ่เกิน' }} {{ limitMb }} MB</span>
    </div>
</template>

<style scoped>
/* ความสูงต้องตรงกับ .inp / .inp-sm ที่อยู่ข้างกันในแถวเดียว */
.fp{display:flex;align-items:center;gap:.5rem;width:100%;min-width:0;height:38px;
    padding:0 .35rem;border-radius:8px;border:1px solid var(--border);
    background:var(--field-bg);transition:.15s}
.fp-sm{height:30px;padding:0 .25rem;gap:.4rem}
.fp.on{border-color:var(--accent2)}
.fp.drag{border-color:var(--accent);border-style:dashed;background:var(--al)}
.fp.off{background:var(--bg2);opacity:.7}

/* ช่องจริงยังอยู่และทำงานตามปกติ แค่ไม่แสดงผล */
.real{position:absolute;width:0;height:0;opacity:0;pointer-events:none}

.fp-btn{flex-shrink:0;display:inline-flex;align-items:center;gap:.35rem;height:28px;
        padding:0 .7rem;border-radius:6px;border:1px solid var(--border2);
        background:var(--card);color:var(--text2);font-family:var(--font);
        font-size:.78rem;font-weight:600;cursor:pointer;transition:.15s}
.fp-btn:hover:not(:disabled){border-color:var(--accent);color:var(--accent)}
.fp-btn:disabled{cursor:not-allowed;opacity:.6}
.fp-btn svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2.2;
            stroke-linecap:round;stroke-linejoin:round}
.fp-sm .fp-btn{height:22px;padding:0 .5rem;font-size:.72rem;gap:.25rem}
.fp-sm .fp-btn svg{width:11px;height:11px}
.fp-sm .fp-name,.fp-sm .fp-empty{font-size:.76rem}
.fp-sm .fp-x{width:18px;height:18px}

.fp-name{flex:1;min-width:0;font-size:.8rem;color:var(--text);
         white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fp-size{color:var(--muted);font-weight:500}
.fp-empty{flex:1;min-width:0;font-size:.8rem;color:var(--muted);
          white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

.fp-x{flex-shrink:0;width:22px;height:22px;padding:0;border:0;border-radius:5px;
      background:transparent;color:var(--muted);cursor:pointer;transition:.15s;
      display:flex;align-items:center;justify-content:center}
.fp-x:hover{color:var(--red);background:var(--bg2)}
.fp-x svg{width:12px;height:12px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round}

.fp-err{flex-shrink:0;padding-right:.4rem;font-size:.72rem;font-weight:600;color:var(--red)}
</style>
