<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ roles: Array });
</script>

<template>
    <Head title="บทบาทและสิทธิ์" />
    <AppLayout>
        <div class="page-hdr"><div><h2>บทบาทและสิทธิ์</h2></div></div>
        <div class="card">
            <table class="tbl">
                <thead><tr><th>บทบาท</th><th>สิทธิ์</th></tr></thead>
                <tbody>
                    <tr v-for="r in roles" :key="r.id">
                        <td><div class="name">{{ r.display_name ?? r.name }}</div><div class="sub">{{ r.description }}</div></td>
                        <td><span v-for="p in r.permissions" :key="p.id" class="tag mono" style="margin:0 .25rem .25rem 0">{{ p.name }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
