<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { usePermission } from '@/composables/usePermission';
import { useConfirmDialog } from '@/composables/useConfirmDialog';
import { requireFields } from '@/utils/form';
import { fmtNum } from '@/utils/number';

const props = defineProps({
    orders:  Array,
    filters: Object,
    summary: Object,
});

const { can } = usePermission();
const { confirmDelete, confirmWarning } = useConfirmDialog();

// ─── ตัวกรอง ──────────────────────────────────────────────────
const q      = ref(props.filters?.q ?? '');
const status = ref(props.filters?.status || null);
const STATUS_OPTIONS = [
    { value: 'draft',    label: 'รออนุมัติ' },
    { value: 'approved', label: 'อนุมัติแล้ว' },
];

let timer = null;
watch([q, status], () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('purchase_order.index'), { q: q.value, status: status.value },
            { preserveState: true, replace: true });
    }, 300);
});

// ─── ฟอร์มเพิ่ม/แก้ไข ─────────────────────────────────────────
const showForm = ref(false);
const editing  = ref(null);
const form = useForm({ title: '', amount: '' });

function openCreate() {
    editing.value = null;
    form.clearErrors();
    form.title = '';
    form.amount = '';
    showForm.value = true;
}

function openEdit(o) {
    editing.value = o;
    form.clearErrors();
    form.title = o.title;
    form.amount = o.amount;
    showForm.value = true;
}

// ไม่สำเร็จ (flash error) → modal เปิดค้างให้แก้ต่อ
const page = usePage();
function closeIfOk() { if (! page.props.flash?.error) showForm.value = false; }

function submit() {
    if (! requireFields(form, { title: 'ชื่อรายการ', amount: 'จำนวนเงิน' })) return;
    const opts = { preserveScroll: true, onSuccess: closeIfOk };
    editing.value
        ? form.put(route('purchase_order.update', editing.value.id), opts)
        : form.post(route('purchase_order.store'), opts);
}

async function approve(o) {
    if (await confirmWarning(`อนุมัติใบสั่งซื้อ ${o.title}?`, 'ยืนยันการอนุมัติ')) {
        router.post(route('purchase_order.approve', o.id), {}, { preserveScroll: true });
    }
}

async function destroy(o) {
    if (await confirmDelete(`ยืนยันการลบใบสั่งซื้อ ${o.title}?`)) {
        router.delete(route('purchase_order.destroy', o.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="ใบสั่งซื้อ" />
    <AppLayout>
        <div class="page-hdr">
            <div>
                <h2>ใบสั่งซื้อ</h2>
                <p>สร้าง ติดตาม และอนุมัติใบสั่งซื้อของหน่วยงาน</p>
            </div>
            <div class="hdr-actions">
                <a v-if="can('purchase_order','export')" :href="route('purchase_order.export')" class="btn btn-ghost">ส่งออก CSV</a>
                <button v-if="can('purchase_order','create')" class="btn btn-primary" @click="openCreate">+ เพิ่มใบสั่งซื้อ</button>
            </div>
        </div>

        <div class="ctx">
            <div class="ctx-left">
                <span class="ctx-k">ทั้งหมด</span><b>{{ summary.total }}</b>
                <span class="sep">·</span>
                <span class="ctx-k">อนุมัติแล้ว</span><b>{{ summary.approved }}</b>
            </div>
            <div class="ctx-right">
                <SearchSelect v-model="status" :options="STATUS_OPTIONS" placeholder="ทุกสถานะ" />
                <input v-model="q" class="inp" placeholder="ค้นหารายการ">
            </div>
        </div>

        <div class="card">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th class="tr">จำนวนเงิน</th>
                        <th class="tc">สถานะ</th>
                        <th class="tr">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="o in orders" :key="o.id">
                        <td>
                            <div class="name">{{ o.title }}</div>
                            <div class="sub">{{ o.department?.name }}</div>
                        </td>
                        <td class="tr mono">{{ fmtNum(o.amount) }}</td>
                        <td class="tc">
                            <span class="pill" :class="o.status === 'approved' ? 'ok' : 'warn'">
                                {{ o.status === 'approved' ? 'อนุมัติแล้ว' : 'รออนุมัติ' }}
                            </span>
                        </td>
                        <td class="tr nowrap">
                            <button v-if="can('purchase_order','approve') && o.status !== 'approved'" class="btn btn-soft btn-sm" @click="approve(o)">อนุมัติ</button>
                            <button v-if="can('purchase_order','update')" class="btn btn-ghost btn-sm" @click="openEdit(o)">แก้ไข</button>
                            <button v-if="can('purchase_order','delete')" class="btn btn-ghost btn-sm btn-del" @click="destroy(o)">ลบ</button>
                        </td>
                    </tr>
                    <tr v-if="! orders.length">
                        <td colspan="4" class="td-empty">ยังไม่มีใบสั่งซื้อ</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="showForm" class="modal-bg">
            <div class="modal">
                <div class="modal-hdr">
                    <h3>{{ editing ? 'แก้ไขใบสั่งซื้อ' : 'เพิ่มใบสั่งซื้อ' }}</h3>
                    <button class="x" @click="showForm = false">✕</button>
                </div>
                <div class="modal-body">
                    <div>
                        <label class="lbl req">ชื่อรายการ</label>
                        <input v-model="form.title" class="inp" :class="{ 'is-invalid': form.errors.title }">
                        <div v-if="form.errors.title" class="err">{{ form.errors.title }}</div>
                    </div>
                    <div>
                        <label class="lbl req">จำนวนเงิน (บาท)</label>
                        <input v-model="form.amount" type="number" min="0" step="0.01" class="inp" :class="{ 'is-invalid': form.errors.amount }">
                        <div v-if="form.errors.amount" class="err">{{ form.errors.amount }}</div>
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
