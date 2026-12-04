<script setup>
/** Ficha completa del docente: datos personales, formación, carga académica, horario y cuenta de acceso. */
import SemanaHorario from '@/Components/SemanaHorario.vue';
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    UserOutlined, EditOutlined, ArrowLeftOutlined, MailOutlined, PhoneOutlined, IdcardOutlined, NumberOutlined, CalendarOutlined,
    SolutionOutlined, ReadOutlined, BankOutlined, SafetyCertificateOutlined, KeyOutlined, BookOutlined, TeamOutlined,
    ClockCircleOutlined, AppstoreOutlined, EnvironmentOutlined, CheckCircleFilled, StopOutlined, ScheduleOutlined, MessageOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { colorDeClase } from '@/lib/colorClase';

const props = defineProps({ teacher: Object, classes: Array, schedule: Array, stats: Object, can: Object });
const t = props.teacher;

const STATUS = { activo: ['Activo', '#2e9b43'], inactivo: ['Inactivo', '#e3262b'], licencia: ['Licencia', '#f39200'] };
const DEGREE_COLOR = { doctorado: '#7c4ddb', maestria: '#1d7fc9', especialidad: '#14a39a', licenciatura: '#2e9b43', ingenieria: '#2e9b43', normal: '#f39200', tecnico: '#e0457b', bachillerato: '#64748b' };
const color = DEGREE_COLOR[t.degree] ?? '#7c4ddb';
const fecha = (d) => (d ? new Date(d + 'T00:00:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' }) : null);
const iniciales = `${t.name?.[0] ?? ''}${t.paternal_surname?.[0] ?? ''}`;
const fotoOk = ref(true);

const personales = [
    ['No. de empleado', t.employee_number, NumberOutlined],
    ['CURP', t.curp, IdcardOutlined],
    ['RFC', t.rfc, IdcardOutlined],
    ['Sexo', t.gender_label, UserOutlined],
    ['Fecha de ingreso', t.hired_on ? `${fecha(t.hired_on)}${t.seniority ? ` · ${t.seniority}` : ''}` : null, CalendarOutlined],
    ['Especialidad que imparte', t.specialty, SolutionOutlined],
    ['Correo', t.email, MailOutlined],
    ['Teléfono', t.phone, PhoneOutlined],
];
const formacion = [
    ['Grado de estudios', t.degree_label, SolutionOutlined],
    ['Carrera', t.career, ReadOutlined],
    ['Institución de egreso', t.alma_mater, BankOutlined],
    ['Cédula profesional', t.professional_license, SafetyCertificateOutlined],
];

// Horario: días con clase (lunes a viernes siempre; sábado/domingo solo si hay)
const dias = computed(() => {
    const base = [1, 2, 3, 4, 5];
    props.schedule.forEach((s) => { if (!base.includes(s.day)) base.push(s.day); });
    const nombres = { 1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo' };
    return base.sort().map((d) => ({ d, name: nombres[d], items: props.schedule.filter((s) => s.day === d) }));
});
// Color propio de la clase o uno fijo por materia (la misma materia siempre del mismo color)
const colorCls = (c) => colorDeClase(c, [...(c.subject ?? '')].reduce((a, ch) => a + ch.charCodeAt(0) * 7, 0));
const horarioItems = computed(() => props.schedule.map((s) => ({ day: s.day, starts_at: s.start, ends_at: s.end, title: s.subject, color: colorCls(s),
    lines: [{ text: s.group }, { icon: EnvironmentOutlined, text: s.room }] })));
</script>

<template>
    <AppLayout :title="t.display_name">
        <!-- Encabezado -->
        <section class="th" :style="{ '--c': color }">
            <div class="th__top">
                <Link :href="route('docentes.index')" class="th__back"><ArrowLeftOutlined /> Docentes</Link>
                <span class="th__acts">
                    <Link v-if="t.user_id" :href="route('mensajes.index', { para: t.user_id })" class="th__edit"><MessageOutlined /> Enviar mensaje</Link>
                    <Link v-if="can.edit" :href="route('docentes.index', { editar: t.id })" class="th__edit"><EditOutlined /> Editar</Link>
                </span>
            </div>
            <div class="th__body">
                <div class="th__foto">
                    <img v-if="t.photo_url && fotoOk" :src="t.photo_url" alt="" @error="fotoOk = false" />
                    <span v-else>{{ iniciales }}</span>
                </div>
                <div class="th__main">
                    <small class="th__kicker">Docente{{ t.campus ? ` · ${t.campus}` : '' }}</small>
                    <h1>{{ t.display_name }}</h1>
                    <div class="th__chips">
                        <span class="chip" :style="{ '--k': STATUS[t.status]?.[1] }"><CheckCircleFilled v-if="t.status === 'activo'" /><StopOutlined v-else /> {{ STATUS[t.status]?.[0] ?? t.status }}</span>
                        <span v-if="t.degree_label" class="chip" :style="{ '--k': color }"><SolutionOutlined /> {{ t.degree_label }}</span>
                        <span v-if="t.employee_number" class="chip mono" style="--k: #0b3f6e"><NumberOutlined /> {{ t.employee_number }}</span>
                    </div>
                    <div class="th__contact">
                        <a v-if="t.email" :href="`mailto:${t.email}`"><MailOutlined /> {{ t.email }}</a>
                        <a v-if="t.phone" :href="`tel:${t.phone}`"><PhoneOutlined /> {{ t.phone }}</a>
                    </div>
                </div>
                <div class="th__kpis">
                    <div style="--k: #f39200"><BookOutlined /><b>{{ stats.subjects }}</b><small>Materias</small></div>
                    <div style="--k: #1d7fc9"><AppstoreOutlined /><b>{{ stats.groups }}</b><small>Grupos</small></div>
                    <div style="--k: #7c4ddb"><ClockCircleOutlined /><b>{{ stats.hours }}</b><small>Horas / semana</small></div>
                    <div style="--k: #2e9b43"><TeamOutlined /><b>{{ stats.students }}</b><small>Alumnos</small></div>
                </div>
            </div>
        </section>

        <div class="tg">
            <!-- Columna izquierda -->
            <div class="tg__col">
                <section class="card">
                    <h3 style="--k: #7c4ddb"><UserOutlined /> Datos personales y laborales</h3>
                    <dl class="dl">
                        <div v-for="[l, v, ic] in personales" :key="l"><dt><component :is="ic" /> {{ l }}</dt><dd :class="{ vacio: !v }">{{ v || 'Sin registrar' }}</dd></div>
                    </dl>
                </section>
                <section class="card">
                    <h3 style="--k: #1d7fc9"><ReadOutlined /> Formación académica</h3>
                    <dl class="dl">
                        <div v-for="[l, v, ic] in formacion" :key="l"><dt><component :is="ic" /> {{ l }}</dt><dd :class="{ vacio: !v }">{{ v || 'Sin registrar' }}</dd></div>
                    </dl>
                </section>
                <section class="card">
                    <h3 style="--k: #f39200"><KeyOutlined /> Cuenta de acceso</h3>
                    <div class="acc" :class="{ on: t.has_account }">
                        <span class="acc__ic"><KeyOutlined /></span>
                        <div>
                            <b>{{ t.has_account ? 'Tiene cuenta en SIGUE' : 'Sin cuenta de acceso' }}</b>
                            <small v-if="t.has_account">{{ t.account_email }} · {{ t.last_login ? `Último acceso ${t.last_login}` : 'Aún no ingresa' }}</small>
                            <small v-else>Se crea desde «Editar» marcando «Crear cuenta de acceso» (requiere correo).</small>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Columna derecha -->
            <div class="tg__col">
                <section class="card">
                    <h3 style="--k: #f39200"><BookOutlined /> Carga académica <em>{{ classes.length }} clase{{ classes.length === 1 ? '' : 's' }}</em></h3>
                    <div v-if="classes.length" class="cl">
                        <div v-for="c in classes" :key="c.id" class="cl__it" :style="{ '--k': colorCls(c) }">
                            <span class="cl__ic"><BookOutlined /></span>
                            <div class="cl__txt">
                                <b>{{ c.subject }}</b>
                                <small>{{ c.group }}{{ c.level ? ` · ${c.level}` : '' }}</small>
                            </div>
                            <span class="cl__m"><TeamOutlined /> {{ c.students }}</span>
                            <span class="cl__m"><ClockCircleOutlined /> {{ c.hours }} h</span>
                        </div>
                    </div>
                    <p v-else class="empty">Aún no tiene clases asignadas.</p>
                </section>

            </div>
        </div>

        <section class="card hw-card">
            <h3 style="--k: #14a39a"><ScheduleOutlined /> Horario semanal</h3>
            <SemanaHorario v-if="schedule.length" :items="horarioItems" :days="{ 1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo' }" />
            <p v-else class="empty">Sin horario registrado.</p>
        </section>
    </AppLayout>
</template>

<style scoped>
.th { border-radius: 22px; padding: 16px 20px 20px; margin-bottom: 16px; color: #fff; position: relative; overflow: hidden;
    background: radial-gradient(120% 140% at 100% 0%, color-mix(in srgb, var(--c) 55%, #fff) 0%, transparent 45%), linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 45%, #0b2f55)); }
.th__top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
.th__back { display: inline-flex; gap: 6px; align-items: center; color: #fff; font-weight: 700; font-size: 13px; padding: 6px 12px; border-radius: 99px; background: rgba(255, 255, 255, .16); }
.th__back:hover { background: rgba(255, 255, 255, .26); color: #fff; }
.th__edit { display: inline-flex; gap: 8px; align-items: center; height: 40px; padding: 0 18px; border-radius: 12px; background: #fff; color: var(--c); font-weight: 800; font-size: 14px; box-shadow: 0 8px 20px -10px rgba(0, 0, 0, .45); }
.th__edit:hover { color: var(--c); transform: translateY(-1px); }
.th__acts { display: flex; gap: 8px; flex-wrap: wrap; }
.th__body { display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
.th__foto { width: 112px; height: 112px; border-radius: 24px; overflow: hidden; flex: none; display: grid; place-items: center; background: rgba(255, 255, 255, .18);
    border: 3px solid rgba(255, 255, 255, .7); font-size: 34px; font-weight: 800; box-shadow: 0 14px 30px -14px rgba(0, 0, 0, .5); }
.th__foto img { width: 100%; height: 100%; object-fit: cover; }
.th__main { flex: 1; min-width: 240px; display: flex; flex-direction: column; gap: 8px; }
.th__kicker { font-size: 11.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
.th__main h1 { margin: 0; color: #fff; font-size: 24px; font-weight: 800; line-height: 1.2; }
.th__chips { display: flex; gap: 6px; flex-wrap: wrap; }
.chip { display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 99px; background: #fff; color: var(--k); }
.chip.mono { font-family: ui-monospace, Consolas, monospace; }
.th__contact { display: flex; gap: 6px 16px; flex-wrap: wrap; font-size: 13px; }
.th__contact a { color: #fff; opacity: .92; display: inline-flex; gap: 6px; align-items: center; }
.th__contact a:hover { opacity: 1; text-decoration: underline; }
.th__kpis { display: grid; grid-template-columns: repeat(4, minmax(92px, 1fr)); gap: 8px; }
.th__kpis div { background: #fff; color: #0b2f55; border-radius: 16px; padding: 10px 12px; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.th__kpis .anticon { color: var(--k); font-size: 16px; }
.th__kpis b { font-size: 22px; font-weight: 800; line-height: 1.1; }
.th__kpis small { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }

.tg { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr); gap: 16px; align-items: start; }
.tg__col { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
.card { background: #fff; border: 1px solid #e6edf5; border-radius: 18px; padding: 16px 18px; box-shadow: 0 10px 24px -20px rgba(11, 47, 85, .35); }
.card h3 { margin: 0 0 12px; font-size: 12.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--k); display: flex; gap: 8px; align-items: center; }
.card h3 em { margin-left: auto; font-style: normal; font-size: 11px; letter-spacing: 0; text-transform: none; color: #fff; background: var(--k); padding: 1px 9px; border-radius: 99px; }
.dl { margin: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 10px 16px; }
.dl > div { min-width: 0; }
.dl dt { font-size: 11.5px; color: #64748b; font-weight: 600; display: flex; gap: 6px; align-items: center; }
.dl dt .anticon { color: #94a3b8; }
.dl dd { margin: 2px 0 0; font-size: 13.5px; font-weight: 700; color: #0f172a; overflow-wrap: anywhere; }
.dl dd.vacio { color: #b6c2d0; font-weight: 500; }
.acc { display: flex; gap: 12px; align-items: center; padding: 12px; border-radius: 14px; background: #f8fafc; border: 1px dashed #d9e2ec; }
.acc.on { background: #f0f7ff; border: 1px solid #cfe3f7; }
.acc__ic { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; background: #e2e8f0; color: #64748b; flex: none; }
.acc.on .acc__ic { background: #1d7fc9; color: #fff; }
.acc div { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.acc b { color: #0b2f55; font-size: 13.5px; }
.acc small { color: #64748b; font-size: 12px; overflow-wrap: anywhere; }

.cl { display: flex; flex-direction: column; gap: 8px; }
.cl__it { display: flex; gap: 12px; align-items: center; padding: 10px 12px; border-radius: 14px; border: 1px solid #e6edf5; border-left: 4px solid var(--k); }
.cl__ic { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; color: #fff; flex: none; background: linear-gradient(135deg, var(--k), color-mix(in srgb, var(--k) 55%, #0b2f55)); }
.cl__txt { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.cl__txt b { font-size: 13.5px; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cl__txt small { font-size: 12px; color: #64748b; }
.cl__m { display: inline-flex; gap: 5px; align-items: center; font-size: 12px; font-weight: 700; color: #475569; background: #f1f5f9; padding: 3px 9px; border-radius: 99px; white-space: nowrap; }

.hw-card { margin-top: 16px; overflow-x: auto; }
.hw { display: grid; grid-template-columns: repeat(var(--n), minmax(130px, 1fr)); gap: 10px; min-width: calc(var(--n) * 130px); }
.hw__d { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.hw__n { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #0b2f55; text-align: center; padding: 5px; border-radius: 10px; background: #f1f5f9; }
.hw__s { display: flex; flex-direction: column; gap: 1px; padding: 7px 9px; border-radius: 11px; background: color-mix(in srgb, var(--k) 10%, #fff); border-left: 3px solid var(--k); min-width: 0; }
.hw__s small { font-size: 11px; font-weight: 700; color: color-mix(in srgb, var(--k) 75%, #0b2f55); }
.hw__s b { font-size: 12.5px; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.hw__s span { font-size: 11px; color: #64748b; }
.hw__libre { font-size: 11.5px; color: #b6c2d0; text-align: center; padding: 8px 0; }
.empty { margin: 0; color: #94a3b8; font-size: 13px; }

@media (max-width: 980px) {
    .tg { grid-template-columns: 1fr; }
    .th__kpis { grid-template-columns: repeat(2, 1fr); width: 100%; }
}
@media (max-width: 560px) {
    .dl { grid-template-columns: 1fr; }
    .th__foto { width: 88px; height: 88px; }
}
</style>
