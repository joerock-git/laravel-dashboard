<script setup>
import { ref } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import { requireFields } from '@/utils/form';
import AuthShell from '@/Components/AuthShell.vue';

const props = defineProps({ token: String, email: String });

const show = ref({ password: false, password_confirmation: false });

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit() {
    if (! requireFields(form, { password: 'รหัสผ่านใหม่', password_confirmation: 'ยืนยันรหัสผ่านใหม่' })) return;

    form.post(route('password.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <Head title="ตั้งรหัสผ่านใหม่" />
    <AuthShell>
        <h2>ตั้งรหัสผ่านใหม่</h2>
        <p class="sub">{{ email }}</p>

        <form novalidate @submit.prevent="submit">
            <div v-if="form.errors.email" class="bad">{{ form.errors.email }}</div>

            <template v-for="f in [{ key: 'password', label: 'รหัสผ่านใหม่' }, { key: 'password_confirmation', label: 'ยืนยันรหัสผ่านใหม่' }]" :key="f.key">
                <label class="lbl req" :for="f.key">{{ f.label }}</label>
                <div class="pw">
                    <input :id="f.key" v-model="form[f.key]" :type="show[f.key] ? 'text' : 'password'" class="inp"
                           :class="{ 'is-invalid': form.errors[f.key] }" autocomplete="new-password">
                    <button type="button" class="pw-eye" :aria-label="show[f.key] ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'"
                            :title="show[f.key] ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'" @click="show[f.key] = ! show[f.key]">
                        <svg v-if="! show[f.key]" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg v-else viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><path d="M14.12 14.12a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <div v-if="form.errors[f.key]" class="err">{{ form.errors[f.key] }}</div>
            </template>
            <div class="hint">อย่างน้อย 8 ตัวอักษร</div>

            <button class="submit" :disabled="form.processing">
                {{ form.processing ? 'กำลังบันทึก...' : 'ตั้งรหัสผ่านใหม่' }}
            </button>
        </form>
    </AuthShell>
</template>
