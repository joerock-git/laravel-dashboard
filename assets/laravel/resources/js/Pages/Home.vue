<script setup>
import { Link, usePage, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermission } from '@/composables/usePermission';
import { computed } from 'vue';
import { GROUPS } from '@/brand';

const { can } = usePermission();
const page = usePage();

// การ์ดโมดูลมาจาก ModuleRegistry ฝั่ง backend แล้วกรองด้วยสิทธิ์ (ชั้นที่ 3)
const modules = computed(() => (page.props.auth?.modules ?? []).filter(m => can(m.key, 'view')));

const groups = GROUPS;

function inGroup(g) {
    return modules.value.filter(m => m.group === g);
}
</script>

<template>
    <Head title="หน้าหลัก" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>สวัสดี {{ page.props.auth?.user?.name }}</h2>
                <p>เลือกโมดูลที่ต้องการใช้งาน — แสดงเฉพาะโมดูลที่ท่านมีสิทธิ์</p>
            </div>
        </div>

        <template v-for="g in groups" :key="g.key">
            <template v-if="inGroup(g.key).length">
                <div class="grp-label">{{ g.label }}</div>
                <div class="grid">
                    <Link v-for="m in inGroup(g.key)" :key="m.key" :href="route(m.route)" class="mod-card">
                        <div class="ico" :style="{ background: m.color }">
                            <svg viewBox="0 0 24 24"><path :d="m.icon"/></svg>
                        </div>
                        <div class="txt">
                            <div class="t">{{ m.label }}</div>
                            <div class="d">{{ m.desc }}</div>
                        </div>
                    </Link>
                </div>
            </template>
        </template>

        <div v-if="!modules.length" class="coming-soon">
            <h3>ยังไม่ได้รับสิทธิ์ใช้งานโมดูลใด</h3>
            <p>กรุณาติดต่อผู้ดูแลระบบเพื่อกำหนดบทบาทการใช้งาน</p>
        </div>
    </AppLayout>
</template>

<style scoped>
.grp-label{font-size:.7rem;font-weight:700;color:var(--muted2);text-transform:uppercase;letter-spacing:.08em;margin:1.4rem 0 .7rem}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.9rem}
.mod-card{display:flex;align-items:center;gap:.85rem;padding:1rem;background:var(--white);border:1px solid var(--border);border-radius:var(--r2);box-shadow:var(--sh);transition:.15s}
.mod-card:hover{transform:translateY(-2px);border-color:var(--accent2)}
.ico{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ico svg{width:20px;height:20px;fill:none;stroke:#fff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.txt .t{font-size:.92rem;font-weight:700;color:var(--text)}
.txt .d{font-size:.76rem;color:var(--muted);margin-top:.15rem}
</style>
