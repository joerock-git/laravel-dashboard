<script setup>
/**
 * ปุ่มลอยเลื่อนขึ้นบนสุด — หน้าแบบฟอร์มยาว (ชุดผลงาน · แบบข้อตกลง) ปุ่มส่งต่อ/ยืนยัน/ส่งกลับอยู่หัวหน้า
 * ขึ้นเมื่อเลื่อนลงเกินประมาณ 1 หน้าจอ · หน้าเลื่อนในกล่อง .main ของเลย์เอาต์ ไม่ใช่ window
 */
import { onBeforeUnmount, onMounted, ref } from 'vue';

const el   = ref(null);
const show = ref(false);
let box    = null;

const scroller = () => box ?? window;
const top      = () => (box ? box.scrollTop : window.scrollY);
const height   = () => (box ? box.clientHeight : window.innerHeight);

function onScroll() {
    show.value = top() > height() * 0.8;
}

function toTop() {
    scroller().scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => {
    box = el.value?.closest('.main') ?? document.querySelector('main.main');
    scroller().addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});

onBeforeUnmount(() => scroller().removeEventListener('scroll', onScroll));
</script>

<template>
    <span ref="el" class="stt-anchor">
        <button v-show="show" type="button" class="stt" title="เลื่อนขึ้นบนสุด" aria-label="เลื่อนขึ้นบนสุด" @click="toTop">
            <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round"><path d="M8 13V3M3.5 7.5 8 3l4.5 4.5"/></svg>
        </button>
    </span>
</template>

<style scoped>
/* ที่ว่างท้ายหน้า — เลื่อนถึงล่างสุดแล้วปุ่มลอยไม่ทับปุ่มสุดท้ายของหน้า (เช่น เพิ่มเอกสาร) */
.stt-anchor{display:block;height:3.5rem}
.stt{position:fixed;right:1.5rem;bottom:1.5rem;z-index:40;width:44px;height:44px;border-radius:50%;border:none;
     display:flex;align-items:center;justify-content:center;cursor:pointer;color:#fff;
     background:var(--accent);box-shadow:0 6px 18px rgba(0,0,0,.22);transition:transform .15s,opacity .15s}
.stt:hover{transform:translateY(-2px)}
</style>
