import { ref } from 'vue';

// shared store (module-level) — ใช้ร่วมทั้ง flash จาก server + programmatic
const toasts = ref([]);

// เก็บตัวจับเวลาไว้ด้วย ปิดเองก่อนหมดเวลาต้องยกเลิกตัวจับเวลาทิ้ง
const timers = new Map();

function dismiss(id) {
    toasts.value = toasts.value.filter(t => t.id !== id);

    if (timers.has(id)) {
        clearTimeout(timers.get(id));
        timers.delete(id);
    }
}

function push(type, message, duration = 4000) {
    if (!message) return;
    const id = Date.now() + Math.random();
    toasts.value.push({ id, type, message });
    timers.set(id, setTimeout(() => dismiss(id), duration));
}

export function useToast() {
    // signature เข้ากันได้กับของคลินิก: toast('success'|'error'|'info', msg, duration?)
    function toast(type, msg, duration = 4000) {
        push(type, msg, duration);
    }
    return { toasts, toast, push, dismiss };
}
