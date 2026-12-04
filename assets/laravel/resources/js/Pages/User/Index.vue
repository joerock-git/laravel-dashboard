<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ users: Array });
</script>

<template>
    <Head title="ผู้ใช้งาน" />
    <AppLayout>
        <div class="page-hdr"><div><h2>ผู้ใช้งาน</h2><p>บัญชีผู้ใช้และบทบาท</p></div></div>
        <div class="card">
            <table class="tbl">
                <thead><tr><th>ชื่อ</th><th>หน่วยงาน</th><th>บทบาท</th></tr></thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id">
                        <td><div class="name">{{ u.name }}</div><div class="sub mono">{{ u.username }}</div></td>
                        <td>{{ u.department?.name ?? '-' }}</td>
                        <td>
                            <span v-for="r in u.roles" :key="r.id" class="pill info">{{ r.display_name ?? r.name }}</span>
                            <span v-if="! u.roles.length" class="pill off-pill">ไม่มีบทบาท</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
