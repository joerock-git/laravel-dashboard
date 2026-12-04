<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const page = usePage();
</script>

<template>
    <Head title="โปรไฟล์ของฉัน" />
    <AppLayout>
        <div class="page-hdr"><div><h2>โปรไฟล์ของฉัน</h2></div></div>
        <div class="card card-body">
            <div class="lbl">ชื่อ</div><p>{{ page.props.auth.user?.name }}</p>
            <div class="lbl" style="margin-top:.8rem">อีเมล</div><p>{{ page.props.auth.user?.email }}</p>
            <div class="lbl" style="margin-top:.8rem">หน่วยงาน</div><p>{{ page.props.auth.department?.name ?? '-' }}</p>
        </div>
    </AppLayout>
</template>
