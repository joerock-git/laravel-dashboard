<script setup>
import { useConfirmDialog } from '@/composables/useConfirmDialog';
import { onMounted, onBeforeUnmount } from 'vue';

const { show, type, icon, title, message, confirmText, cancelText, showCancel, _confirm, _cancel } = useConfirmDialog();

function onKey(e) {
    if (!show.value) return;
    if (e.key === 'Escape') _cancel();
    if (e.key === 'Enter')  _confirm();
}

onMounted(()       => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <teleport to="body">
        <transition name="cd">
            <div v-if="show" class="cd-overlay">
                <div :class="['cd-box', `cd-${type}`]" role="alertdialog" aria-modal="true">
                    <div class="cd-icon">
                        <!-- ไอคอนสื่อถึง "งาน" ไม่ใช่สีของกล่อง เช่น ปิดใช้งานใช้รูปสวิตช์ ไม่ใช่ถังขยะ -->
                        <svg v-if="icon === 'trash'" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                        <svg v-else-if="icon === 'power'" viewBox="0 0 24 24"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>
                        <svg v-else-if="icon === 'warn'" viewBox="0 0 24 24"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <svg v-else-if="icon === 'question'" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <svg v-else viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </div>
                    <div class="cd-title">{{ title }}</div>
                    <div class="cd-msg">{{ message }}</div>
                    <div class="cd-actions">
                        <button v-if="showCancel" type="button" class="cd-btn cd-cancel" @click="_cancel">{{ cancelText }}</button>
                        <button type="button" :class="['cd-btn', 'cd-confirm', `cd-confirm-${type}`]" @click="_confirm">{{ confirmText }}</button>
                    </div>
                </div>
            </div>
        </transition>
    </teleport>
</template>

<style>
.cd-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:10000;display:flex;align-items:center;justify-content:center;padding:1rem}
.cd-box{background:var(--white);border-radius:14px;box-shadow:0 16px 48px rgba(0,0,0,.22),0 2px 8px rgba(0,0,0,.12);width:100%;max-width:380px;padding:1.5rem 1.25rem 1.1rem;text-align:center;font-family:var(--font);position:relative;overflow:hidden}
.cd-box::before{content:'';position:absolute;left:0;top:0;right:0;height:4px}
.cd-danger::before {background:#ef4444}
.cd-warning::before{background:#f59e0b}
.cd-info::before   {background:#3b82f6}

.cd-icon{width:54px;height:54px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:.25rem auto .75rem}
.cd-danger  .cd-icon{background:rgba(239,68,68,.12); color:#dc2626}
.cd-warning .cd-icon{background:rgba(245,158,11,.12);color:#d97706}
.cd-info    .cd-icon{background:rgba(59,130,246,.12);color:#2563eb}
.cd-icon svg{width:26px;height:26px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}

.cd-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:.4rem}
.cd-danger  .cd-title{color:#b91c1c}
.cd-warning .cd-title{color:#92400e}
.cd-info    .cd-title{color:#1e40af}
.cd-msg{font-size:.88rem;color:var(--muted);line-height:1.55;margin-bottom:1.1rem;white-space:pre-wrap}

.cd-actions{display:flex;justify-content:center;gap:.6rem}
.cd-btn{display:inline-block;padding:.5rem 1.4rem;border-radius:10px;border:none;font-size:.88rem;font-weight:600;cursor:pointer;font-family:var(--font);transition:.15s;min-width:90px}
.cd-cancel{background:var(--bg);color:var(--text);border:1px solid var(--border)}
.cd-cancel:hover{background:var(--white);border-color:var(--accent2)}
.cd-confirm{color:#fff}
.cd-confirm-danger {background:#ef4444}
.cd-confirm-danger:hover {background:#dc2626}
.cd-confirm-warning{background:#f59e0b}
.cd-confirm-warning:hover{background:#d97706}
.cd-confirm-info   {background:#3b82f6}
.cd-confirm-info:hover   {background:#2563eb}

.cd-enter-active{transition:opacity .2s ease}
.cd-leave-active{transition:opacity .15s ease}
.cd-enter-from,.cd-leave-to{opacity:0}
.cd-enter-active .cd-box{transition:transform .25s cubic-bezier(.34,1.56,.64,1)}
.cd-leave-active .cd-box{transition:transform .15s ease}
.cd-enter-from   .cd-box{transform:scale(.85)}
.cd-leave-to     .cd-box{transform:scale(.95)}
</style>
