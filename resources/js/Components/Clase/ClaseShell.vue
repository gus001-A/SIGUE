<script setup>
/**
 * Pantalla única de la clase del docente: encabezado compacto (la clase y cambiar de clase) y una sola barra
 * de pestañas: Novedades, Calificaciones, Evaluación, Incidencias, Alumnos y Configuración.
 * Los reportes se abren en un modal desde los botones junto a "Cambiar de clase"
 * (color de la clase, puntos extra, temas y reportes).
 */
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { BgColorsOutlined, CheckOutlined, UndoOutlined } from '@ant-design/icons-vue';
import { COLORES_CLASE } from '@/lib/colorClase';
import {
    CheckSquareOutlined, BookOutlined, FileDoneOutlined, WarningOutlined, TeamOutlined, FilePdfOutlined,
    SwapOutlined, ClockCircleOutlined, CalendarOutlined, ReadOutlined, NotificationOutlined, AppstoreOutlined, TableOutlined, SettingOutlined, BarChartOutlined,
} from '@ant-design/icons-vue';
import { FileDoneOutlined as RCal, CalendarOutlined as RAnual, CheckSquareOutlined as RAsi, InboxOutlined as REnt, TrophyOutlined as RTop } from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ReporteModal from '@/Components/Clase/ReporteModal.vue';

const props = defineProps({
    course: { type: Object, required: true },
    section: { type: String, required: true },
    count: { type: Number, default: 0 },
    scroll: { type: Boolean, default: false },
    // Classroom ya muestra la materia y los datos en su banner: solo se dejan los botones
    compacto: { type: Boolean, default: false },
    // Pestaña activa dentro de Classroom (novedades | trabajo | calificaciones)
    view: { type: String, default: null },
    tabs: { type: Boolean, default: true },
    badges: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['view']);
const page = usePage();
const classes = computed(() => page.props.teaching?.classes ?? []);

const SECTIONS = [
    { key: 'asistencia', label: 'Pase de lista', icon: CheckSquareOutlined, c: '#2e9b43' },
    { key: 'classroom', label: 'Classroom', icon: BookOutlined, c: '#f39200' },
    { key: 'evaluacion', label: 'Evaluación', icon: FileDoneOutlined, c: '#7c4ddb' },
    { key: 'incidencias', label: 'Incidencias', icon: WarningOutlined, c: '#e3262b' },
    { key: 'alumnos', label: 'Alumnos', icon: TeamOutlined, c: '#14a39a' },
];
const current = computed(() => SECTIONS.find((s) => s.key === props.section) ?? SECTIONS[0]);
// En Classroom el encabezado toma el color que el docente eligió para la clase
const esClassroom = computed(() => props.section === 'classroom');
const color = computed(() => (esClassroom.value && props.course.color) || current.value.c);
const paleta = ref(false);
const propio = ref(props.course.color || '#1d7fc9');
function elegir(c) {
    paleta.value = false;
    router.post(route('docente.clase.color', props.course.id), { color: c }, { preserveScroll: true, preserveState: false });
}
/** Una sola barra para todo lo de la clase. */
const TABS = [
    { k: 'novedades', l: 'Novedades', i: NotificationOutlined, c: '#f39200', classroom: true },
    { k: 'calificaciones', l: 'Calificaciones', i: TableOutlined, c: '#2e9b43', classroom: true },
    { k: 'evaluacion', l: 'Evaluación', i: FileDoneOutlined, c: '#7c4ddb' },
    { k: 'incidencias', l: 'Incidencias', i: WarningOutlined, c: '#e3262b' },
    { k: 'alumnos', l: 'Alumnos', i: TeamOutlined, c: '#14a39a' },
    { k: 'configuracion', l: 'Configuración', i: SettingOutlined, c: '#5d6b82', classroom: true },
];
const activeTab = computed(() => (props.section === 'classroom' ? props.view : props.section));
function openTab(t) {
    if (t.classroom) {
        if (props.section === 'classroom' && props.view !== null) emit('view', t.k);
        else router.visit(route('docente.clase.classroom', { class: props.course.id, vista: t.k }));
    } else if (t.k !== props.section) {
        router.visit(route('docente.clase.' + t.k, props.course.id));
    }
}
// Reportes de la clase (se ven en un modal y se descargan en PDF o Excel)
const REPORTES = [
    { k: 'cal', l: 'Calificaciones', title: 'Calificaciones del periodo', desc: 'Cada trabajo, los criterios y la calificación del periodo por alumno', icon: RCal, color: '#7c4ddb', route: 'docente.reportes.calificaciones', period: true, xlsx: true },
    { k: 'anual', l: 'Concentrado', title: 'Concentrado de la materia', desc: 'La calificación de los periodos que elijas y el promedio final, solo de esta materia', icon: RAnual, color: '#1d7fc9', route: 'docente.reportes.anual', period: false, xlsx: true },
    { k: 'asi', l: 'Asistencia', title: 'Asistencia del periodo', desc: 'Asistencias, faltas, retardos y justificadas por alumno', icon: RAsi, color: '#2e9b43', route: 'docente.asistencia.reporte', period: true, xlsx: false },
    { k: 'ent', l: 'Entregas', title: 'Entregas del periodo', desc: 'Quién entregó, tarde o no entregó cada trabajo', icon: REnt, color: '#f39200', route: 'docente.reportes.entregas', period: true, xlsx: true },
    { k: 'top', l: 'Top', title: 'Top de alumnos', desc: 'Del alumno con mayor calificación al de menor en el periodo', icon: RTop, color: '#d4a90b', route: 'docente.reportes.top', period: true, xlsx: false, extra: { formato: 'pdf' } },
];
const rep = ref({ open: false, report: null });
const goSection = (k) => k !== props.section && router.visit(route('docente.clase.' + k, props.course.id));
const switchClass = (id) => router.visit(props.section === 'classroom' && props.view
    ? route('docente.clase.classroom', { class: id, vista: props.view }) : route('docente.clase.' + props.section, id));
</script>

<template>
    <AppLayout :title="`${current.label} · ${course.subject} ${course.group}`" :scroll="scroll">
        <!-- Encabezado compacto: la clase y el cambio de clase -->
        <section class="cs" :style="{ '--c': color }">
            <span class="cs__ic"><ReadOutlined /></span>
            <div class="cs__txt">
                <h1>{{ course.subject }} <span>Grupo {{ course.group }}</span></h1>
                <small><TeamOutlined /> {{ count }} alumnos · {{ course.school_year }}</small>
            </div>
            <div class="cs__reps">
                <span class="cs__reps-l">Reportes</span>
                <a-tooltip v-for="r in REPORTES" :key="r.k" :title="r.title">
                    <button type="button" class="cs__rep" :style="{ '--r': r.color }" @click="rep = { open: true, report: r }"><component :is="r.icon" /><span>{{ r.l }}</span></button>
                </a-tooltip>
            </div>
            <label v-if="classes.length > 1" class="cs__switch" title="Cambiar de clase">
                <span class="cs__switch-ic"><SwapOutlined /></span>
                <a-select :value="course.id" :options="classes" :bordered="false" :dropdown-match-select-width="false" class="cs__sel" @change="switchClass" />
            </label>
        </section>

        <nav v-if="tabs" class="ct">
            <button v-for="t in TABS" :key="t.k" type="button" :class="{ on: activeTab === t.k }" :style="{ '--t': t.c }" @click="openTab(t)">
                <span class="ct__ic"><component :is="t.i" /></span>
                <span class="ct__l">{{ t.l }}</span>
                <em v-if="badges[t.k]">{{ badges[t.k] }}</em>
            </button>
        </nav>

        <slot />
        <ReporteModal v-model:open="rep.open" :class-id="course.id" :report="rep.report" />
    </AppLayout>
</template>

<style scoped>
.cs {
    flex: none; display: flex; align-items: center; gap: 12px; padding: 7px 8px 7px 14px; margin-bottom: 10px; border-radius: 16px; position: relative; overflow: hidden;
    background: linear-gradient(115deg, #fff 0%, #fff 50%, color-mix(in srgb, var(--c) 10%, #fff) 100%); border: 1px solid color-mix(in srgb, var(--c) 18%, #e2e8f0);
    box-shadow: 0 12px 26px -22px rgba(11, 47, 85, .55);
}
.cs::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 5px; background: var(--c); }
.cs__ic { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; color: #fff; font-size: 20px; flex: none;
    background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 55%, #0b2f55)); box-shadow: 0 10px 20px -10px var(--c); }
.cs__txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.cs__txt small { font-size: 10.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--c); }
.cs__txt h1 { margin: 0; font-size: 19px; font-weight: 800; color: #0b2f55; line-height: 1.2; display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
.cs__txt h1 span { font-size: 13px; font-weight: 800; color: color-mix(in srgb, var(--c) 70%, #0b2f55); background: color-mix(in srgb, var(--c) 12%, #fff); padding: 2px 10px; border-radius: 99px; }
.cs__meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 12px; color: #64748b; margin-top: 2px; }
.cs__meta span { display: inline-flex; align-items: center; gap: 5px; }
.cs__acts { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.cs__switch { display: flex; align-items: center; gap: 2px; height: 46px; padding: 0 6px 0 6px; border-radius: 14px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer;
    transition: border-color .15s, box-shadow .15s; }
.cs__switch:hover { border-color: #1d7fc9; box-shadow: 0 8px 18px -14px rgba(29, 127, 201, .9); }
.cs__switch-ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; background: #eaf4fc; color: #1d7fc9; flex: none; }
.cs__sel { min-width: 170px; }
.cs__sel :deep(.ant-select-selection-item) { font-weight: 800; color: #0b2f55; }
button.cs__btn { cursor: pointer; font: inherit; }
.cs__btn { --b: #1d7fc9; display: inline-flex; align-items: center; gap: 10px; height: 46px; padding: 0 16px 0 7px; border-radius: 14px; border: 1px solid color-mix(in srgb, var(--b) 22%, #fff);
    background: color-mix(in srgb, var(--b) 7%, #fff); cursor: pointer; font-family: inherit; text-decoration: none; transition: transform .15s, box-shadow .15s, background .15s; }
.cs__btn:hover { transform: translateY(-2px); background: color-mix(in srgb, var(--b) 12%, #fff); box-shadow: 0 10px 20px -14px var(--b); }
.cs__btn.rojo { --b: #e3262b; }
.cs__btn.color { --b: var(--c); }
.cs__btn-ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 15px; flex: none;
    background: linear-gradient(135deg, var(--b), color-mix(in srgb, var(--b) 65%, #0b2f55)); }
.cs__btn-t { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.15; }
.cs__btn-t b { font-size: 13.5px; font-weight: 800; color: color-mix(in srgb, var(--b) 65%, #0b2f55); }
.cs__btn-t small { font-size: 11px; color: #64748b; font-weight: 600; }
.cs.compacto { justify-content: flex-end; padding: 0; background: none; border: 0; box-shadow: none; margin-bottom: 10px; }
.cs.compacto::before { display: none; }
.ct { flex: none; display: flex; gap: 6px; padding: 6px; margin-bottom: 12px; background: #fff; border: 1px solid #e1e8f0; border-radius: 18px; box-shadow: 0 8px 20px -18px rgba(10, 31, 68, .6); overflow-x: auto; scrollbar-width: none; }
.ct button { --t: #1d7fc9; flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 9px; border: 0; background: none; padding: 9px 14px; border-radius: 13px;
    font-family: inherit; font-size: 14px; font-weight: 700; color: #5d7085; cursor: pointer; transition: background .15s, color .15s; white-space: nowrap; }
.ct button:hover { background: color-mix(in srgb, var(--t) 7%, #fff); color: color-mix(in srgb, var(--t) 70%, #0b2f55); }
.ct__ic { width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; color: var(--t); background: color-mix(in srgb, var(--t) 12%, #fff); transition: all .15s; }
.ct button.on { background: color-mix(in srgb, var(--t) 10%, #fff); color: color-mix(in srgb, var(--t) 75%, #0b2f55); box-shadow: inset 0 -3px 0 var(--t); }
.ct button.on .ct__ic { background: linear-gradient(135deg, var(--t), color-mix(in srgb, var(--t) 65%, #0b2f55)); color: #fff; box-shadow: 0 8px 14px -8px var(--t); }
.ct em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: var(--t); padding: 1px 8px; border-radius: 99px; }
@media (max-width: 1100px) { .ct__l { font-size: 12.5px; } .ct button { padding: 8px 10px; gap: 6px; } }
@media (max-width: 1000px) {
    .cs { flex-wrap: wrap; }
    .cs__acts { width: 100%; }
    .cs__switch { flex: 1 1 220px; }
    .cs__sel { flex: 1; }
    .cs__btn { flex: 1 1 140px; }
}
.cs__ic { width: 34px !important; height: 34px !important; border-radius: 11px !important; font-size: 16px !important; }
.cs__txt { flex-direction: row !important; align-items: baseline; gap: 12px !important; flex-wrap: wrap; }
.cs__txt h1 { font-size: 17px !important; }
.cs__txt > small { font-size: 12px; color: #64748b; display: inline-flex; gap: 5px; align-items: center; text-transform: none; letter-spacing: 0; font-weight: 500; }
.cs__switch { height: 40px !important; }
.cs__reps { display: flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; border-radius: 14px; border: 1px solid #e2e8f0; background: #fff; height: 40px; }
.cs__reps-l { font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; margin-right: 4px; }
.cs__rep { --r: #1d7fc9; display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 10px; border-radius: 10px; border: 0; cursor: pointer; font-family: inherit;
    font-size: 12.5px; font-weight: 700; color: color-mix(in srgb, var(--r) 70%, #0b2f55); background: color-mix(in srgb, var(--r) 9%, #fff); transition: background .15s, transform .15s; }
.cs__rep:hover { background: color-mix(in srgb, var(--r) 17%, #fff); transform: translateY(-1px); }
.cs__rep .anticon { color: var(--r); }
@media (max-width: 1300px) { .cs__rep span { display: none; } }
</style>
<style>
.cs-pal .ant-popover-inner { border-radius: 16px; padding: 14px; }
.cs-pal .pal { width: 250px; display: flex; flex-direction: column; gap: 8px; }
.cs-pal .pal > b { font-size: 14px; color: #0b2f55; }
.cs-pal .pal > small { font-size: 12px; color: #64748b; margin-top: -6px; }
.cs-pal .pal__grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; }
.cs-pal .pal__c { aspect-ratio: 1; border-radius: 10px; border: 0; cursor: pointer; color: #fff; font-size: 14px; display: grid; place-items: center;
    box-shadow: inset 0 0 0 2px rgba(255, 255, 255, .35); transition: transform .12s; }
.cs-pal .pal__c:hover { transform: scale(1.12); }
.cs-pal .pal__propio { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 10px; background: #f4f7fb; cursor: pointer; }
.cs-pal .pal__propio input { width: 30px; height: 30px; border: 0; padding: 0; background: none; cursor: pointer; }
.cs-pal .pal__propio span { flex: 1; font-size: 13px; font-weight: 600; color: #334155; }
.cs-pal .pal__reset { font-size: 12.5px; font-weight: 600; display: inline-flex; gap: 6px; align-items: center; }
</style>
