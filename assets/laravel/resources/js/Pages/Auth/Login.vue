<script setup>
import { BRAND } from '@/brand';
import { ref } from 'vue';
import { useForm, Head, Link } from '@inertiajs/vue3';
import { requireFields } from '@/utils/form';

/** canRecover = ติ๊ก "กู้รหัสผ่านทางอีเมล" ไว้ในการ์ด SMTP server · status = ข้อความหลังตั้งรหัสใหม่สำเร็จ */
defineProps({ canRecover: Boolean, status: String });

/** เปิดดูรหัสผ่านชั่วคราว — ช่วยตอนพิมพ์รหัสยาวหรือสลับแป้นภาษาผิด */
const showPassword = ref(false);

const form = useForm({ username: '', password: '', remember: false });

function submit() {
    if (! requireFields(form, { username: 'ชื่อผู้ใช้หรืออีเมล', password: 'รหัสผ่าน' })) return;

    form.post('/login', { onFinish: () => form.reset('password') });
}

/*
 * หน้าเข้าสู่ระบบแบบแบ่งครึ่ง — ซ้ายแผงสี ขวาฟอร์ม
 * สีแผงซ้ายตั้งใน <style scoped> ของไฟล์นี้และ AuthShell.vue (เดิม ม่วง #1C0A66 + เหลือง #F4EA3D)
 * ใช้สีตายตัว ไม่ตามธีมมืด/สว่างของระบบ เพราะเป็นหน้าหน้าบ้านเหมือนหน้าเผยแพร่
 */
</script>

<template>
    <Head title="เข้าสู่ระบบ" />
    <div class="login">
        <!-- ─── แผงสี ─── -->
        <aside class="side">
            <div class="dots" aria-hidden="true"></div>

            <div class="brandrow">
                <img :src="BRAND.logo" :alt="BRAND.logoAlt" class="lmark">
                <div>
                    <small>{{ BRAND.orgName }}</small>
                    <b>{{ BRAND.orgSub }}</b>
                </div>
            </div>

            <div class="hero">
                <span class="eb">{{ BRAND.eyebrow }}</span>
                <h1>{{ BRAND.heroTop }}<br><span>{{ BRAND.heroName }}</span></h1>
                <p>{{ BRAND.tagline }}</p>
                <div class="feats">
                    <div v-for="(f, i) in BRAND.features" :key="i" class="feat"><i>{{ i + 1 }}</i>{{ f }}</div>
                </div>
            </div>

            <div class="copy">© {{ BRAND.orgName }} {{ BRAND.orgSub }}</div>
        </aside>

        <!-- ─── ฟอร์ม ─── -->
        <main class="main">
            <div class="box">
                <!-- ถ้ามีหน้าสาธารณะ: <Link :href="route('board')" class="top-back">‹ กลับหน้าแรก</Link> -->
                <h2>เข้าสู่ระบบ</h2>
                <p class="sub">ใช้ชื่อผู้ใช้หรืออีเมล</p>
                <div v-if="status" class="ok">{{ status }}</div>

                <!-- ไม่ใช้ required ของเบราว์เซอร์ — ช่องว่างแจ้งด้วยขอบแดงที่ช่อง แบบเดียวกับทุกฟอร์มในระบบ -->
                <form novalidate @submit.prevent="submit">
                    <label class="lbl req" for="username">ชื่อผู้ใช้ หรือ อีเมล</label>
                    <input id="username" v-model="form.username" class="inp" :class="{ 'is-invalid': form.errors.username }"
                           autofocus autocomplete="username">
                    <div v-if="form.errors.username" class="err">{{ form.errors.username }}</div>

                    <label class="lbl req" for="password">รหัสผ่าน</label>
                    <div class="pw">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            class="inp" :class="{ 'is-invalid': form.errors.password }"
                            autocomplete="current-password"
                        >
                        <button
                            type="button" class="pw-eye"
                            :aria-label="showPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'"
                            :title="showPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'"
                            @click="showPassword = ! showPassword"
                        >
                            <svg v-if="! showPassword" viewBox="0 0 24 24">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg v-else viewBox="0 0 24 24">
                                <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
                                <path d="M14.12 14.12a3 3 0 11-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    <div v-if="form.errors.password" class="err">{{ form.errors.password }}</div>

                    <div class="remember-row">
                        <label class="remember">
                            <input v-model="form.remember" type="checkbox"> จดจำการเข้าสู่ระบบ
                        </label>
                        <Link v-if="canRecover" :href="route('password.request')" class="forgot">ลืมรหัสผ่าน?</Link>
                    </div>

                    <button class="submit" :disabled="form.processing">
                        {{ form.processing ? 'กำลังเข้าสู่ระบบ...' : 'เข้าสู่ระบบ' }}
                    </button>
                </form>
            </div>
        </main>
    </div>
</template>

<style scoped>
.login{min-height:100vh;display:grid;grid-template-columns:1fr 1fr;background:#fff;color:#161A26}

/* ── แผงสี ── */
.side{position:relative;overflow:hidden;color:#fff;padding:3rem 3.5rem;display:flex;flex-direction:column;justify-content:space-between;
      background:radial-gradient(700px 500px at 110% -10%,rgba(244,234,61,.18),transparent 60%),
                 radial-gradient(600px 500px at -20% 120%,rgba(106,79,224,.55),transparent 60%),
                 linear-gradient(150deg,#0E0540 0%,#1C0A66 50%,#2E1796 100%)}
/* จุดตาข่ายเล็ก ๆ มุมขวาล่าง — ลายประดับแบบเบา ไม่แย่งสายตาจากข้อความ */
.dots{position:absolute;right:3rem;bottom:3rem;width:120px;height:120px;pointer-events:none;
      background-image:radial-gradient(rgba(255,255,255,.25) 1.5px,transparent 1.5px);background-size:14px 14px}
.brandrow{position:relative;display:flex;align-items:center;gap:.9rem}
.lmark{height:52px;width:auto;display:block}
.brandrow small{display:block;font-size:.78rem;opacity:.8}
.brandrow b{font-size:1rem}
.hero{position:relative;max-width:520px}
.eb{display:inline-block;padding:.2rem .8rem;border-radius:999px;background:#F4EA3D;color:#1C0A66;
    font-size:.78rem;font-weight:700;letter-spacing:.14em}
.hero h1{margin:1rem 0 .6rem;font-size:3rem;line-height:1.1;font-weight:700}
.hero h1 span{color:#F4EA3D}
.hero p{margin:0;font-size:1rem;line-height:1.7;color:#D9D4F7}
.feats{display:grid;gap:.7rem;margin-top:2rem}
.feat{display:flex;gap:.8rem;align-items:center;font-size:.9rem}
.feat i{flex:0 0 2.2rem;height:2.2rem;border-radius:10px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);
        display:flex;align-items:center;justify-content:center;font-style:normal;font-weight:700;color:#F4EA3D}
.copy{position:relative;font-size:.76rem;color:#B9B2E6}

/* ── ฟอร์ม ── */
.main{display:flex;align-items:center;justify-content:center;padding:2.5rem;background:#fff}
.box{width:100%;max-width:400px}
.top-back{display:inline-block;margin-bottom:2.2rem;font-size:.84rem;color:#5C6178;text-decoration:none}
.top-back:hover{color:#2B1591}
.box h2{margin:0;font-size:1.6rem;font-weight:700;color:#140850}
.sub{margin:.35rem 0 1.4rem;font-size:.9rem;color:#5C6178}
.lbl{display:block;font-size:.84rem;font-weight:600;color:#3C4157;margin:1rem 0 .4rem}
.lbl.req::after{content:' *';color:#DC2626}
.inp{width:100%;height:46px;padding:0 .9rem;border-radius:12px;border:1px solid #D6D9E6;background:#fff;color:#161A26;
     font-family:var(--font);font-size:.92rem;outline:none;transition:border-color .15s,box-shadow .15s}
.inp:focus{border-color:#2B1591;box-shadow:0 0 0 3px rgba(43,21,145,.14)}
.inp.is-invalid{border-color:#DC2626}
.err{margin-top:.3rem;font-size:.76rem;color:#DC2626}
.remember{display:flex;align-items:center;gap:.45rem;margin:1rem 0 1.4rem;font-size:.84rem;color:#5C6178}
.remember-row{display:flex;align-items:center;justify-content:space-between;gap:.8rem}
.forgot{font-size:.84rem;color:#2B1591;text-decoration:none;font-weight:600}
.forgot:hover{text-decoration:underline}
.ok{margin:0 0 .4rem;padding:.7rem .9rem;border-radius:10px;background:#ECFDF3;color:#05603A;font-size:.84rem;line-height:1.6}
.submit{width:100%;height:48px;border:0;border-radius:12px;background:#1C0A66;color:#fff;cursor:pointer;
        font-family:var(--font);font-size:.95rem;font-weight:700;transition:background .15s}
.submit:hover:not(:disabled){background:#2B1591}
.submit:disabled{opacity:.7;cursor:progress}

/* ช่องรหัสผ่านพร้อมปุ่มรูปตา — ปุ่มลอยทับในช่อง จึงต้องกันที่ว่างด้านขวาไว้ */
.pw{position:relative}
.pw .inp{padding-right:2.8rem}
.pw-eye{position:absolute;right:.55rem;top:50%;transform:translateY(-50%);
        width:32px;height:32px;display:grid;place-items:center;cursor:pointer;
        background:none;border:0;border-radius:8px;color:#8189A0;transition:color .15s,background .15s}
.pw-eye:hover{color:#1C0A66;background:#EFEDF8}
.pw-eye svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;
            stroke-linecap:round;stroke-linejoin:round}

/* จอแคบ — แผงสีย่อเป็นแถบบน ฟอร์มอยู่ล่าง */
@media (max-width:900px){
    .login{grid-template-columns:1fr}
    .side{padding:1.6rem 1.4rem 1.8rem;gap:1.2rem}
    .hero h1{font-size:2rem}
    .hero p{font-size:.9rem}
    .feats,.copy,.dots{display:none}
    .main{padding:1.8rem 1.2rem 2.4rem;align-items:flex-start}
    .top-back{margin-bottom:1.4rem}
}
</style>
