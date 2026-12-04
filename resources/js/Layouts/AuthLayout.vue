<script setup>
/** Pantallas de acceso (iniciar sesión, recuperar contraseña) con el estilo de la página de inicio de SIGUE. */
import { Head } from '@inertiajs/vue3';
import { BankOutlined, ReadOutlined, HeartOutlined, UserOutlined, CheckOutlined, CheckSquareOutlined, BellOutlined } from '@ant-design/icons-vue';
import { authTheme, antdLocale } from '@/theme';
import SitioNavbar from '@/Components/SitioNavbar.vue';
import { pwa } from '@/lib/pwa';
import { urlApp } from '@/utils/urlApp';

defineProps({ title: { type: String, default: 'Iniciar sesión' } });

const perfiles = [
    { icon: BankOutlined, label: 'Dirección', color: '#1d7fc9' },
    { icon: ReadOutlined, label: 'Docentes', color: '#2e9b43' },
    { icon: HeartOutlined, label: 'Padres y tutores', color: '#e0457b' },
    { icon: UserOutlined, label: 'Alumnos', color: '#f39200' },
];
const img = (n) => urlApp(`/images/landing/${n}.webp`);
</script>

<template>
    <a-config-provider :theme="authTheme" :locale="antdLocale">
        <Head :title="title" />

        <!-- Mismo navbar que la página de inicio (no en la app instalada) -->
        <SitioNavbar v-if="!pwa.installed" />

        <div class="au" :class="{ 'au--nav': !pwa.installed }">
            <span class="au-luz au-luz--a" aria-hidden="true"></span>
            <span class="au-luz au-luz--b" aria-hidden="true"></span>
            <span class="au-luz au-luz--c" aria-hidden="true"></span>

            <div class="au-in">
                <!-- Presentación -->
                <aside class="au-brand">
                    <h2 class="au-titulo">Tu escuela, <span class="c-azul">simple</span>, <span class="c-verde">completa</span> y <span class="c-naranja">conectada</span>.</h2>
                    <p class="au-lead">Entra con tu cuenta y encuentra lo que te toca hoy: clases, listas, tareas, calificaciones, avisos y pagos.</p>

                    <ul class="au-perfiles">
                        <li v-for="(p, i) in perfiles" :key="p.label" :style="{ '--c': p.color, '--i': i }">
                            <span><component :is="p.icon" /></span>{{ p.label }}
                        </li>
                    </ul>

                    <div class="au-vis" aria-hidden="true">
                        <figure class="au-frame">
                            <div class="au-frame__bar"><i></i><i></i><i></i><span>sigue · mi día</span></div>
                            <img :src="img('docente')" alt="" width="1440" height="900" />
                        </figure>
                        <figure class="au-phone"><img :src="img('app-alumno')" alt="" width="390" height="844" /></figure>
                        <div class="au-flot au-flot--a"><span style="--c: #2e9b43"><CheckSquareOutlined /></span><div><b>Lista tomada</b><small>1° A · Español</small></div></div>
                        <div class="au-flot au-flot--b"><span style="--c: #e0457b"><BellOutlined /></span><div><b>Nuevo aviso</b><small>Para las familias</small></div></div>
                    </div>

                    <ul class="au-checks">
                        <li style="--c: #2e9b43"><CheckOutlined /> En la nube</li>
                        <li style="--c: #1d7fc9"><CheckOutlined /> App para celular</li>
                        <li style="--c: #f39200"><CheckOutlined /> Un acceso por perfil</li>
                    </ul>
                </aside>

                <!-- Formulario -->
                <main class="au-side">
                    <div class="au-card">
                        <span class="au-card__franja" aria-hidden="true"></span>
                        <div class="au-card__logos"><img :src="urlApp('/images/logo-sigue.png')" alt="SIGUE" /></div>
                        <h1 class="au-card__title"><slot name="title">Bienvenido</slot></h1>
                        <p v-if="$slots.subtitle" class="au-card__sub"><slot name="subtitle" /></p>
                        <slot />
                        <p v-if="$slots.footer" class="au-card__foot"><slot name="footer" /></p>
                    </div>
                    <p class="au-copy">© {{ new Date().getFullYear() }} SIGUE · Sistema Integral de Gestión Universal Educativa</p>
                </main>
            </div>
        </div>
    </a-config-provider>
</template>

<style scoped>
.au {
    --au-navy: #0b2f55; --au-blue: #1d7fc9; --au-texto: #43546b; --au-linea: #e3e9f1;
    --ease: cubic-bezier(.16, 1, .3, 1);
    position: relative; min-height: 100vh; overflow: hidden;
    background: linear-gradient(180deg, #fff 0%, #f1f6fc 100%);
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; -webkit-font-smoothing: antialiased;
}
.au--nav { min-height: calc(100vh - 78px); }
.au::before { content: ''; position: absolute; inset: 0; background-image: linear-gradient(var(--au-linea) 1px, transparent 1px), linear-gradient(90deg, var(--au-linea) 1px, transparent 1px); background-size: 44px 44px; mask-image: radial-gradient(ellipse 60% 70% at 30% 45%, #000 20%, transparent 75%); opacity: .5; pointer-events: none; }
.au-luz { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .32; pointer-events: none; animation: au-deriva 16s ease-in-out infinite alternate; }
.au-luz--a { width: 420px; height: 420px; top: -140px; left: 20%; background: #1d7fc9; }
.au-luz--b { width: 360px; height: 360px; bottom: -160px; left: 2%; background: #14a39a; animation-delay: -6s; }
.au-luz--c { width: 340px; height: 340px; bottom: -120px; right: 4%; background: #f6c21b; opacity: .22; animation-delay: -10s; }
@keyframes au-deriva { to { transform: translate(40px, 30px) scale(1.1); } }

.au-in { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 520px); gap: 56px; align-items: center; max-width: 1200px; min-height: inherit; margin: 0 auto; padding: 40px 24px; }

/* ---------- Presentación ---------- */
.au-brand > * { opacity: 0; animation: au-sube .8s var(--ease) forwards; }
.au-brand > :nth-child(2) { animation-delay: .08s; } .au-brand > :nth-child(3) { animation-delay: .16s; }
.au-brand > :nth-child(4) { animation-delay: .24s; } .au-brand > :nth-child(5) { animation-delay: .32s; } .au-brand > :nth-child(6) { animation-delay: .4s; }
@keyframes au-sube { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
.au-chip { display: inline-flex; align-items: center; gap: 9px; margin: 0 0 18px; padding: 7px 14px 7px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; letter-spacing: .04em; color: #0f5a99; background: #fff; border: 1px solid #d6e4f3; box-shadow: 0 6px 16px -12px rgba(15, 90, 153, .6); }
.au-chip__dot { width: 9px; height: 9px; border-radius: 50%; background: conic-gradient(#e53935, #f39200, #f6c21b, #2e9b43, #14a39a, #1d7fc9, #e53935); animation: au-gira 4s linear infinite; }
@keyframes au-gira { to { transform: rotate(360deg); } }
.au-titulo { margin: 0; font-size: clamp(1.9rem, 3vw, 2.6rem); line-height: 1.12; letter-spacing: -.025em; font-weight: 800; color: var(--au-navy); }
.au-titulo span { position: relative; white-space: nowrap; }
.au-titulo span::after { content: ''; position: absolute; left: 0; right: 0; bottom: .04em; height: .16em; border-radius: 4px; opacity: .35; transform: scaleX(0); transform-origin: left; animation: au-subraya .7s var(--ease) forwards; }
.c-azul { color: #1d7fc9; } .c-azul::after { background: #1d7fc9; animation-delay: .6s !important; }
.c-verde { color: #2e9b43; } .c-verde::after { background: #2e9b43; animation-delay: .8s !important; }
.c-naranja { color: #f39200; } .c-naranja::after { background: #f39200; animation-delay: 1s !important; }
@keyframes au-subraya { to { transform: scaleX(1); } }
.au-lead { margin: 16px 0 0; max-width: 520px; font-size: 1.04rem; line-height: 1.6; color: var(--au-texto); }

.au-perfiles { list-style: none; display: flex; flex-wrap: wrap; gap: 8px; margin: 22px 0 0; padding: 0; }
.au-perfiles li { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 14px 0 6px; border-radius: 999px; font-size: 13.5px; font-weight: 700; color: var(--au-navy); background: #fff; border: 1.5px solid var(--au-linea); transition: transform .2s, border-color .2s, box-shadow .25s; }
.au-perfiles li span { display: grid; place-items: center; width: 27px; height: 27px; border-radius: 50%; font-size: 13px; color: #fff; background: var(--c); }
.au-perfiles li:hover { transform: translateY(-2px); border-color: var(--c); box-shadow: 0 10px 20px -12px var(--c); }

.au-vis { position: relative; margin-top: 34px; padding: 0 70px 26px 0; }
.au-frame { margin: 0; overflow: hidden; border-radius: 14px; background: #fff; border: 1px solid var(--au-linea); box-shadow: 0 30px 60px -30px rgba(11, 47, 85, .45); transform: perspective(1800px) rotateY(6deg) rotateX(2deg); transform-origin: right center; transition: transform .8s var(--ease); }
.au-vis:hover .au-frame { transform: perspective(1800px) rotateY(1deg); }
.au-frame__bar { display: flex; align-items: center; gap: 6px; height: 30px; padding: 0 12px; background: #f7f9fc; border-bottom: 1px solid var(--au-linea); }
.au-frame__bar i { width: 9px; height: 9px; border-radius: 50%; }
.au-frame__bar i:nth-child(1) { background: #ff5f57; } .au-frame__bar i:nth-child(2) { background: #febc2e; } .au-frame__bar i:nth-child(3) { background: #28c840; }
.au-frame__bar span { margin-left: 8px; font-size: 11px; font-weight: 600; color: #6b7c93; }
.au-frame img { display: block; width: 100%; height: auto; }
.au-phone { position: absolute; z-index: 2; right: 0; bottom: 0; width: 150px; margin: 0; padding: 6px; border-radius: 26px; background: #0d1b2e; box-shadow: 0 26px 50px -22px rgba(11, 47, 85, .6); animation: au-flota 7s ease-in-out infinite; }
.au-phone img { display: block; width: 100%; height: auto; border-radius: 21px; }
.au-flot { position: absolute; z-index: 3; display: flex; align-items: center; gap: 10px; padding: 9px 13px 9px 9px; border-radius: 14px; background: #fff; border: 1px solid var(--au-linea); box-shadow: 0 18px 36px -18px rgba(11, 47, 85, .5); animation: au-flota 6s ease-in-out infinite; }
.au-flot span { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 16px; background: var(--c); }
.au-flot b { display: block; font-size: 12.5px; color: var(--au-navy); }
.au-flot small { font-size: 11px; color: #6b7c93; }
.au-flot--a { left: -22px; bottom: 34px; }
.au-flot--b { right: 120px; top: -20px; animation-delay: -3s; }
@keyframes au-flota { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-9px); } }

.au-checks { list-style: none; display: flex; flex-wrap: wrap; gap: 8px 20px; margin: 22px 0 0; padding: 0; }
.au-checks li { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: var(--au-texto); }
.au-checks .anticon { display: inline-grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; font-size: 10px; color: #fff; background: var(--c); }

/* ---------- Formulario ---------- */
.au-side { display: flex; flex-direction: column; align-items: center; }
.au-card {
    position: relative; overflow: hidden; width: 100%; max-width: 520px; background: #fff; border: 1px solid var(--au-linea); border-radius: 24px;
    padding: 40px 46px 32px; text-align: center; box-shadow: 0 40px 80px -40px rgba(11, 47, 85, .45), 0 2px 6px rgba(15, 23, 42, .04);
    animation: au-card-in .7s var(--ease);
}
.au-card__franja { position: absolute; left: 0; right: 0; top: 0; height: 5px; background: linear-gradient(90deg, #e53935, #f39200, #f6c21b, #2e9b43, #14a39a, #1d7fc9, #7c4ddb, #e53935); background-size: 200% 100%; animation: au-franja 10s linear infinite; }
@keyframes au-franja { to { background-position: -200% 0; } }
@keyframes au-card-in { from { opacity: 0; transform: translateY(24px) scale(.98); } to { opacity: 1; transform: none; } }
.au-card__logos { margin-bottom: 14px; }
.au-card__logos img { height: 84px; max-width: 80%; object-fit: contain; }
.au-card__title { font-size: 1.85rem; font-weight: 800; color: var(--au-navy); margin: 0 0 6px; letter-spacing: -.015em; }
.au-card__sub { font-size: 1rem; color: #64748b; margin: 0 0 22px; }
.au-card > :deep(form) { text-align: left; }
.au-card :deep(form) > * { opacity: 0; animation: au-field-in .45s var(--ease) forwards; }
.au-card :deep(form) > *:nth-child(1) { animation-delay: .15s; }
.au-card :deep(form) > *:nth-child(2) { animation-delay: .22s; }
.au-card :deep(form) > *:nth-child(3) { animation-delay: .29s; }
.au-card :deep(form) > *:nth-child(4) { animation-delay: .36s; }
.au-card :deep(form) > *:nth-child(5) { animation-delay: .43s; }
@keyframes au-field-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
.au-card__foot { margin: 18px 0 0; font-size: 14px; color: #64748b; }
.au-copy { margin: 18px 0 0; font-size: 12px; color: #94a3b8; text-align: center; }

@media (max-width: 1180px) { .au-in { gap: 36px; } .au-card { padding: 36px 34px 28px; } .au-flot--b { right: 90px; } }
@media (max-width: 1024px) {
    .au-in { grid-template-columns: 1fr; justify-items: center; padding: 28px 18px 36px; }
    .au-brand { display: none; }
}
@media (max-width: 520px) { .au-card { padding: 30px 20px 24px; border-radius: 20px; } .au-card__logos img { height: 72px; } }
@media (prefers-reduced-motion: reduce) {
    .au *, .au *::before, .au *::after { animation: none !important; }
    .au-brand > *, .au-card :deep(form) > * { opacity: 1; }
    .au-titulo span::after { transform: none; }
}
</style>

<style>
.au .ant-input-affix-wrapper { border-radius: 12px; padding-top: 12px; padding-bottom: 12px; font-size: 15.5px; transition: border-color .2s, box-shadow .2s; }
.au .ant-input-affix-wrapper-focused, .au .ant-input-affix-wrapper:focus-within { box-shadow: 0 0 0 4px rgba(29, 127, 201, .12); }
.au .ant-input-affix-wrapper .ant-input { font-size: 15.5px; }
.au .ant-form-item { margin-bottom: 20px; }
.au .ant-btn { border-radius: 12px; font-weight: 700; }
.au .ant-btn-lg { height: 52px; font-size: 16px; }
.au .ant-btn-primary { background: linear-gradient(135deg, #1d7fc9, #0f5a99 60%, #0b2f55); box-shadow: 0 14px 28px -14px rgba(15, 90, 153, .85); }
.au .ant-btn-primary:not(:disabled):hover { background: linear-gradient(135deg, #2490d6, #0f5a99 60%, #0b2f55); }
.au .ant-input-affix-wrapper > .ant-input-prefix { color: #1d7fc9; margin-inline-end: 8px; }
</style>
