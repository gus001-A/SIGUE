<script setup>
/** App del alumno · Yo: perfil, resumen (promedio, asistencia, pendientes, saldo), calificaciones y accesos. */
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { MessageOutlined } from '@ant-design/icons-vue';
import {
    TrophyOutlined, CalendarOutlined, BookOutlined, WalletOutlined, RightOutlined, DesktopOutlined, LogoutOutlined,
    FileTextOutlined, BarChartOutlined,
} from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import MDialog from '@/Components/App/MDialog.vue';
import { ripple as vRipple, initials } from '@/lib/ripple';
import { money, num } from '@/lib/format';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean, summary: Object, pending: Array, today: Array,
    classes: Array, grades: { type: Array, default: () => [] }, attendanceDays: Object, incidents: Array, missingDocs: Number,
    passing: { type: Number, default: 6 },
});
const gradeColor = (v) => (v == null ? '#c4cdd8' : v < props.passing ? '#d93636' : v < 8 ? '#f39200' : '#1f8a4c');
/** En la app solo lo indispensable; lo demás se hace desde una computadora. */
const DESKTOP = [
    { l: 'Documentos del expediente', icon: FileTextOutlined, why: 'Para subir o revisar tus documentos (acta, CURP, certificado, etc.) entra a SIGUE desde una computadora.' },
    { l: 'Pagos y recibos', icon: WalletOutlined, why: 'Para consultar tu estado de cuenta y descargar recibos entra a SIGUE desde una computadora.' },
    { l: 'Asistencias e incidencias', icon: CalendarOutlined, why: 'El detalle de asistencias e incidencias se consulta desde una computadora.' },
];
const pc = ref({ open: false, t: '', x: '' });
const logout = () => router.post(route('logout'));
</script>

<template>
    <MobileLayout title="Yo" :back="route('app.clases')">
        <div class="me">
            <div class="me__card">
                <small v-if="isGuardian" class="me__tag">Estás viendo a tu hijo/a</small>
                <span class="me__av"><img v-if="student.photo_url" :src="student.photo_url" alt="" /><template v-else>{{ initials(student.full_name) }}</template></span>
                <b>{{ student.full_name }}</b>
                <small>{{ student.group }}<template v-if="student.level"> · {{ student.level }}</template></small>
                <small v-if="student.enrollment_number">Matrícula {{ student.enrollment_number }}</small>
            </div>

            <div class="me__grid">
                <div class="tile" style="--c: #2e9b43"><TrophyOutlined /><b>{{ summary.average !== null ? num(summary.average) : '—' }}</b><small>Promedio</small></div>
                <div class="tile" style="--c: #1d7fc9"><CalendarOutlined /><b>{{ summary.attendance !== null ? summary.attendance + '%' : '—' }}</b><small>Asistencia</small></div>
                <div class="tile" style="--c: #f39200"><BookOutlined /><b>{{ summary.pending }}</b><small>Pendientes</small></div>
                <div class="tile" :style="{ '--c': summary.overdue ? '#d93636' : '#7c4ddb' }"><WalletOutlined /><b>{{ money(summary.debt) }}</b><small>Saldo</small></div>
            </div>

            <section v-if="grades.length" class="me__sec">
                <h3>Calificaciones<small v-if="grades[0]?.period"> · {{ grades[0].period }}</small></h3>
                <div v-for="g in grades" :key="g.subject" class="gb">
                    <span>{{ g.subject }}</span>
                    <i class="gb__bar"><i :style="{ width: (g.score ?? 0) * 10 + '%', background: gradeColor(g.score) }" /></i>
                    <b :style="{ color: gradeColor(g.score) }">{{ g.score == null ? '—' : Number(g.score).toFixed(1) }}</b>
                </div>
                <Link v-ripple :href="route('app.calificaciones')" class="me__more"><TrophyOutlined /> Ver calificaciones desglosadas <RightOutlined /></Link>
            </section>

            <section class="me__sec flat">
                <Link v-ripple :href="route('app.calificaciones')" class="lt"><TrophyOutlined /><span>Calificaciones</span><RightOutlined /></Link>
                <Link v-ripple :href="route('app.mensajes')" class="lt"><MessageOutlined /><span>Mensajes</span><RightOutlined /></Link>
                <button v-for="l in DESKTOP" :key="l.l" v-ripple type="button" class="lt" @click="pc = { open: true, t: l.l, x: l.why }">
                    <component :is="l.icon" /><span>{{ l.l }}</span><small class="lt__pc"><DesktopOutlined /> En computadora</small>
                </button>
                <a v-ripple :href="route('portal.inicio')" class="lt"><DesktopOutlined /><span>Versión web completa</span><RightOutlined /></a>
                <button v-ripple type="button" class="lt danger" @click="logout"><LogoutOutlined /><span>Cerrar sesión</span></button>
            </section>
        </div>
        <MDialog v-model:open="pc.open" :title="pc.t" :text="`${pc.x} En la app tienes lo indispensable: tus clases, tareas, calificaciones, horario, mensajes y avisos.`" ok-text="Entendido" cancel-text="Cerrar" @ok="pc.open = false" />
    </MobileLayout>
</template>

<style scoped>
.me { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 14px; }
.me__card { position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 24px 16px 20px; background: var(--m-hero); color: #fff;
    border-radius: 26px; text-align: center; box-shadow: var(--m-shadow-lg); }
.me__card::before { content: ''; position: absolute; width: 200px; height: 200px; border-radius: 50%; left: -80px; top: -110px; background: rgba(255, 255, 255, .12); }
.me__card::after { content: ''; position: absolute; width: 130px; height: 130px; border-radius: 50%; right: -40px; bottom: -70px; background: rgba(243, 146, 0, .35); filter: blur(4px); }
.me__card > * { position: relative; z-index: 1; }
.me__av { width: 88px; height: 88px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: linear-gradient(135deg, #f39200, #e0457b); color: #fff;
    font-size: 30px; font-weight: 800; margin-bottom: 12px; box-shadow: 0 0 0 4px rgba(255, 255, 255, .35); }
.me__av img { width: 100%; height: 100%; object-fit: cover; }
.me__more { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 10px; padding: 11px; border-radius: 14px; font-weight: 800; font-size: 13.5px;
    color: #fff !important; background: linear-gradient(135deg, #1d7fc9, #7c4ddb); box-shadow: 0 10px 20px -14px rgba(29, 127, 201, .9); }
.me__tag { margin-bottom: 10px; background: #fff4e0; color: #6b3d00 !important; padding: 3px 12px; border-radius: 99px; font-weight: 700; }
.me__card b, .me__card > b { font-size: 20px; font-weight: 800; letter-spacing: -.01em; }
.me__card small { font-size: 13px; font-weight: 500; color: rgba(255, 255, 255, .85); }
.me__grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.tile { position: relative; overflow: hidden; border-radius: 20px; padding: 14px; background: var(--m-surface); box-shadow: var(--m-shadow); display: flex; flex-direction: column; gap: 2px; color: var(--c); }
.tile::after { content: ''; position: absolute; right: -24px; top: -24px; width: 76px; height: 76px; border-radius: 50%; background: color-mix(in srgb, var(--c) 12%, transparent); }
.tile .anticon { font-size: 18px; margin-bottom: 8px; width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; color: #fff; background: var(--c); }
.tile b { font-size: 22px; font-weight: 800; letter-spacing: -.02em; color: var(--m-on); }
.tile small { font-size: 12px; font-weight: 600; color: var(--m-on-var); }
.me__sec { background: var(--m-surface); border-radius: 22px; padding: 16px; box-shadow: var(--m-shadow); }
.me__sec.flat { padding: 6px 0; overflow: hidden; }
.me__sec h3 { margin: 0 0 10px; font-size: 16px; font-weight: 800; }
.me__sec h3 small { font-weight: 600; color: var(--m-on-var); }
.gb { display: grid; grid-template-columns: 110px 1fr 36px; gap: 10px; align-items: center; padding: 7px 0; font-size: 13px; font-weight: 600; }
.gb > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.gb__bar { display: block; height: 10px; border-radius: 5px; background: var(--m-surface-2); overflow: hidden; }
.gb__bar i { display: block; height: 100%; border-radius: 5px; }
.gb > b { text-align: right; font-weight: 800; }
.lt { width: 100%; display: flex; align-items: center; gap: 14px; padding: 13px 18px; border: 0; background: none; font-family: inherit; font-size: 14.5px; font-weight: 600; color: var(--m-on); cursor: pointer; text-align: left; }
.lt + .lt { border-top: 1px solid #eef2f7; }
.lt > .anticon:first-child { font-size: 16px; color: var(--m-primary); width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center; background: var(--m-primary-c); }
.lt > span:not(.anticon) { flex: 1; }
.lt > .anticon:last-child { font-size: 11px; color: var(--m-on-var); }
.lt__pc { font-size: 11px; font-weight: 700; color: var(--m-on-var); background: var(--m-surface-2); padding: 3px 8px; border-radius: 8px; display: inline-flex; gap: 4px; align-items: center; }
.lt.danger, .lt.danger .anticon { color: var(--m-error) !important; }
.lt.danger > .anticon:first-child { background: #fde4e4; }
</style>
