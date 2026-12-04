<script setup>
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { fmtDateTime } from '@/utils/date';

defineProps({ items: Array });
</script>

<template>
    <Head title="กล่องข้อความ" />
    <AppLayout>
        <div class="page-hdr">
            <div><h2>กล่องข้อความ</h2></div>
            <div class="hdr-actions">
                <button class="btn btn-ghost" @click="router.post(route('notification.read-all'), {}, { preserveScroll: true })">อ่านทั้งหมด</button>
            </div>
        </div>
        <div class="card">
            <table class="tbl">
                <thead><tr><th>ข้อความ</th><th>จาก</th><th class="tr">เวลา</th></tr></thead>
                <tbody>
                    <tr v-for="n in items" :key="n.id" class="clickable" :class="{ off: n.read_at }"
                        @click="router.post(route('notification.read', n.id))">
                        <td><div class="name">{{ n.title }}</div><div class="sub">{{ n.body }}</div></td>
                        <td>{{ n.actor?.name ?? '-' }}</td>
                        <td class="tr nowrap">{{ fmtDateTime(n.created_at) }}</td>
                    </tr>
                    <tr v-if="! items.length"><td colspan="3" class="td-empty">ไม่มีข้อความ</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
