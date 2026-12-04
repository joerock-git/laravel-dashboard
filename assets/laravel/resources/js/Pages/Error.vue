<script setup>
/**
 * หน้าแจ้งข้อผิดพลาดของระบบ (403 · 404 · 419 · 500 · 503)
 *
 * แทนหน้าขาวของ Laravel — อยู่ใน layout เดียวกับแอป บอกเป็นภาษาไทยว่าเกิดอะไร
 * และให้ทางไปต่อ ไม่ redirect เองเงียบ ๆ เพราะผู้ใช้ต้องรู้ว่าหน้าที่กดหายไปแล้ว
 * ไม่ได้ล็อกอิน (เช่น /achievement-entry ที่ปิดแล้ว) → AuthShell แบบหน้าลืมรหัสผ่าน ไม่มีเมนูของแอป
 */
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AuthShell from '@/Components/AuthShell.vue';

const props = defineProps({
    status: Number,
    path:   { type: String, default: '' },
    loggedIn: { type: Boolean, default: false },
});

const TEXT = {
    403: {
        title: 'ไม่มีสิทธิ์เข้าหน้านี้',
        body:  'บัญชีของท่านไม่ได้รับสิทธิ์ใช้งานส่วนนี้ ถ้าคิดว่าควรเข้าได้ ให้ติดต่อผู้ดูแลระบบเพื่อตรวจสอบบทบาท',
    },
    404: {
        title: 'ไม่พบหน้านี้',
        body:  '',
    },
    419: {
        title: 'หน้านี้หมดอายุ',
        body:  'เปิดหน้าทิ้งไว้นานจนเซสชันหมดอายุ ให้รีเฟรชหน้าแล้วลองใหม่ ถ้ายังไม่ได้ให้ล็อกอินอีกครั้ง',
    },
    500: {
        title: 'ระบบขัดข้อง',
        body:  'เกิดข้อผิดพลาดภายในระบบ ทีมงานได้รับแจ้งแล้ว ลองใหม่อีกครั้งภายหลัง หรือแจ้งผู้ดูแลพร้อมบอกว่าทำอะไรอยู่ก่อนเกิดปัญหา',
    },
    503: {
        title: 'ระบบปิดปรับปรุงชั่วคราว',
        body:  'กำลังปรับปรุงระบบ กรุณากลับมาใหม่ในอีกสักครู่',
    },
};

const loggedIn = computed(() => props.loggedIn || !! usePage().props.auth?.user);

const text = computed(() => TEXT[props.status] ?? { title: 'เกิดข้อผิดพลาด', body: 'ไม่สามารถแสดงหน้านี้ได้' });

/*
 * ปุ่มที่สองเดาจาก URL ที่ผู้ใช้อยู่ — อยู่ในระบบประเมินก็พาไปหน้ารายการของส่วนนั้น
 * ไม่ใช่เดาชื่อ route จากตัวเลข id ที่หายไปแล้ว
 */
// เพิ่มรายการตาม module ของระบบ: { prefix: '/kpi', label: 'ไปหน้าตัวชี้วัด', href: '/kpi' }
// รายการที่ prefix ยาวกว่าต้องอยู่ก่อน
const SECTIONS = [];

const section = computed(() => SECTIONS.find(s => props.path.startsWith(s.prefix)) ?? null);
</script>

<template>
    <Head :title="text.title" />

    <!-- ไม่ได้ล็อกอิน: โครงเดียวกับหน้าลืมรหัสผ่าน (แผงสีซ้าย · ลิงก์กลับหน้าเข้าสู่ระบบอยู่ใน AuthShell แล้ว) -->
    <AuthShell v-if="! loggedIn">
        <div class="gcode">{{ status }}</div>
        <h2>{{ text.title }}</h2>
        <p v-if="text.body" class="sub">{{ text.body }}</p>
        <button v-if="status === 419" class="submit" @click="location.reload()">รีเฟรชหน้า</button>
    </AuthShell>

    <AppLayout v-else>
        <div class="errbox">
            <div class="code">{{ status }}</div>
            <h2>{{ text.title }}</h2>
            <p v-if="text.body">{{ text.body }}</p>
            <p v-if="path && status !== 404" class="path">{{ path }}</p>
            <div class="acts">
                <a class="btn btn-primary" href="/home">กลับหน้าแรก</a>
                <a v-if="section && status !== 403" class="btn btn-ghost" :href="section.href">{{ section.label }}</a>
                <button v-if="status === 419" class="btn btn-ghost" @click="location.reload()">รีเฟรชหน้า</button>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.gcode{font-size:3rem;font-weight:800;color:#1C0A66;opacity:.25;line-height:1;margin-bottom:.6rem}
.errbox{background:var(--white);border:1px solid var(--border);border-radius:var(--r2);
    box-shadow:var(--sh);padding:3.5rem 1.5rem;text-align:center;max-width:640px;margin:2rem auto}
.code{font-size:2.6rem;font-weight:800;color:var(--muted);opacity:.4;line-height:1}
.errbox h2{margin:.6rem 0 .5rem;font-size:1.2rem;color:var(--text)}
.errbox p{margin:0 auto;max-width:520px;font-size:.9rem;line-height:1.7;color:var(--text2)}
.path{margin-top:.6rem !important;font-family:monospace;font-size:.78rem;color:var(--muted);word-break:break-all}
.acts{display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;margin-top:1.4rem}
</style>
