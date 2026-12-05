<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { usePermission } from '@/composables/usePermission';
import { useConfirmDialog } from '@/composables/useConfirmDialog';
import { requireFields } from '@/utils/form';

/*
 * ผู้ใช้งาน — เพิ่ม/แก้ไขบัญชีและมอบหมายบทบาท (เลือกได้หลายบทบาท สิทธิ์รวมกัน)
 * สิทธิ์ของแต่ละบทบาทตั้งที่หน้า "บทบาทและสิทธิ์" (Role.vue)
 */
const props = defineProps({
    users:       Array,
    roles:       Array,
    departments: Array,
    filters:     Object,
    adminRole:   String,
});

const { can } = usePermission();
const { confirmDelete } = useConfirmDialog();
const page = usePage();
const me      = computed(() => page.props.auth?.user?.id);
const isAdmin = computed(() => !! page.props.auth?.isAdmin);

// ─── ตัวกรอง ──────────────────────────────────────────────────
const q    = ref(props.filters?.q ?? '');
const role = ref(props.filters?.role || null);
const roleOptions = computed(() => props.roles.map(r => ({ value: r.name, label: r.display_name ?? r.name })));
const deptOptions = computed(() => props.departments.map(d => ({ value: d.id, label: d.name, hint: d.code })));

let timer = null;
watch([q, role], () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('user.index'), { q: q.value, role: role.value }, { preserveState: true, replace: true });
    }, 300);
});

// ─── ฟอร์มเพิ่ม/แก้ไข + บทบาท ─────────────────────────────────
const showForm = ref(false);
const editing  = ref(null);
const form = useForm({
    username: '', name: '', email: '', department_id: null,
    password: '', password_confirmation: '', roles: [],
});

function openCreate() {
    editing.value = null;
    form.clearErrors();
    Object.assign(form, { username: '', name: '', email: '', department_id: null, password: '', password_confirmation: '', roles: [] });
    showForm.value = true;
}

function openEdit(u) {
    editing.value = u;
    form.clearErrors();
    Object.assign(form, {
        username: u.username ?? '', name: u.name, email: u.email ?? '', department_id: u.department_id,
        password: '', password_confirmation: '', roles: u.roles.map(r => r.name),
    });
    showForm.value = true;
}

// บทบาท admin ให้/ถอดได้เฉพาะผู้ดูแลระบบ (เซิร์ฟเวอร์ตรวจซ้ำ)
const roleLocked = (r) => r.name === props.adminRole && ! isAdmin.value;

function closeIfOk() { if (! page.props.flash?.error) showForm.value = false; }

function submit() {
    const required = { username: 'ชื่อผู้ใช้', name: 'ชื่อ-นามสกุล', email: 'อีเมล' };
    if (! editing.value) required.password = 'รหัสผ่าน';
    if (! requireFields(form, required)) return;

    const opts = { preserveScroll: true, onSuccess: closeIfOk };
    editing.value
        ? form.put(route('user.update', editing.value.id), opts)
        : form.post(route('user.store'), opts);
}

async function destroy(u) {
    if (await confirmDelete(`ยืนยันการลบบัญชี ${u.username}?`)) {
        router.delete(route('user.destroy', u.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="ผู้ใช้งาน" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>ผู้ใช้งาน</h2>
                <p>บัญชีผู้ใช้และบทบาท</p>
            </div>
            <div class="hdr-actions">
                <button v-if="can('user','create')" class="btn btn-primary" @click="openCreate">+ เพิ่มผู้ใช้งาน</button>
            </div>
        </div>

        <div class="ctx">
            <div class="ctx-left">
                <span class="ctx-k">ทั้งหมด</span><b>{{ users.length }}</b>
            </div>
            <div class="ctx-right">
                <SearchSelect v-model="role" :options="roleOptions" placeholder="ทุกบทบาท" />
                <input v-model="q" class="inp" placeholder="ค้นหาชื่อ ชื่อผู้ใช้ อีเมล">
            </div>
        </div>

        <div class="card">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>ชื่อ</th>
                        <th>หน่วยงาน</th>
                        <th>บทบาท</th>
                        <th class="tr">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id">
                        <td><div class="name">{{ u.name }}</div><div class="sub mono">{{ u.username }}</div></td>
                        <td>{{ u.department?.name ?? '-' }}</td>
                        <td>
                            <span v-for="r in u.roles" :key="r.id" class="pill info role-pill">{{ r.display_name ?? r.name }}</span>
                            <span v-if="! u.roles.length" class="pill off-pill">ไม่มีบทบาท</span>
                        </td>
                        <td class="tr nowrap">
                            <button v-if="can('user','update')" class="btn btn-ghost btn-sm" @click="openEdit(u)">แก้ไข</button>
                            <button v-if="can('user','delete') && u.id !== me" class="btn btn-ghost btn-sm btn-del" @click="destroy(u)">ลบ</button>
                        </td>
                    </tr>
                    <tr v-if="! users.length"><td colspan="4" class="td-empty">ไม่พบผู้ใช้งาน</td></tr>
                </tbody>
            </table>
        </div>

        <div v-if="showForm" class="modal-bg">
            <div class="modal">
                <div class="modal-hdr">
                    <h3>{{ editing ? 'แก้ไขผู้ใช้งาน' : 'เพิ่มผู้ใช้งาน' }}</h3>
                    <button class="x" @click="showForm = false">✕</button>
                </div>
                <div class="modal-body">
                    <div class="grid2">
                        <div>
                            <label class="lbl req">ชื่อผู้ใช้</label>
                            <input v-model="form.username" class="inp" autocomplete="off" :class="{ 'is-invalid': form.errors.username }">
                            <div v-if="form.errors.username" class="err">{{ form.errors.username }}</div>
                        </div>
                        <div>
                            <label class="lbl req">อีเมล</label>
                            <input v-model="form.email" type="email" class="inp" :class="{ 'is-invalid': form.errors.email }">
                            <div v-if="form.errors.email" class="err">{{ form.errors.email }}</div>
                        </div>
                    </div>
                    <div>
                        <label class="lbl req">ชื่อ-นามสกุล</label>
                        <input v-model="form.name" class="inp" :class="{ 'is-invalid': form.errors.name }">
                        <div v-if="form.errors.name" class="err">{{ form.errors.name }}</div>
                    </div>
                    <div>
                        <label class="lbl">หน่วยงาน</label>
                        <SearchSelect v-model="form.department_id" :options="deptOptions" placeholder="ไม่ระบุ" :invalid="!! form.errors.department_id" />
                        <div v-if="form.errors.department_id" class="err">{{ form.errors.department_id }}</div>
                    </div>
                    <div class="grid2">
                        <div>
                            <label class="lbl" :class="{ req: ! editing }">รหัสผ่าน{{ editing ? ' (เว้นว่างถ้าไม่เปลี่ยน)' : '' }}</label>
                            <input v-model="form.password" type="password" class="inp" autocomplete="new-password" :class="{ 'is-invalid': form.errors.password }">
                            <div v-if="form.errors.password" class="err">{{ form.errors.password }}</div>
                        </div>
                        <div>
                            <label class="lbl">ยืนยันรหัสผ่าน</label>
                            <input v-model="form.password_confirmation" type="password" class="inp" autocomplete="new-password">
                        </div>
                    </div>
                    <div>
                        <label class="lbl">บทบาท</label>
                        <div class="role-list" :class="{ 'is-invalid': form.errors.roles }">
                            <label v-for="r in roles" :key="r.id" class="chk role-chk" :class="{ locked: roleLocked(r) }">
                                <input v-model="form.roles" type="checkbox" :value="r.name" :disabled="roleLocked(r)">
                                <span>
                                    {{ r.display_name ?? r.name }}
                                    <span v-if="r.description" class="sub">{{ r.description }}</span>
                                </span>
                            </label>
                        </div>
                        <div v-if="form.errors.roles" class="err">{{ form.errors.roles }}</div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button class="btn btn-ghost" @click="showForm = false">ยกเลิก</button>
                    <button class="btn btn-primary" :disabled="form.processing" @click="submit">บันทึก</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.role-pill{margin-right:.25rem}
.role-list{display:flex;flex-direction:column;gap:.45rem;border:1px solid var(--border);border-radius:10px;padding:.6rem .75rem}
.role-list.is-invalid{border-color:var(--red)}
.role-chk{align-items:flex-start}
.role-chk input{margin-top:.2rem}
.role-chk .sub{display:block}
.role-chk.locked{opacity:.55}
</style>
