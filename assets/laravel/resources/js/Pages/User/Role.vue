<script setup>
/**
 * บทบาทและสิทธิ์ — หัวใจของ RBAC
 * ตารางสิทธิ์ = module (ModuleRegistry) × action 6 ตัว · ติ๊กแล้วบันทึกเป็นสิทธิ์ "<module>.<action>" ของบทบาท
 * ปุ่ม/ช่องแก้ไขผูกกับ can('user', ...) ตัวเดียวกับ middleware ของ route user.role.*
 */
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import HScrollTable from '@/Components/HScrollTable.vue';
import { usePermission } from '@/composables/usePermission';
import { useConfirmDialog } from '@/composables/useConfirmDialog';
import { requireFields } from '@/utils/form';
import { GROUPS } from '@/brand';

const props = defineProps({
    roles:     Array,
    modules:   Array,
    actions:   Array,
    adminRole: String,
});

const { can } = usePermission();
const { confirmDelete } = useConfirmDialog();

const ACTION_LABEL = { view: 'ดู', create: 'เพิ่ม', update: 'แก้ไข', delete: 'ลบ', approve: 'อนุมัติ', export: 'ส่งออก' };

// mode = 'edit' (บทบาทที่เลือก) | 'create' (บทบาทใหม่)
const mode = ref('edit');
const fromQuery = Number(new URLSearchParams(window.location.search).get('role'));
const selectedId = ref(props.roles.find(r => r.id === fromQuery)?.id ?? props.roles[0]?.id ?? null);
const selected = computed(() => props.roles.find(r => r.id === selectedId.value) ?? null);

const form = useForm({ name: '', display_name: '', description: '', permissions: [] });

function loadRole(role) {
    if (! role) return;
    mode.value = 'edit';
    selectedId.value = role.id;
    form.clearErrors();
    form.name         = role.name;
    form.display_name = role.display_name ?? role.name;
    form.description  = role.description ?? '';
    form.permissions  = role.permissions.map(p => p.name);
}

function startCreate() {
    mode.value = 'create';
    form.clearErrors();
    form.name = '';
    form.display_name = '';
    form.description = '';
    form.permissions = [];
}

loadRole(selected.value);

// admin ผ่านทุกสิทธิ์อยู่แล้ว — แสดงอย่างเดียว
const isAdminRole = computed(() => mode.value === 'edit' && selected.value?.name === props.adminRole);
const editable = computed(() => {
    if (isAdminRole.value) return false;
    return mode.value === 'create' ? can('user', 'create') : can('user', 'update');
});

// ─── ตารางสิทธิ์ ────────────────────────────────────────────────
function has(key, action) {
    return isAdminRole.value || form.permissions.includes(`${key}.${action}`);
}

function toggle(key, action) {
    if (! editable.value) return;
    const name = `${key}.${action}`;
    const i = form.permissions.indexOf(name);
    i === -1 ? form.permissions.push(name) : form.permissions.splice(i, 1);
}

function setMany(names) {
    if (! editable.value) return;
    const on = names.every(n => form.permissions.includes(n));
    form.permissions = on
        ? form.permissions.filter(n => ! names.includes(n))
        : [...new Set([...form.permissions, ...names])];
}

const toggleRow = (key) => setMany(props.actions.map(a => `${key}.${a}`));
const toggleCol = (action) => setMany(props.modules.map(m => `${m.key}.${action}`));
const rowChecked = (key) => props.actions.every(a => has(key, a));

const grouped = computed(() => {
    const known = GROUPS.map(g => g.key);
    const out = GROUPS
        .map(g => ({ ...g, items: props.modules.filter(m => m.group === g.key) }))
        .filter(g => g.items.length);
    const rest = props.modules.filter(m => ! known.includes(m.group));
    if (rest.length) out.push({ key: '_other', label: 'อื่น ๆ', items: rest });
    return out;
});

const selectedCount = computed(() => isAdminRole.value ? props.modules.length * props.actions.length : form.permissions.length);

// ─── บันทึก / ลบ ────────────────────────────────────────────────
function save() {
    const required = { display_name: 'ชื่อบทบาท' };
    if (mode.value === 'create') required.name = 'รหัสบทบาท';
    if (! requireFields(form, required)) return;

    mode.value === 'create'
        ? form.post(route('user.role.store'), {
            preserveScroll: true,
            // controller redirect มาที่ ?role=<id ใหม่> — เลือกบทบาทนั้นต่อ
            onSuccess: () => {
                const id = Number(new URLSearchParams(window.location.search).get('role'));
                loadRole(props.roles.find(r => r.id === id) ?? props.roles[0]);
            },
        })
        : form.put(route('user.role.update', selectedId.value), {
            preserveScroll: true,
            onSuccess: () => loadRole(selected.value),
        });
}

async function destroy(role) {
    if (await confirmDelete(`ยืนยันการลบบทบาท ${role.display_name ?? role.name}?`)) {
        router.delete(route('user.role.destroy', role.id), {
            preserveScroll: true,
            onSuccess: () => loadRole(props.roles.find(r => r.id === selectedId.value) ?? props.roles[0]),
        });
    }
}
</script>

<template>
    <Head title="บทบาทและสิทธิ์" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>บทบาทและสิทธิ์</h2>
                <p>กำหนดสิทธิ์ของแต่ละบทบาท</p>
            </div>
            <div class="hdr-actions">
                <button v-if="can('user','create')" class="btn btn-primary" @click="startCreate">+ เพิ่มบทบาท</button>
            </div>
        </div>

        <div class="role-layout">
            <!-- รายชื่อบทบาท -->
            <div class="card">
                <div class="card-hdr"><div class="card-hdr-title">บทบาท</div></div>
                <div class="rlist">
                    <button v-for="r in roles" :key="r.id" class="ritem"
                            :class="{ act: mode === 'edit' && r.id === selectedId }" @click="loadRole(r)">
                        <div class="rn">
                            {{ r.display_name ?? r.name }}
                            <span v-if="r.is_system" class="tag">ระบบ</span>
                        </div>
                        <div class="sub">{{ r.name }} · {{ r.permissions.length }} สิทธิ์ · {{ r.users_count }} คน</div>
                    </button>
                    <div v-if="mode === 'create'" class="ritem act">
                        <div class="rn">บทบาทใหม่</div>
                    </div>
                </div>
            </div>

            <!-- ข้อมูลบทบาท + ตารางสิทธิ์ -->
            <div v-if="selected || mode === 'create'" class="card">
                <div class="card-hdr">
                    <div class="card-hdr-title">
                        {{ mode === 'create' ? 'เพิ่มบทบาท' : (selected.display_name ?? selected.name) }}
                    </div>
                    <div class="hdr-actions">
                        <button v-if="mode === 'edit' && can('user','delete') && ! selected.is_system"
                                class="btn btn-ghost btn-sm btn-del" @click="destroy(selected)">ลบบทบาท</button>
                        <button v-if="mode === 'create'" class="btn btn-ghost btn-sm" @click="loadRole(roles[0])">ยกเลิก</button>
                        <button v-if="editable" class="btn btn-primary btn-sm" :disabled="form.processing" @click="save">
                            {{ mode === 'create' ? 'สร้างบทบาท' : 'บันทึกสิทธิ์' }}
                        </button>
                    </div>
                </div>

                <div class="card-body meta">
                    <div>
                        <label class="lbl req">รหัสบทบาท</label>
                        <input v-model="form.name" class="inp mono" :class="{ 'is-invalid': form.errors.name }"
                               :disabled="mode === 'edit'" placeholder="เช่น auditor">
                        <div v-if="form.errors.name" class="err">{{ form.errors.name }}</div>
                    </div>
                    <div>
                        <label class="lbl req">ชื่อบทบาท</label>
                        <input v-model="form.display_name" class="inp" :class="{ 'is-invalid': form.errors.display_name }"
                               :disabled="! editable" placeholder="เช่น ผู้ตรวจสอบ">
                        <div v-if="form.errors.display_name" class="err">{{ form.errors.display_name }}</div>
                    </div>
                    <div class="span2">
                        <label class="lbl">คำอธิบาย</label>
                        <input v-model="form.description" class="inp" :disabled="! editable">
                    </div>
                </div>

                <div v-if="isAdminRole" class="card-body">
                    <div class="alert-ok">ผู้ดูแลระบบได้ทุกสิทธิ์</div>
                </div>

                <HScrollTable class="matrix">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>โมดูล</th>
                                <th v-for="a in actions" :key="a" class="tc">
                                    <button class="col-btn" :disabled="! editable" @click="toggleCol(a)">{{ ACTION_LABEL[a] ?? a }}</button>
                                </th>
                                <th class="tc">ทั้งแถว</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="g in grouped" :key="g.key">
                                <tr class="grp"><td :colspan="actions.length + 2">{{ g.label }}</td></tr>
                                <tr v-for="m in g.items" :key="m.key">
                                    <td><div class="name">{{ m.label }}</div><div class="sub mono">{{ m.key }}</div></td>
                                    <td v-for="a in actions" :key="a" class="tc">
                                        <input type="checkbox" :checked="has(m.key, a)" :disabled="! editable" @change="toggle(m.key, a)">
                                    </td>
                                    <td class="tc">
                                        <input type="checkbox" :checked="rowChecked(m.key)" :disabled="! editable" @change="toggleRow(m.key)">
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </HScrollTable>

                <div class="card-body foot">
                    เลือก {{ selectedCount }} จาก {{ modules.length * actions.length }} สิทธิ์
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* minmax(0,1fr) — ไม่ให้ตารางสิทธิ์ดันคอลัมน์จนทั้งหน้าเลื่อนแนวนอน (ตารางเลื่อนเองใน HScrollTable) */
.role-layout{display:grid;grid-template-columns:260px minmax(0,1fr);gap:1rem;align-items:start}
.role-layout > .card + .card{margin-top:0}
.rlist{display:flex;flex-direction:column}
.ritem{text-align:left;padding:.7rem 1rem;background:none;border:none;border-bottom:1px solid var(--border);cursor:pointer;font-family:var(--font);width:100%;color:var(--text)}
.ritem:hover{background:var(--field-bg)}
.ritem.act{background:var(--al)}
.rn{font-size:.88rem;font-weight:700;display:flex;align-items:center;gap:.35rem}
.meta{display:grid;grid-template-columns:1fr 1fr;gap:.9rem;border-bottom:1px solid var(--border)}
.span2{grid-column:1 / -1}
.matrix input[type=checkbox]{width:16px;height:16px;accent-color:var(--accent);cursor:pointer}
.matrix input[type=checkbox]:disabled{cursor:not-allowed}
.col-btn{border:none;background:transparent;color:inherit;font:inherit;cursor:pointer;padding:0}
.col-btn:hover:not(:disabled){color:var(--accent);text-decoration:underline}
.col-btn:disabled{cursor:default}
.grp td{background:var(--bg);font-size:.72rem;font-weight:700;color:var(--muted2);letter-spacing:.05em}
.foot{font-size:.78rem;color:var(--muted);border-top:1px solid var(--border)}
@media(max-width:900px){.role-layout{grid-template-columns:minmax(0,1fr)}.meta{grid-template-columns:1fr}}
</style>
