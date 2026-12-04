<script setup>
/**
 * Desglose de la calificación de una materia en un periodo (web y app):
 *  - Calificación del periodo (final publicada o parcial) y cómo se forma (barra por criterio).
 *  - Cada criterio: peso, calificación sobre 10, puntos que aporta y lo que lo compone
 *    (tareas y exámenes con su calificación, o la asistencia).
 *  - Actividades del periodo que no cuentan para la calificación.
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, CheckCircleFilled, ClockCircleOutlined, CloseCircleFilled,
    InboxOutlined, CalendarOutlined, EditOutlined, InfoCircleOutlined, TrophyOutlined, RightOutlined,
} from '@ant-design/icons-vue';
import { num, gradeColor } from '@/lib/format';

const props = defineProps({
    period: { type: Object, required: true },
    passing: { type: Number, default: 6 },
    app: { type: Boolean, default: false },
    taskRoute: { type: String, default: null }, // ruta para abrir una tarea (portal.tarea / app.tarea)
});

const PALETTE = ['#1d7fc9', '#7c4ddb', '#f39200', '#12a4a0', '#e0457b', '#2e9b43', '#e8533b', '#3f51b5'];
const TYPE_ICON = { tarea: FileTextOutlined, proyecto: ProjectOutlined, actividad: ExperimentOutlined, examen: FormOutlined };
const STATUS = {
    calificada: { t: 'Calificada', c: '#2e9b43', icon: CheckCircleFilled },
    entregada: { t: 'Entregada · por calificar', c: '#1d7fc9', icon: ClockCircleOutlined },
    pendiente: { t: 'Pendiente · cuenta 0 por ahora', c: '#f39200', icon: ClockCircleOutlined },
    no_entregada: { t: 'No entregada · cuenta 0', c: '#e3262b', icon: CloseCircleFilled },
};
const SOURCE_ICON = { tareas: FileTextOutlined, asistencia: CalendarOutlined, manual: EditOutlined };

const p = computed(() => props.period);
const grade = computed(() => p.value.final ?? p.value.computed);
const tone = computed(() => (grade.value != null ? gradeColor(grade.value, props.passing) : '#94a3b8'));
const label = computed(() => (p.value.final != null ? 'Calificación final publicada' : p.value.computed != null ? 'Parcial · cálculo preliminar' : 'Aún sin calificación'));
const crit = computed(() => p.value.criteria.map((c, i) => ({ ...c, color: PALETTE[i % PALETTE.length] })));
const tw = computed(() => p.value.total_weight || crit.value.reduce((t, c) => t + c.weight, 0) || 1);
const attPct = (a) => (a?.total ? Math.round(((a.presente + a.justificada + a.retardo * 0.5) / a.total) * 100) : null);
const open = (it) => { if (props.taskRoute) router.visit(route(props.taskRoute, it.id)); };
</script>

<template>
    <div class="gb" :class="{ app }">
        <!-- Calificación del periodo -->
        <section class="gb__sum" :style="{ '--t': tone }">
            <div class="gb__ring" :style="{ '--v': (grade ?? 0) * 10 }"><div><b>{{ grade != null ? num(grade, 1) : '—' }}</b><small>de 10</small></div></div>
            <div class="gb__st">
                <span class="gb__tag" :class="{ fin: period.final != null }"><TrophyOutlined /> {{ label }}</span>
                <p v-if="period.final != null && period.computed != null && Math.abs(period.final - period.computed) >= .05" class="gb__hint">
                    Cálculo con lo capturado: {{ num(period.computed, 2) }}. Tu docente publicó {{ num(period.final, 1) }}.
                </p>
                <p v-else-if="period.final == null && period.computed != null" class="gb__hint">Puede cambiar mientras tu docente siga capturando calificaciones.</p>
                <p v-if="grade != null" class="gb__pass" :class="{ bad: grade < passing }">{{ grade >= passing ? 'Aprobatoria' : 'Por debajo de la mínima' }} · mínima {{ passing }}</p>
            </div>
            <!-- Cómo se forma -->
            <div v-if="crit.length" class="gb__mix">
                <small>Cómo se forma tu calificación</small>
                <div class="gb__stack">
                    <i v-for="c in crit" :key="c.id" :style="{ width: (c.weight / tw) * 100 + '%', background: c.color }" :title="`${c.name}: ${c.weight}%`">
                        <span v-if="c.weight / tw >= .12">{{ Math.round((c.weight / tw) * 100) }}%</span>
                    </i>
                </div>
                <div class="gb__legend"><span v-for="c in crit" :key="c.id"><i :style="{ background: c.color }" />{{ c.name }}</span></div>
            </div>
        </section>

        <div v-if="!crit.length" class="gb__empty"><InfoCircleOutlined /> Tu docente aún no define cómo se evalúa este periodo.</div>

        <!-- Criterios -->
        <section v-for="c in crit" :key="c.id" class="gc" :style="{ '--c': c.color, '--g': c.score != null ? gradeColor(c.score, passing) : '#94a3b8' }">
            <header class="gc__h">
                <span class="gc__ic"><component :is="SOURCE_ICON[c.source] ?? EditOutlined" /></span>
                <div class="gc__t"><b>{{ c.name }}</b><small>{{ c.source_label }}</small></div>
                <span class="gc__w">{{ c.weight }}%</span>
            </header>
            <div class="gc__score">
                <div class="gc__bar"><i :style="{ width: (c.score ?? 0) * 10 + '%' }" /></div>
                <b>{{ c.score != null ? num(c.score, 1) : '—' }}<small>/10</small></b>
            </div>
            <p class="gc__contrib">
                <template v-if="c.contribution != null">Aporta <b>{{ num(c.contribution, 2) }}</b> de {{ num((c.weight / tw) * 10, 2) }} puntos posibles</template>
                <template v-else>Sin calificación todavía</template>
            </p>

            <!-- Tareas y exámenes del criterio -->
            <ul v-if="c.source === 'tareas' || c.source === 'examenes'" class="gc__items">
                <li v-if="!c.items.length" class="none"><InboxOutlined /> Aún no hay actividades en este criterio.</li>
                <li v-for="it in c.items" :key="it.id" :class="{ link: taskRoute }" @click="open(it)">
                    <span class="gi__ic" :class="`is-${it.type}`"><component :is="TYPE_ICON[it.type] ?? FileTextOutlined" /></span>
                    <span class="gi__t"><b>{{ it.title }}</b><small :style="{ color: STATUS[it.status].c }"><component :is="STATUS[it.status].icon" /> {{ STATUS[it.status].t }}<template v-if="it.due"> · {{ it.due }}</template></small></span>
                    <span class="gi__s" :style="{ '--s': it.on10 != null ? gradeColor(it.on10, passing) : '#94a3b8' }">
                        <b>{{ it.score != null ? num(it.score, 1) : it.status === 'no_entregada' ? '0' : '—' }}<small>/{{ num(it.max_score) }}</small></b>
                        <em v-if="it.on10 != null && Number(it.max_score) !== 10">{{ num(it.on10, 1) }}/10</em>
                    </span>
                    <RightOutlined v-if="taskRoute" class="gi__go" />
                </li>
                <li v-if="c.items.length" class="gc__note">Se promedian todas las actividades publicadas del criterio; mientras una no tenga calificación cuenta 0.</li>
            </ul>

            <!-- Asistencia -->
            <div v-else-if="c.source === 'asistencia'" class="gc__att">
                <span class="a ok"><b>{{ c.attendance?.presente ?? 0 }}</b>Asistencias</span>
                <span class="a late"><b>{{ c.attendance?.retardo ?? 0 }}</b>Retardos</span>
                <span class="a just"><b>{{ c.attendance?.justificada ?? 0 }}</b>Justificadas</span>
                <span class="a bad"><b>{{ c.attendance?.falta ?? 0 }}</b>Faltas</span>
                <p class="gc__note">{{ attPct(c.attendance) != null ? `${attPct(c.attendance)}% de asistencia en ${c.attendance.total} clases.` : 'Aún no hay pase de lista en este periodo.' }} Un retardo cuenta como media asistencia.</p>
            </div>
            <p v-else class="gc__note">Calificación capturada directamente por tu docente.</p>
        </section>

        <!-- Lo que no cuenta -->
        <section v-if="period.unlinked?.length" class="gc other">
            <header class="gc__h">
                <span class="gc__ic"><InfoCircleOutlined /></span>
                <div class="gc__t"><b>Otras actividades del periodo</b><small>No cuentan para la calificación</small></div>
            </header>
            <ul class="gc__items">
                <li v-for="it in period.unlinked" :key="it.id" :class="{ link: taskRoute }" @click="open(it)">
                    <span class="gi__ic" :class="`is-${it.type}`"><component :is="TYPE_ICON[it.type] ?? FileTextOutlined" /></span>
                    <span class="gi__t"><b>{{ it.title }}</b><small :style="{ color: STATUS[it.status].c }">{{ STATUS[it.status].t.split(' · cuenta')[0] }}</small></span>
                    <span class="gi__s"><b>{{ it.score != null ? num(it.score, 1) : '—' }}<small>/{{ num(it.max_score) }}</small></b></span>
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.gb { display: flex; flex-direction: column; gap: 14px; }
.gb__sum { display: grid; grid-template-columns: auto 1fr; gap: 14px 20px; align-items: center; padding: 18px 20px; border-radius: 20px; background: #fff;
    border: 1px solid color-mix(in srgb, var(--t) 22%, #fff); box-shadow: 0 14px 30px -24px color-mix(in srgb, var(--t) 80%, transparent);
    background-image: linear-gradient(120deg, color-mix(in srgb, var(--t) 10%, #fff), #fff 55%); }
.gb__ring { width: 112px; height: 112px; border-radius: 50%; padding: 9px; background: conic-gradient(var(--t) calc(var(--v) * 1%), #eef0f5 0); }
.gb__ring > div { width: 100%; height: 100%; border-radius: 50%; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.gb__ring b { font-size: 30px; font-weight: 800; color: var(--t); line-height: 1; }
.gb__ring small { font-size: 11.5px; font-weight: 700; color: #64748b; }
.gb__st { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.gb__tag { align-self: flex-start; display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 800; padding: 5px 12px; border-radius: 99px; background: #fff3dc; color: #a35600; }
.gb__tag.fin { background: #e3f5e8; color: #1f7a34; }
.gb__hint { margin: 0; font-size: 12.5px; color: #64748b; }
.gb__pass { margin: 0; font-size: 13px; font-weight: 700; color: #1f7a34; }
.gb__pass.bad { color: #c81e24; }
.gb__mix { grid-column: 1 / -1; display: flex; flex-direction: column; gap: 8px; }
.gb__mix > small { font-size: 11.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #64748b; }
.gb__stack { display: flex; height: 26px; border-radius: 10px; overflow: hidden; gap: 2px; }
.gb__stack i { display: grid; place-items: center; min-width: 4px; }
.gb__stack span { font-size: 11px; font-weight: 800; color: #fff; font-style: normal; }
.gb__legend { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12px; color: #475569; font-weight: 600; }
.gb__legend span { display: inline-flex; gap: 6px; align-items: center; }
.gb__legend i { width: 10px; height: 10px; border-radius: 3px; }
.gb__empty { padding: 22px; border-radius: 16px; background: #fff; border: 1px dashed #cbd5e1; color: #64748b; text-align: center; font-weight: 600; display: flex; gap: 8px; justify-content: center; align-items: center; }

.gc { background: #fff; border-radius: 18px; padding: 16px 18px; border: 1px solid #e8edf4; border-left: 5px solid var(--c); display: flex; flex-direction: column; gap: 10px;
    box-shadow: 0 10px 24px -22px rgba(15, 31, 51, .6); }
.gc.other { border-left-color: #cbd5e1; background: #fbfcfe; }
.gc__h { display: flex; align-items: center; gap: 12px; }
.gc__ic { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 16px; flex: none;
    background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 65%, #0b1f3a)); }
.gc.other .gc__ic { background: #94a3b8; }
.gc__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.gc__t b { font-size: 15.5px; font-weight: 800; color: #0b2f55; }
.gc__t small { font-size: 12px; color: #64748b; }
.gc__w { flex: none; font-size: 14px; font-weight: 800; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); padding: 5px 12px; border-radius: 99px; }
.gc__score { display: flex; align-items: center; gap: 12px; }
.gc__bar { flex: 1; height: 10px; border-radius: 99px; background: #edf1f6; overflow: hidden; }
.gc__bar i { display: block; height: 100%; border-radius: 99px; background: var(--g); transition: width .4s; }
.gc__score b { font-size: 20px; font-weight: 800; color: var(--g); min-width: 64px; text-align: right; }
.gc__score small { font-size: 12px; color: #94a3b8; font-weight: 700; }
.gc__contrib { margin: -4px 0 0; font-size: 12.5px; color: #64748b; }
.gc__contrib b { color: #0b2f55; }
.gc__items { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
.gc__items li { display: flex; align-items: center; gap: 12px; padding: 9px 12px; border-radius: 12px; background: #f6f8fb; }
.gc__items li.link { cursor: pointer; transition: background .15s; }
.gc__items li.link:hover { background: #edf3fb; }
.gc__items li.none, .gc__items li.gc__note { background: none; padding: 4px 2px; color: #94a3b8; font-size: 12.5px; }
.gi__ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; color: #fff; flex: none; font-size: 14px; background: #1d7fc9; }
.gi__ic.is-proyecto { background: #7c4ddb; } .gi__ic.is-actividad { background: #2e9b43; } .gi__ic.is-examen { background: linear-gradient(135deg, #7c4ddb, #1d7fc9); }
.gi__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.gi__t b { font-size: 13.5px; font-weight: 700; color: #1f2937; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.gi__t small { font-size: 11.5px; font-weight: 700; display: inline-flex; gap: 4px; align-items: center; }
.gi__s { flex: none; display: flex; flex-direction: column; align-items: flex-end; }
.gi__s b { font-size: 15px; font-weight: 800; color: var(--s, #334155); }
.gi__s small { font-size: 11px; color: #94a3b8; }
.gi__s em { font-style: normal; font-size: 10.5px; font-weight: 700; color: #64748b; }
.gi__go { color: #94a3b8; font-size: 11px; }
.gc__att { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.gc__att .a { display: flex; flex-direction: column; align-items: center; padding: 10px 6px; border-radius: 12px; font-size: 11.5px; font-weight: 700; }
.gc__att .a b { font-size: 20px; font-weight: 800; }
.a.ok { background: #e7f5ea; color: #1f7a34; } .a.late { background: #fff1dc; color: #a35600; } .a.just { background: #eaf4fc; color: #0f5a99; } .a.bad { background: #fdeaea; color: #c81e24; }
.gc__att .gc__note { grid-column: 1 / -1; }
.gc__note { margin: 0; font-size: 12px; color: #64748b; }

.gb.app .gb__sum { grid-template-columns: auto 1fr; padding: 16px; }
.gb.app .gb__ring { width: 96px; height: 96px; }
.gb.app .gb__ring b { font-size: 26px; }
.gb.app .gc { padding: 14px; border-radius: 20px; }
@media (max-width: 520px) { .gc__att { grid-template-columns: repeat(2, 1fr); } }
</style>
