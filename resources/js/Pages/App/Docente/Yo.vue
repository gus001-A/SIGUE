<script setup>
/** App del docente · Yo: perfil, qué se hace en la app y qué en computadora, versión web y cerrar sesión. */
import { router, usePage } from '@inertiajs/vue3';
import { DesktopOutlined, LogoutOutlined, RightOutlined, CheckSquareOutlined, FormOutlined, ReadOutlined } from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple, initials } from '@/lib/ripple';

defineProps({ profile: Object });
const page = usePage();
</script>

<template>
    <MobileLayout title="Yo" :back="route('app.docente.inicio')">
        <div class="me">
            <div class="me__card">
                <span class="me__av">{{ initials(profile.name) }}</span>
                <b>{{ profile.teacher || profile.name }}</b>
                <small>{{ profile.email }}</small>
                <small class="role">{{ page.props.auth.user.role_label }}</small>
            </div>
            <section class="box">
                <h3>En la app puedes</h3>
                <p><CheckSquareOutlined /> Pasar lista desde la hora de inicio de cada clase.</p>
                <p><FormOutlined /> Revisar entregas, calificar con o sin rúbrica y devolver con comentario.</p>
                <p><ReadOutlined /> Consultar tus clases, alumnos y avisos.</p>
            </section>
            <section class="box muted">
                <h3><DesktopOutlined /> Desde una computadora</h3>
                <p>Crear tareas, rúbricas y avisos, la evaluación del periodo, incidencias, tutorías, reportes y documentos.</p>
            </section>
            <section class="box flat">
                <a v-ripple :href="route('docente.inicio')" class="lt"><DesktopOutlined /><span>Versión de computadora</span><RightOutlined /></a>
                <button v-ripple type="button" class="lt danger" @click="router.post(route('logout'))"><LogoutOutlined /><span>Cerrar sesión</span></button>
            </section>
        </div>
    </MobileLayout>
</template>

<style scoped>
.me { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 14px; }
.me__card { position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 24px 16px 20px; background: var(--m-hero); color: #fff;
    border-radius: 26px; text-align: center; box-shadow: var(--m-shadow-lg); }
.me__card::before { content: ''; position: absolute; width: 200px; height: 200px; border-radius: 50%; left: -80px; top: -110px; background: rgba(255, 255, 255, .12); }
.me__card::after { content: ''; position: absolute; width: 130px; height: 130px; border-radius: 50%; right: -40px; bottom: -70px; background: rgba(124, 77, 219, .45); filter: blur(4px); }
.me__card > * { position: relative; z-index: 1; }
.me__av { width: 84px; height: 84px; border-radius: 50%; display: grid; place-items: center; background: linear-gradient(135deg, #f39200, #e0457b); color: #fff; font-size: 28px; font-weight: 800;
    margin-bottom: 12px; box-shadow: 0 0 0 4px rgba(255, 255, 255, .35); }
.me__card b { font-size: 20px; font-weight: 800; letter-spacing: -.01em; }
.me__card small { font-size: 13px; font-weight: 500; color: rgba(255, 255, 255, .85); }
.role { margin-top: 8px; background: #fff; color: #0b3f6e !important; padding: 3px 12px; border-radius: 99px; font-weight: 800 !important; }
.box { background: var(--m-surface); border-radius: 22px; padding: 16px 18px; box-shadow: var(--m-shadow); }
.box h3 { margin: 0 0 10px; font-size: 15px; font-weight: 800; display: flex; gap: 8px; align-items: center; }
.box p { margin: 8px 0; font-size: 13.5px; color: #2a3a4f; display: flex; gap: 12px; align-items: flex-start; line-height: 1.5; }
.box p .anticon { flex: none; color: #fff; background: #1d7fc9; width: 28px; height: 28px; border-radius: 9px; display: grid; place-items: center; font-size: 14px; margin-top: -3px; }
.box p:nth-of-type(2) .anticon { background: #7c4ddb; }
.box p:nth-of-type(3) .anticon { background: #2e9b43; }
.box.muted { background: linear-gradient(135deg, #fff8ec, #fff); border: 1px solid #fde3b8; box-shadow: none; }
.box.muted h3 .anticon { color: #f39200; }
.box.muted p { color: var(--m-on-var); }
.box.flat { padding: 6px 0; overflow: hidden; }
.lt { width: 100%; display: flex; align-items: center; gap: 14px; padding: 13px 18px; border: 0; background: none; font-family: inherit; font-size: 14.5px; font-weight: 600; color: var(--m-on); cursor: pointer; text-align: left; }
.lt + .lt { border-top: 1px solid #eef2f7; }
.lt > span:not(.anticon) { flex: 1; }
.lt > .anticon:first-child { font-size: 16px; color: var(--m-primary); width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center; background: var(--m-primary-c); }
.lt > .anticon:last-child { font-size: 11px; color: var(--m-on-var); }
.lt.danger, .lt.danger .anticon { color: #d93636 !important; }
.lt.danger > .anticon:first-child { background: #fde4e4; }
</style>
