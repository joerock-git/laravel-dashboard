<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { fmtNum } from '@/utils/number';

defineProps({ stats: Object });
</script>

<template>
    <Head title="แดชบอร์ด" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>แดชบอร์ด</h2>
                <p>ภาพรวมใบสั่งซื้อในหน่วยงานที่ดูแล</p>
            </div>
        </div>
        <div class="kpis">
            <div class="card card-body"><div class="k">ใบสั่งซื้อทั้งหมด</div><div class="v">{{ stats.orders }}</div></div>
            <div class="card card-body"><div class="k">อนุมัติแล้ว</div><div class="v">{{ stats.approved }}</div></div>
            <div class="card card-body"><div class="k">มูลค่ารวม (บาท)</div><div class="v mono">{{ fmtNum(stats.amount) }}</div></div>
        </div>
    </AppLayout>
</template>

<style scoped>
.kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.9rem}
.kpis .card + .card{margin-top:0}
.k{font-size:.78rem;color:var(--muted)}
.v{font-size:1.6rem;font-weight:700;color:var(--text);margin-top:.2rem}
</style>
