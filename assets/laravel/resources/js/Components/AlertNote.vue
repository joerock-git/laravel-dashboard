<script setup>
/**
 * ป้ายสถานะค้างในหน้า — ต่างจาก flash message โดยตั้งใจ
 *
 * flash (Toast) = สิ่งที่เพิ่งเกิดขึ้น ลอยมุมล่างขวา สีทึบ หายเองใน 4 วินาที
 * ป้ายนี้      = สถานะที่ยังเป็นจริงอยู่ อยู่ในเนื้อหา พื้นจาง มีแถบสีด้านซ้าย
 *               และมีป้ายคำสั้น ๆ บอกชนิดสถานะ ผู้ใช้จึงแยกออกทันทีว่าคนละเรื่องกัน
 *
 * เดิมแต่ละหน้าเขียนแบนเนอร์สีเองแล้วปิดไม่ได้ ข้อความยาว ๆ จึงค้างทับเนื้อหา
 * ปิดแล้วจำเฉพาะครั้งที่เปิดหน้านั้น โหลดใหม่กลับมา เพราะบางอันเป็นเงื่อนไขที่ยังไม่ถูกแก้
 */
import { computed, ref } from 'vue';

const props = defineProps({
    /** warn = ต้องจัดการ · ok = เรียบร้อยแล้ว · danger = ติดปัญหา · info = ข้อมูลประกอบ */
    kind: { type: String, default: 'warn' },
    /** ป้ายคำ ไม่ใส่จะใช้คำมาตรฐานตามชนิด */
    label: { type: String, default: null },
    /** บางอันเป็นเงื่อนไขบังคับ ต้องเห็นตลอด ปิดไม่ได้ */
    closable: { type: Boolean, default: true },
});

const DEFAULT_LABEL = {
    warn:   'ต้องจัดการ',
    ok:     'เรียบร้อย',
    danger: 'ติดปัญหา',
    info:   'ข้อมูลประกอบ',
};

const tag = computed(() => props.label ?? DEFAULT_LABEL[props.kind] ?? 'สถานะ');

const shown = ref(true);
</script>

<template>
    <div v-if="shown" class="note" :class="'note-' + kind">
        <span class="note-tag">{{ tag }}</span>
        <div class="note-body"><slot /></div>
        <button v-if="closable" class="note-x" title="ปิดข้อความนี้" @click="shown = false">
            <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>
</template>

<style scoped>
/* พื้นจาง แถบสีด้านซ้าย มุมเหลี่ยมกว่า toast — อ่านเป็นสถานะไม่ใช่ข้อความที่เพิ่งเกิด */
.note{display:flex;align-items:flex-start;gap:.65rem;margin-bottom:1rem;
      padding:.65rem .85rem;border-radius:8px;font-size:.85rem;line-height:1.7;
      background:var(--card);border:1px solid var(--border);border-left-width:3px;
      color:var(--text2)}

.note-tag{flex-shrink:0;margin-top:.12rem;padding:.08rem .5rem;border-radius:5px;
          font-size:.68rem;font-weight:700;letter-spacing:.01em;white-space:nowrap}

.note-body{flex:1;min-width:0}
.note-body :deep(b){color:var(--text)}

.note-warn{border-left-color:var(--amber)}
.note-warn .note-tag{background:rgba(214,158,46,.16);color:#8a5b00}

.note-ok{border-left-color:var(--green)}
.note-ok .note-tag{background:rgba(56,161,105,.14);color:#1b7a52}

.note-danger{border-left-color:var(--red)}
.note-danger .note-tag{background:rgba(197,48,48,.12);color:#9b2c2c}

.note-info{border-left-color:var(--accent)}
.note-info .note-tag{background:var(--al);color:var(--accent)}

.note-x{flex-shrink:0;width:22px;height:22px;margin-top:-.02rem;padding:0;border:0;
        border-radius:6px;background:transparent;color:var(--muted);cursor:pointer;
        display:flex;align-items:center;justify-content:center;transition:.15s}
.note-x:hover{color:var(--text);background:var(--bg2)}
.note-x svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round}
</style>
