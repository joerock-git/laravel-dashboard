import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

createInertiaApp({
    title: (title) => (title ? `${title} - ${import.meta.env.VITE_APP_NAME}` : import.meta.env.VITE_APP_NAME),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#5B5FED',
    },
});

/*
 * การแสดงผลรายคน (หน้าโปรไฟล์) — ขนาดตัวอักษรตั้งที่ราก html ข้อความทุกหน้าเป็น rem จึงขยายตามทั้งหมด · ธีมตั้งที่ body
 * หน้าแรกได้ค่าจาก blade แล้ว ส่วนนี้ทำให้เปลี่ยนตามทันทีหลังบันทึก/เปลี่ยนหน้า ไม่ต้องรีเฟรช
 */
function applyDisplay(page) {
    const d = page?.props?.display;
    if (!d) return;
    if (d.fontSizePx) document.documentElement.style.fontSize = `${d.fontSizePx}px`;
    document.body.classList.toggle('dark', d.theme === 'dark');
}
router.on('navigate', (e) => applyDisplay(e.detail.page));
router.on('success', (e) => applyDisplay(e.detail.page));
