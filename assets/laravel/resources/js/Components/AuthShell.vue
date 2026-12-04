<script setup>
/**
 * โครงหน้าแบบหน้าเข้าสู่ระบบ (แผงสีซ้าย + ฟอร์มขวา) — ใช้กับหน้าลืมรหัสผ่าน / ตั้งรหัสผ่านใหม่
 * ลอกจาก Pages/Auth/Login.vue ให้หน้าตาเดียวกัน
 */
import { Link } from '@inertiajs/vue3';
import { BRAND } from '@/brand';

</script>

<template>
    <div class="login">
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

        <main class="main">
            <div class="box">
                <Link :href="route('login')" class="top-back">‹ กลับหน้าเข้าสู่ระบบ</Link>
                <slot />
            </div>
        </main>
    </div>
</template>

<style scoped>
.login{min-height:100vh;display:grid;grid-template-columns:1fr 1fr;background:#fff;color:#161A26}

.side{position:relative;overflow:hidden;color:#fff;padding:3rem 3.5rem;display:flex;flex-direction:column;justify-content:space-between;
      background:radial-gradient(700px 500px at 110% -10%,rgba(244,234,61,.18),transparent 60%),
                 radial-gradient(600px 500px at -20% 120%,rgba(106,79,224,.55),transparent 60%),
                 linear-gradient(150deg,#0E0540 0%,#1C0A66 50%,#2E1796 100%)}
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

.main{display:flex;align-items:center;justify-content:center;padding:2.5rem;background:#fff}
.box{width:100%;max-width:400px}
.top-back{display:inline-block;margin-bottom:2.2rem;font-size:.84rem;color:#5C6178;text-decoration:none}
.top-back:hover{color:#2B1591}

/* ฟอร์มในช่อง slot — สไตล์เดียวกับหน้าเข้าสู่ระบบ */
.box :deep(h2){margin:0;font-size:1.6rem;font-weight:700;color:#140850}
.box :deep(.sub){margin:.35rem 0 1.4rem;font-size:.9rem;color:#5C6178}
.box :deep(.lbl){display:block;font-size:.84rem;font-weight:600;color:#3C4157;margin:1rem 0 .4rem}
.box :deep(.lbl.req::after){content:' *';color:#DC2626}
.box :deep(.inp){width:100%;height:46px;padding:0 .9rem;border-radius:12px;border:1px solid #D6D9E6;background:#fff;color:#161A26;
     font-family:var(--font);font-size:.92rem;outline:none;transition:border-color .15s,box-shadow .15s}
.box :deep(.inp:focus){border-color:#2B1591;box-shadow:0 0 0 3px rgba(43,21,145,.14)}
.box :deep(.inp[readonly]){background:#F5F6FA;color:#5C6178}
.box :deep(.inp.is-invalid){border-color:#DC2626}
.box :deep(.err){margin-top:.3rem;font-size:.76rem;color:#DC2626}
.box :deep(.hint){margin-top:.3rem;font-size:.76rem;color:#5C6178}
.box :deep(.ok){margin:0 0 .4rem;padding:.7rem .9rem;border-radius:10px;background:#ECFDF3;color:#05603A;font-size:.84rem;line-height:1.6}
.box :deep(.bad){margin:0 0 .4rem;padding:.7rem .9rem;border-radius:10px;background:#FEF3F2;color:#B42318;font-size:.84rem;line-height:1.6}
.box :deep(.submit){width:100%;height:48px;margin-top:1.4rem;border:0;border-radius:12px;background:#1C0A66;color:#fff;cursor:pointer;
        font-family:var(--font);font-size:.95rem;font-weight:700;transition:background .15s}
.box :deep(.submit:hover:not(:disabled)){background:#2B1591}
.box :deep(.submit:disabled){opacity:.7;cursor:progress}
.box :deep(.pw){position:relative}
.box :deep(.pw .inp){padding-right:2.8rem}
.box :deep(.pw-eye){position:absolute;right:.55rem;top:50%;transform:translateY(-50%);
        width:32px;height:32px;display:grid;place-items:center;cursor:pointer;
        background:none;border:0;border-radius:8px;color:#8189A0;transition:color .15s,background .15s}
.box :deep(.pw-eye:hover){color:#1C0A66;background:#EFEDF8}
.box :deep(.pw-eye svg){width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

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
