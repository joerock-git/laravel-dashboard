<script setup>
/**
 * flash message — สิ่งที่เพิ่งเกิดขึ้นจากการกระทำล่าสุด
 *
 * ต่างจาก AlertNote ที่เป็นสถานะค้างในหน้า อันนี้ลอยมุมล่างขวา สีทึบ
 * และหายเองใน 4 วินาที ปิดเองก่อนได้ถ้าบังเนื้อหา
 */
import { usePage } from '@inertiajs/vue3';
import { nextTick, watch } from 'vue';
import { useToast } from '@/composables/useToast';

const page = usePage();
const { toasts, push, dismiss } = useToast();

// แสดง flash message จาก server (success / error / info)
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        push('success', flash.success);
        push('error', flash.error);
        push('info', flash.info);
    },
    { deep: true, immediate: true }
);

/*
 * ตาข่ายกัน "กดแล้วเงียบ": เซิร์ฟเวอร์ปฏิเสธ (422) แต่ไม่มีช่องไหนบนจอแสดง error นั้นเลย
 * (เช่น ช่องที่ระบบเติมให้เองแล้วหาย หรือฟอร์มลืมผูก is-invalid) → ถือว่าการกระทำไม่สำเร็จ แจ้งเป็น toast
 * ถ้ามีช่องแสดงอยู่แล้ว (มี .is-invalid / .err บนจอ) ไม่แจ้งซ้ำ — validation แสดงที่ช่องตามกติกา
 */
watch(
    () => page.props.errors,
    async (errors) => {
        const list = Object.values(errors ?? {}).flat().filter(Boolean);
        if (!list.length) return;
        await nextTick();
        // บางหน้าใส่ error ลงช่องใน onError ซึ่งมาหลัง props เปลี่ยน — รอให้วาดเสร็จก่อนค่อยตัดสินว่าไม่มีช่องแสดง
        await new Promise(r => setTimeout(r, 50));
        const shown = document.querySelector('.is-invalid, .dp-err, .err:not(:empty)');
        if (!shown) push('error', 'บันทึกไม่สำเร็จ — ' + list[0] + (list.length > 1 ? ` (และอีก ${list.length - 1} รายการ)` : ''), 6000);
    },
    { deep: true }
);
</script>

<template>
    <div class="toast-wrap">
        <div v-for="t in toasts" :key="t.id" class="toast" :class="`toast-${t.type}`">
            <span class="toast-msg">{{ t.message }}</span>
            <button class="toast-x" title="ปิด" @click="dismiss(t.id)">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    </div>
</template>

<style scoped>
.toast-wrap{position:fixed;bottom:1.5rem;right:1.5rem;display:flex;flex-direction:column;gap:.6rem;z-index:9999}
.toast{display:flex;align-items:flex-start;gap:.7rem;max-width:min(420px,calc(100vw - 3rem));
       padding:.85rem 1rem .85rem 1.2rem;border-radius:12px;font-size:.88rem;font-weight:600;
       color:#fff;box-shadow:0 8px 28px rgba(0,0,0,.18);animation:toast-in .25s ease}
.toast-msg{flex:1;min-width:0;line-height:1.6}
.toast-x{flex-shrink:0;width:20px;height:20px;margin-top:.05rem;padding:0;border:0;border-radius:5px;
         background:transparent;color:#fff;opacity:.75;cursor:pointer;transition:.15s;
         display:flex;align-items:center;justify-content:center}
.toast-x:hover{opacity:1;background:rgba(255,255,255,.2)}
.toast-x svg{width:12px;height:12px;fill:none;stroke:currentColor;stroke-width:2.6;stroke-linecap:round}
.toast-success{background:#0BA360}
.toast-error{background:#DC2626}
.toast-info{background:#5B5FED}
@keyframes toast-in{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
</style>
