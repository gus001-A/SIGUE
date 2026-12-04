<script setup>
/**
 * Calificaciones de la clase en una sola tabla:
 *  - Vista "Calificaciones y seguimiento": pase de lista de hoy, anotaciones, conducta, participación,
 *    puntos extra y las calificaciones de los trabajos del periodo.
 *  - Vista "Solo calificaciones": la tabla de calificaciones de siempre (GradebookTab).
 * Conducta, participación y puntos extra se guardan como anotaciones del periodo actual.
 */
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    TeamOutlined, FileExcelOutlined, FilePdfOutlined, UnorderedListOutlined, AppstoreOutlined, CheckCircleFilled, ClockCircleOutlined,
    CloseCircleFilled, SafetyCertificateFilled, SmileOutlined, MehOutlined, FrownOutlined, TrophyFilled, MoreOutlined, BarChartOutlined,
    FileTextOutlined, FilePdfFilled, HistoryOutlined, InfoCircleOutlined, CommentOutlined, DownOutlined, UpOutlined,
    SafetyCertificateOutlined, MinusCircleOutlined,
} from '@ant-design/icons-vue';
import GradebookTab from '@/Components/Classroom/GradebookTab.vue';
import NoteModal from '@/Components/Clase/NoteModal.vue';
import { message } from '@/lib/notify';

const props = defineProps({
    course: Object, students: Array, gradebook: Object, classId: Number,
    periods: { type: Array, default: () => [] }, periodId: { type: [Number, null], default: null },
    seguimiento: { type: Object, default: () => ({ today: {}, attendance: {}, summary: {}, conducts: [] }) },
});

const VKEY = 'sg-calif-vista';
const vista = ref((() => { try { return localStorage.getItem(VKEY) || 'seguimiento'; } catch (e) { return 'seguimiento'; } })());
watch(vista, (v) => { try { localStorage.setItem(VKEY, v); } catch (e) { /* sin almacenamiento */ } });
const periodo = ref(props.periodId ?? props.periods[0]?.value ?? null);
const actual = computed(() => periodo.value === props.periodId);
/** Puntos extra: activos en la clase y en el periodo (se configuran en Configuración). */
const extraEn = (id) => props.course.extra_points && !(props.course.extra_points_off ?? []).includes(id);
const conExtra = computed(() => extraEn(periodo.value));
const exportar = (formato) => route('docente.reportes.calificaciones', { class: props.classId, periodo: periodo.value, formato });

// ---- Seguimiento por alumno (copia local para editar sin recargar) ----
const summ = reactive(JSON.parse(JSON.stringify(props.seguimiento.summary ?? {})));
watch(() => props.seguimiento.summary, (v) => Object.assign(summ, JSON.parse(JSON.stringify(v ?? {}))));
const sOf = (id) => summ[periodo.value]?.[id] ?? {};
const partDraft = reactive({});
watch([periodo, () => props.students], () => { for (const s of props.students) partDraft[s.id] = sOf(s.id).participation ?? null; }, { immediate: true });

const CONDUCT = {
    excelente: { l: 'Excelente', c: '#2e9b43', bg: '#e3f6e8', i: SmileOutlined }, buena: { l: 'Buena', c: '#1d6fd1', bg: '#e6f0fd', i: SmileOutlined },
    regular: { l: 'Regular', c: '#e08600', bg: '#fff3dd', i: MehOutlined }, necesita_mejorar: { l: 'Necesita mejorar', c: '#e3262b', bg: '#fde6e6', i: FrownOutlined },
};
const ATT = [
    { value: 'presente', label: 'Asistió', c: '#1f9a45', bg: '#e3f6e8', i: CheckCircleFilled },
    { value: 'retardo', label: 'Retardo', c: '#e08600', bg: '#fff1d6', i: ClockCircleOutlined },
    { value: 'falta', label: 'Falta', c: '#e3262b', bg: '#fde6e6', i: CloseCircleFilled },
    { value: 'justificada', label: 'Justificada', c: '#1d6fd1', bg: '#e6f0fd', i: SafetyCertificateFilled },
];
const attOf = (v) => ATT.find((a) => a.value === v);
const partColor = (v) => (v == null ? '#94a3b8' : v >= 9.5 ? '#1f9a45' : v >= 8 ? '#1d6fd1' : v >= 7 ? '#e08600' : '#e3262b');
/** "PROYECTO INTEGRADOR · ESPAÑOL" → "Proyecto" (como en los encabezados de la imagen). */
const colName = (t = '') => { const w = t.split('·')[0].trim().split(/\s+/)[0] ?? ''; return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase(); };

const today = computed(() => props.seguimiento.today ?? {});
const listaBloqueada = computed(() => !today.value.has_class || today.value.not_started);
const listaAviso = computed(() => (!today.value.has_class ? 'Hoy no hay clase de esta materia' : today.value.not_started ? `La clase empieza a las ${today.value.starts_at}` : ''));
function setAttendance(s, status) {
    router.post(route('docente.asistencia.store', props.classId), { date: today.value.date, session: 1, rows: [{ student_id: s.id, status }] },
        { preserveScroll: true, preserveState: true });
}

/** Guarda conducta, participación o puntos extra como anotación del periodo actual. */
async function quick(s, payload) {
    if (!actual.value) { message.info('Solo se registra en el periodo actual.'); return; }
    try {
        const { data } = await axios.post(route('docente.anotaciones.store', props.classId), { student_id: s.id, ...payload }, { headers: { Accept: 'application/json' } });
        summ[periodo.value] ??= {};
        summ[periodo.value][s.id] = data.summary ?? sOf(s.id);
        partDraft[s.id] = summ[periodo.value][s.id].participation ?? null;
    } catch (e) {
        message.error(e.response?.data?.message || 'No se pudo guardar.');
        partDraft[s.id] = sOf(s.id).participation ?? null;
    }
}
const setConduct = (s, v) => v && quick(s, { type: 'conducta', conduct: v });
function savePart(s) {
    const v = partDraft[s.id];
    if (v === null || v === '' || Number(v) === Number(sOf(s.id).participation)) return;
    quick(s, { type: 'participacion', participation: v });
}
const extra = (s, d) => quick(s, { type: 'reconocimiento', extra_points: d });

// ---- Calificaciones de los trabajos del periodo ----
const columns = computed(() => (props.gradebook.columns ?? []).filter((c) => !c.period_id || c.period_id === periodo.value).slice(0, 6));
const cellOf = (s, c) => props.gradebook.cells?.[s.id]?.[c.id] ?? {};
const on10 = (s, c) => { const v = cellOf(s, c).score; return v == null ? null : (Number(v) / Number(c.max_score)) * 10; };
const fmt = (n) => (n == null ? '—' : Number(n).toLocaleString('es-MX', { minimumFractionDigits: 1, maximumFractionDigits: 1 }));
const overall = (s) => {
    let got = 0, max = 0;
    for (const c of columns.value) { const v = cellOf(s, c).score; if (v != null) { got += Number(v); max += Number(c.max_score); } }
    return max ? (got / max) * 10 : null;
};
const groupAvg = computed(() => { const v = props.students.map(overall).filter((x) => x != null); return v.length ? v.reduce((a, b) => a + b, 0) / v.length : null; });

// ---- Anotaciones ----
const note = reactive({ open: false, student: null });
const openNote = (s) => Object.assign(note, { open: true, student: s });
function onSaved({ student, summary }) {
    if (student && summary !== undefined) {
        summ[props.periodId] ??= {};
        summ[props.periodId][student.id] = summary ?? {};
        partDraft[student.id] = summ[periodo.value]?.[student.id]?.participation ?? null;
    }
}
const initials = (n = '') => n.replace(/,/g, ' ').split(/\s+/).filter(Boolean).slice(0, 2).map((x) => x[0]).join('');
const AV = ['#7c9cf5', '#a78bfa', '#c084fc', '#60a5fa', '#818cf8'];
</script>

<template>
    <div class="sq">
        <header class="sq__bar">
            <h3><TeamOutlined /> Lista de alumnos</h3>
            <a-select v-model:value="periodo" :options="periods" class="sq__per" />
            <a :href="exportar('excel')" download class="sq__exp xl"><FileExcelOutlined /> Excel</a>
            <a :href="exportar('pdf')" download class="sq__exp pdf"><FilePdfOutlined /> PDF</a>
            <span class="sq__sp" />
            <span class="sq__vl">Vista:</span>
            <div class="sq__vista">
                <button type="button" :class="{ on: vista === 'seguimiento' }" @click="vista = 'seguimiento'"><UnorderedListOutlined /> Calificaciones y seguimiento</button>
                <button type="button" :class="{ on: vista === 'calif' }" @click="vista = 'calif'"><AppstoreOutlined /> Solo calificaciones</button>
            </div>
        </header>

        <GradebookTab v-if="vista === 'calif'" :students="students" :gradebook="gradebook" :class-id="classId" :periods="periods" :period-id="periodId" />

        <template v-else>
            <p v-if="!actual" class="sq__note"><InfoCircleOutlined /> Estás viendo un periodo anterior: conducta, participación y puntos extra se registran solo en el periodo actual.</p>
            <div class="sq__wrap">
                <table class="sq__t">
                    <thead>
                        <tr>
                            <th rowspan="2" class="c-n">#</th>
                            <th rowspan="2" class="c-al">Alumno</th>
                            <th rowspan="2" class="c-at">
                                <a-tooltip title="Abrir el pase de lista completo">
                                    <button type="button" class="thb" @click="router.visit(route('docente.clase.asistencia', classId))">
                                        <b>Pase de lista</b><small>Hoy, {{ today.label }} <DownOutlined /></small>
                                    </button>
                                </a-tooltip>
                            </th>
                            <th rowspan="2" class="c-an"><span class="thi"><FileTextOutlined class="ic-b" /> Anotaciones</span></th>
                            <th rowspan="2" class="c-co"><span class="thi"><SafetyCertificateOutlined class="ic-b" /> Conducta</span></th>
                            <th rowspan="2" class="c-pa"><span class="th2"><b><TeamOutlined class="ic-b" /> Participación</b><small>(10)</small></span></th>
                            <th v-if="conExtra" rowspan="2" class="c-ex"><span class="thi"><TrophyFilled class="ic-g" /> <span class="th2"><b>Puntos</b><b>extra</b></span></span></th>
                            <th :colspan="Math.max(columns.length, 1)" class="c-cal top">Calificaciones</th>
                            <th rowspan="2" class="c-m" />
                        </tr>
                        <tr>
                            <th v-for="c in columns" :key="c.id" class="c-cal sub" :title="c.title"><span>{{ colName(c.title) }}</span><small>({{ c.max_score }})</small></th>
                            <th v-if="!columns.length" class="c-cal sub"><small>Sin trabajos en el periodo</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(s, i) in students" :key="s.id">
                            <td class="c-n">{{ i + 1 }}</td>
                            <td class="c-al">
                                <span class="av" :style="{ background: AV[i % AV.length] }"><img v-if="s.photo_url" :src="s.photo_url" alt="" /><template v-else>{{ initials(s.list_name) }}</template></span>
                                <b>{{ s.list_name }}</b>
                            </td>
                            <td class="c-at">
                                <a-tooltip :title="listaAviso">
                                    <a-dropdown :trigger="['click']" :disabled="listaBloqueada">
                                        <button type="button" class="pill" :class="{ off: listaBloqueada }"
                                            :style="attOf(seguimiento.attendance?.[s.id]) ? { '--k': attOf(seguimiento.attendance[s.id]).c, '--bg': attOf(seguimiento.attendance[s.id]).bg } : null">
                                            <template v-if="attOf(seguimiento.attendance?.[s.id])">
                                                <component :is="attOf(seguimiento.attendance[s.id]).i" class="pill__ic" /><span>{{ attOf(seguimiento.attendance[s.id]).label }}</span>
                                            </template>
                                            <template v-else><MinusCircleOutlined class="pill__ic" /><span>Pendiente</span></template>
                                            <DownOutlined class="pill__dd" />
                                        </button>
                                        <template #overlay>
                                            <a-menu @click="({ key }) => setAttendance(s, key)">
                                                <a-menu-item v-for="a in ATT" :key="a.value"><span class="opt" :style="{ color: a.c }"><component :is="a.i" /> {{ a.label }}</span></a-menu-item>
                                            </a-menu>
                                        </template>
                                    </a-dropdown>
                                </a-tooltip>
                            </td>
                            <td class="c-an">
                                <a-tooltip title="Registro de anotaciones">
                                    <button type="button" class="an" @click="openNote(s)"><CommentOutlined /><i v-if="sOf(s.id).count">{{ sOf(s.id).count }}</i></button>
                                </a-tooltip>
                            </td>
                            <td class="c-co">
                                <a-dropdown :trigger="['click']" :disabled="!actual">
                                    <button type="button" class="pill cond" :class="{ off: !actual }"
                                        :style="CONDUCT[sOf(s.id).conduct] ? { '--k': CONDUCT[sOf(s.id).conduct].c, '--bg': CONDUCT[sOf(s.id).conduct].bg } : null">
                                        <template v-if="CONDUCT[sOf(s.id).conduct]">
                                            <component :is="CONDUCT[sOf(s.id).conduct].i" class="pill__ic" /><span>{{ CONDUCT[sOf(s.id).conduct].l }}</span>
                                        </template>
                                        <template v-else><MinusCircleOutlined class="pill__ic" /><span>Sin registro</span></template>
                                        <DownOutlined class="pill__dd" />
                                    </button>
                                    <template #overlay>
                                        <a-menu @click="({ key }) => setConduct(s, key)">
                                            <a-menu-item v-for="(c, k) in CONDUCT" :key="k"><span class="opt" :style="{ color: c.c }"><component :is="c.i" /> {{ c.l }}</span></a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </td>
                            <td class="c-pa">
                                <a-input-number v-model:value="partDraft[s.id]" :min="0" :max="10" :step="0.5" :precision="1" :controls="false" :disabled="!actual" placeholder="—"
                                    class="part" :style="{ '--k': partColor(partDraft[s.id]) }" @blur="savePart(s)" @press-enter="savePart(s)" />
                            </td>
                            <td v-if="conExtra" class="c-ex">
                                <span class="ex">
                                    <b>{{ (sOf(s.id).extra ?? 0) > 0 ? '+ ' : '' }}{{ sOf(s.id).extra ?? 0 }}</b>
                                    <span class="ex__b">
                                        <button type="button" :disabled="!actual" title="Sumar un punto" @click="extra(s, 1)"><UpOutlined /></button>
                                        <button type="button" :disabled="!actual || !(sOf(s.id).extra > 0)" title="Quitar un punto" @click="extra(s, -1)"><DownOutlined /></button>
                                    </span>
                                </span>
                            </td>
                            <td v-for="c in columns" :key="c.id" class="c-cal num" :class="{ miss: cellOf(s, c).missing && on10(s, c) == null }">
                                {{ on10(s, c) == null ? (cellOf(s, c).submitted ? 'Entregada' : cellOf(s, c).missing ? 'Sin entregar' : '—') : fmt(on10(s, c)) }}
                            </td>
                            <td v-if="!columns.length" class="c-cal num">—</td>
                            <td class="c-m">
                                <a-dropdown :trigger="['click']" placement="bottomRight">
                                    <button type="button" class="more"><MoreOutlined :rotate="90" /></button>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="n" @click="openNote(s)"><HistoryOutlined /> Anotaciones e historial</a-menu-item>
                                            <a-menu-item key="r"><a :href="route('docente.reportes.alumno', [classId, s.id])" download><FilePdfFilled style="color: #e3262b" /> Reporte del alumno (PDF)</a></a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <footer class="sq__f">
                <span v-for="a in ATT.slice(0, 3)" :key="a.value" class="lg"><component :is="a.i" :style="{ color: a.c }" /> {{ a.label }}</span>
                <span class="sq__sp" />
                <span class="avg"><BarChartOutlined /> Promedio del grupo: <b>{{ fmt(groupAvg) }}</b></span>
                <span class="sq__sp" />
                <a-button size="large" class="gen" @click="openNote(null)"><FileTextOutlined /> Agregar anotación general</a-button>
            </footer>
        </template>

        <NoteModal v-model:open="note.open" :class-id="classId" :course="course" :student="note.student" :conducts="seguimiento.conducts" :extra-points="extraEn(periodId)" @saved="onSaved" />
    </div>
</template>

<style scoped>
.sq { background: #fff; border: 1px solid #e3e9f2; border-radius: 22px; padding: 16px 18px; display: flex; flex-direction: column; gap: 14px; box-shadow: 0 14px 30px -26px rgba(11, 47, 85, .5); }
.sq__bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.sq__bar h3 { margin: 0 10px 0 0; font-size: 19px; font-weight: 800; color: #0b2f55; display: inline-flex; gap: 10px; align-items: center; }
.sq__bar h3 .anticon { color: #1d6fd1; font-size: 20px; }
.sq__per { width: 150px; }
.sq__per :deep(.ant-select-selector) { height: 38px !important; border-radius: 11px !important; font-weight: 700; align-items: center; }
.sq__exp { display: inline-flex; align-items: center; gap: 7px; height: 38px; padding: 0 16px; border-radius: 11px; color: #fff; font-weight: 700; font-size: 14px; }
.sq__exp.xl { background: linear-gradient(135deg, #22a35a, #158a47); }
.sq__exp.pdf { background: linear-gradient(135deg, #f0403f, #d52027); }
.sq__exp:hover { color: #fff; filter: brightness(1.06); }
.sq__sp { flex: 1; }
.sq__vl { font-size: 13.5px; color: #334155; }
.sq__vista { display: inline-flex; gap: 6px; padding: 3px; border: 1px solid #e2e8f0; border-radius: 13px; }
.sq__vista button { display: inline-flex; gap: 7px; align-items: center; height: 34px; padding: 0 12px; border-radius: 10px; border: 1px solid transparent; background: #fff; font-family: inherit;
    font-size: 13px; font-weight: 600; color: #334155; cursor: pointer; }
.sq__vista button.on { border-color: #3b82f6; background: #edf4ff; color: #0b2f55; font-weight: 800; }
.sq__vista button.on .anticon { color: #1d6fd1; }
.sq__note { margin: 0; padding: 8px 12px; border-radius: 10px; background: #fff8ec; color: #8a5300; font-size: 13px; display: flex; gap: 8px; align-items: center; }
.sq__wrap { overflow-x: auto; border: 1px solid #e6ecf4; border-radius: 18px; }
.sq__t { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; min-width: 1100px; }
.sq__t th { background: #f6f8fc; color: #0b2f55; font-weight: 800; padding: 10px 8px; text-align: center; border-bottom: 1px solid #e6ecf4; border-right: 1px solid #edf1f6; white-space: nowrap; font-size: 13.5px; }
.sq__t th.c-al { text-align: left; padding-left: 14px; }
.sq__t th.c-cal { background: #eeeafc; color: #2d2370; }
.sq__t th.c-cal.top { font-size: 14.5px; }
.sq__t th.sub { font-size: 12px; font-weight: 600; color: #3b3473; padding: 6px 8px; min-width: 82px; }
.sq__t th.sub span { display: block; }
.sq__t th.sub small { color: #6b6496; }
.thb { border: 0; background: none; font-family: inherit; cursor: pointer; display: inline-flex; flex-direction: column; align-items: center; line-height: 1.25; color: #0b2f55; padding: 0; }
.thb b { font-size: 14px; font-weight: 800; }
.thb small { font-size: 12.5px; font-weight: 500; color: #475569; display: inline-flex; gap: 6px; align-items: center; }
.thb small .anticon { font-size: 9px; }
.th2 { display: inline-flex; flex-direction: column; line-height: 1.2; align-items: center; }
.th2 small { font-weight: 500; color: #64748b; }
.thi { display: inline-flex; gap: 7px; align-items: center; }
.ic-b { color: #1d6fd1; font-size: 15px; }
.ic-g { color: #f2a900; font-size: 18px; }
.sq__t td { padding: 5px 8px; border-bottom: 1px solid #eef2f7; border-right: 1px solid #f2f5f9; text-align: center; vertical-align: middle; height: 46px; }
.sq__t tbody tr:last-child td { border-bottom: 0; }
.sq__t tbody tr:hover td { background: #fafcff; }
.c-n { width: 40px; color: #334155; font-weight: 600; font-size: 13.5px; }
.c-al { text-align: left !important; white-space: nowrap; padding-left: 14px !important; }
.c-al b { font-size: 12.5px; font-weight: 700; color: #1e293b; margin-left: 10px; letter-spacing: .01em; }
.av { width: 30px; height: 30px; border-radius: 50%; overflow: hidden; display: inline-grid; place-items: center; color: #fff; font-size: 11px; font-weight: 800; vertical-align: middle; }
.av img { width: 100%; height: 100%; object-fit: cover; }
/* Píldoras de pase de lista y conducta */
.pill { --k: #94a3b8; --bg: #f3f5f8; display: inline-flex; align-items: center; gap: 8px; width: 138px; height: 34px; padding: 0 12px 0 8px; border-radius: 99px; border: 0;
    background: var(--bg); color: var(--k); font-family: inherit; font-size: 13.5px; font-weight: 800; cursor: pointer; transition: filter .15s, box-shadow .15s; }
.pill > span:not(.anticon) { flex: 1; text-align: left; color: color-mix(in srgb, var(--k) 70%, #0b2f55); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pill:hover:not(.off) { filter: brightness(.97); box-shadow: 0 0 0 2px color-mix(in srgb, var(--k) 25%, #fff); }
.pill.off { cursor: default; opacity: .75; }
.pill__ic { font-size: 19px; color: var(--k); }
.pill__dd { font-size: 10px; color: color-mix(in srgb, var(--k) 70%, #0b2f55); }
.pill.cond { width: 172px; font-size: 12.5px; }
.pill.cond .pill__ic { font-size: 17px; }
.opt { display: inline-flex; gap: 8px; align-items: center; font-weight: 700; }
.an { position: relative; width: 36px; height: 32px; border-radius: 10px; border: 0; background: none; color: #1d4ed8; cursor: pointer; font-size: 19px; }
.an:hover { background: #eef4ff; }
.an i { position: absolute; top: -2px; right: -3px; min-width: 16px; height: 16px; padding: 0 4px; border-radius: 8px; background: #7c4ddb; color: #fff; font-size: 10px; font-style: normal; font-weight: 700; display: grid; place-items: center; }
.part { width: 92px; height: 32px; border-radius: 9px !important; background: color-mix(in srgb, var(--k) 12%, #fff) !important; border: 1px solid color-mix(in srgb, var(--k) 45%, #fff) !important; box-shadow: none !important; }
.part :deep(.ant-input-number-input) { height: 30px; text-align: center; font-weight: 800; font-size: 15px; color: color-mix(in srgb, var(--k) 85%, #0b2f55); }
.ex { display: inline-flex; align-items: center; justify-content: space-between; gap: 6px; width: 72px; height: 32px; border: 1px solid #d5dde8; border-radius: 9px; padding: 0 4px 0 10px; background: #fff; }
.ex b { font-size: 14px; font-weight: 700; color: #0b2f55; white-space: nowrap; }
.ex__b { display: flex; flex-direction: column; }
.ex__b button { border: 0; background: none; height: 13px; font-size: 9px; color: #334155; cursor: pointer; line-height: 1; padding: 0 3px; }
.ex__b button:disabled { color: #cbd5e1; cursor: default; }
.num { font-weight: 600; color: #1e293b; font-size: 13.5px; }
.num.miss { color: #e3262b; font-size: 11.5px; font-weight: 600; }
.more { border: 0; background: none; width: 30px; height: 30px; border-radius: 8px; font-size: 18px; color: #1e293b; cursor: pointer; }
.more:hover { background: #f1f5f9; }
.sq__f { display: flex; align-items: center; gap: 22px; flex-wrap: wrap; padding: 4px 6px 2px; }
.lg { display: inline-flex; gap: 8px; align-items: center; font-size: 14px; color: #1e293b; }
.lg .anticon { font-size: 22px; }
.avg { display: inline-flex; gap: 10px; align-items: center; padding: 9px 26px; border-radius: 12px; background: #ede9fb; color: #2d2370; font-size: 14px; font-weight: 700; }
.avg .anticon { color: #4c3fb0; font-size: 18px; }
.avg b { font-size: 21px; font-weight: 800; color: #2d2370; }
.gen { height: 44px !important; border-radius: 14px !important; border: 1.5px solid #1d4ed8 !important; color: #1d4ed8 !important; font-weight: 700; padding: 0 22px !important; }
</style>
