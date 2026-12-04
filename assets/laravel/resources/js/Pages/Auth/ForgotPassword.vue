<script setup>
import { computed } from 'vue';
import { useForm, Head, usePage } from '@inertiajs/vue3';
import { requireFields } from '@/utils/form';
import AuthShell from '@/Components/AuthShell.vue';

defineProps({ status: String });

const page = usePage();
const error = computed(() => page.props.flash?.error);

const form = useForm({ email: '' });

function submit() {
    if (! requireFields(form, { email: 'อีเมล' })) return;

    form.post(route('password.email'), { preserveScroll: true });
}
</script>

<template>
    <Head title="ลืมรหัสผ่าน" />
    <AuthShell>
        <h2>ลืมรหัสผ่าน</h2>
        <p class="sub">กรอกอีเมลของบัญชี ระบบจะส่งลิงก์ตั้งรหัสผ่านใหม่ไปให้</p>

        <div v-if="status" class="ok">{{ status }}</div>
        <div v-if="error" class="bad">{{ error }}</div>

        <form novalidate @submit.prevent="submit">
            <label class="lbl req" for="email">อีเมล</label>
            <input id="email" v-model="form.email" type="email" class="inp" :class="{ 'is-invalid': form.errors.email }"
                   autofocus autocomplete="email">
            <div v-if="form.errors.email" class="err">{{ form.errors.email }}</div>

            <button class="submit" :disabled="form.processing">
                {{ form.processing ? 'กำลังส่ง...' : 'ส่งลิงก์ตั้งรหัสผ่านใหม่' }}
            </button>
        </form>
    </AuthShell>
</template>
