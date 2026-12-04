<script setup>
/**
 * กรอบตารางเลื่อนแนวนอน + ลูกศรที่หัวตาราง — ใช้แทนแถบเลื่อนด้านล่าง (ตารางสูง ต้องเลื่อนลงไปหาแถบเลื่อน)
 * อยู่ซ้ายสุดเห็นลูกศรขวา · ขวาสุดเห็นลูกศรซ้าย · อยู่กลางเห็นทั้งสอง · กดแล้วไปสุดอีกฝั่ง
 * ตารางไม่ล้นกรอบ = ไม่แสดงลูกศร · แถบเลื่อนเดิมยังใช้ได้
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';

const wrap     = ref(null);
const canLeft  = ref(false);
const canRight = ref(false);
let observer   = null;

function update() {
    const el = wrap.value;
    if (! el) return;
    canLeft.value  = el.scrollLeft > 2;
    canRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 2;
}

function jump(dir) {
    const el = wrap.value;
    if (el) el.scrollTo({ left: dir < 0 ? 0 : el.scrollWidth, behavior: 'smooth' });
}

onMounted(() => {
    update();
    // ขนาดเปลี่ยนได้ทั้งจากหน้าต่างและจากเนื้อหา (ตัวกรอง/แถวที่ซ่อน) — ดูทั้งกรอบและตาราง
    observer = new ResizeObserver(update);
    observer.observe(wrap.value);
    if (wrap.value.firstElementChild) observer.observe(wrap.value.firstElementChild);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div class="hscroll">
        <button v-if="canLeft" type="button" class="harrow l" aria-label="เลื่อนไปซ้ายสุด" @click="jump(-1)">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <button v-if="canRight" type="button" class="harrow r" aria-label="เลื่อนไปขวาสุด" @click="jump(1)">
            <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
        <div ref="wrap" class="tblwrap" @scroll="update"><slot /></div>
    </div>
</template>

<style scoped>
.hscroll{position:relative}
.tblwrap{overflow-x:auto}
.harrow{position:absolute;top:.45rem;z-index:3;width:34px;height:34px;border-radius:50%;cursor:pointer;
        display:grid;place-items:center;border:1px solid var(--border);background:var(--white);color:var(--accent);
        box-shadow:0 4px 12px rgba(15,21,35,.14)}
.harrow:hover{background:var(--al)}
.harrow.l{left:.45rem}
.harrow.r{right:.45rem}
.harrow svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}
</style>
