<script setup>
/**
 * Pestañas de la clase para el alumno y su familia (en la misma pantalla que Novedades y Trabajo de clase):
 *  - Calificaciones: periodo, calificación, criterios con sus trabajos y el seguimiento (conducta, participación, puntos extra).
 *  - Asistencia: porcentaje, conteos y las faltas, retardos y justificadas.
 *  - Anotaciones: lo que el docente registró del alumno y los avisos generales del grupo.
 */
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    TrophyOutlined, SmileOutlined, TeamOutlined, CheckCircleFilled, ClockCircleFilled, CloseCircleFilled, SafetyCertificateFilled,
    ReadOutlined, WarningOutlined, FileTextOutlined, InboxOutlined, RightOutlined, UserOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({
    view: String, classId: Number,
    grades: { type: Object, default: () => ({ periods: [], current: null }) },
    attendance: { type: Object, default: () => ({ counts: {}, rows: [], rate: null }) },
    notes: { type: Array, default: () => [] },
    passing: { type: Number, default: 6 },
    extraPoints: { type: Boolean, default: true },
});
const per = ref(props.grades.current ?? props.grades.periods[0]?.id ?? null);
const P = computed(() => props.grades.periods.find((p) => p.id === per.value) ?? null);
const grade = computed(() => P.value?.final ?? P.value?.computed ?? null);
const gColor = (v) => (v == null ? '#94a3b8' : v < props.passing ? '#e3262b' : v < 8 ? '#f39200' : '#2e9b43');
const fmt = (n) => (n == null ? '—' : Number(n).toLocaleString('es-MX', { maximumFractionDigits: 1 }));
const CONDUCT = { excelente: ['Excelente', '#2e9b43'], buena: ['Buena', '#1d7fc9'], regular: ['Regular', '#f39200'], necesita_mejorar: ['Necesita mejorar', '#e3262b'] };
const ATT = {
    presente: ['Asistencias', '#2e9b43', CheckCircleFilled], retardo: ['Retardos', '#f39200', ClockCircleFilled],
    falta: ['Faltas', '#e3262b', CloseCircleFilled], justificada: ['Justificadas', '#1d7fc9', SafetyCertificateFilled],
};
const STATUS_ITEM = { calificada: ['Calificada', '#2e9b43'], entregada: ['Entregada', '#1d7fc9'], no_entregada: ['No entregada', '#e3262b'], pendiente: ['Pendiente', '#64748b'] };
const NTYPE = {
    academico: ['#7c4ddb', ReadOutlined], conducta: ['#1d7fc9', SmileOutlined], participacion: ['#14a39a', TeamOutlined],
    reconocimiento: ['#f39200', TrophyOutlined], incidencia: ['#e3262b', WarningOutlined],
};
const textOf = (n) => n.body || [n.conduct_label && `Conducta: ${n.conduct_label}`, n.participation != null && `Participación: ${n.participation} de 10`,
    n.extra_points && `${n.extra_points > 0 ? '+' : ''}${n.extra_points} punto(s) extra`].filter(Boolean).join(' · ');
</script>

<template>
    <!-- Calificaciones -->
    <div v-if="view === 'calificaciones'" class="ca">
        <div class="ca__per">
            <button v-for="p in grades.periods" :key="p.id" type="button" :class="{ on: per === p.id }" @click="per = p.id">{{ p.name }}</button>
        </div>
        <div v-if="P" class="ca__kpi">
            <div class="k" :style="{ '--k': gColor(grade) }"><TrophyOutlined /><b>{{ fmt(grade) }}</b><small>{{ P.final != null ? 'Calificación final' : 'Calificación parcial' }}</small></div>
            <div class="k" :style="{ '--k': CONDUCT[P.seguimiento?.conduct]?.[1] ?? '#94a3b8' }"><SmileOutlined /><b>{{ CONDUCT[P.seguimiento?.conduct]?.[0] ?? '—' }}</b><small>Conducta</small></div>
            <div class="k" style="--k: #14a39a"><TeamOutlined /><b>{{ fmt(P.seguimiento?.participation) }}</b><small>Participación (10)</small></div>
            <div v-if="extraPoints && P.extra !== false" class="k" style="--k: #f39200"><TrophyOutlined /><b>{{ P.seguimiento?.extra ? `+${P.seguimiento.extra}` : '0' }}</b><small>Puntos extra</small></div>
        </div>
        <p v-if="P && !P.criteria.length" class="ca__empty"><InboxOutlined /> Tu docente aún no define cómo se califica este periodo.</p>
        <section v-for="c in P?.criteria ?? []" :key="c.id" class="cr">
            <header><b>{{ c.name }}</b><small>{{ c.weight }} %</small><span class="cr__s" :style="{ color: gColor(c.score) }">{{ fmt(c.score) }}</span></header>
            <div v-for="it in c.items" :key="it.id" class="cr__it">
                <span class="cr__t">{{ it.title }}<small v-if="it.due"> · {{ it.due }}</small></span>
                <span class="cr__st" :style="{ '--k': STATUS_ITEM[it.status]?.[1] }">{{ STATUS_ITEM[it.status]?.[0] }}</span>
                <b class="cr__v">{{ it.score != null ? `${fmt(it.score)}/${it.max_score}` : '—' }}</b>
            </div>
            <p v-if="c.attendance" class="cr__att">Asistencias {{ c.attendance.presente }} · Retardos {{ c.attendance.retardo }} · Faltas {{ c.attendance.falta }}</p>
        </section>
        <a class="ca__more" @click="router.visit(route('portal.calificacion', classId))">Ver desglose completo <RightOutlined /></a>
    </div>

    <!-- Asistencia -->
    <div v-else-if="view === 'asistencia'" class="as">
        <div class="as__top">
            <div class="as__rate" :style="{ '--k': attendance.rate == null ? '#94a3b8' : attendance.rate >= 90 ? '#2e9b43' : attendance.rate >= 80 ? '#f39200' : '#e3262b' }">
                <b>{{ attendance.rate == null ? '—' : attendance.rate + '%' }}</b><small>de asistencia</small>
            </div>
            <div v-for="(a, k) in ATT" :key="k" class="k" :style="{ '--k': a[1] }"><component :is="a[2]" /><b>{{ attendance.counts?.[k] ?? 0 }}</b><small>{{ a[0] }}</small></div>
        </div>
        <h4>Faltas, retardos y justificadas</h4>
        <p v-if="!attendance.rows.length" class="ca__empty"><CheckCircleFilled style="color: #2e9b43" /> Sin faltas ni retardos en esta clase.</p>
        <div v-for="r in attendance.rows" :key="r.id" class="as__r" :style="{ '--k': ATT[r.status]?.[1] }">
            <component :is="ATT[r.status]?.[2]" /><span>{{ r.date }}</span><b>{{ ATT[r.status]?.[0].replace(/s$/, '') }}</b><small v-if="r.notes">{{ r.notes }}</small>
        </div>
    </div>

    <!-- Anotaciones -->
    <div v-else class="an">
        <p v-if="!notes.length" class="ca__empty"><FileTextOutlined /> Tu docente aún no ha registrado anotaciones.</p>
        <article v-for="n in notes" :key="n.id" class="an__it" :style="{ '--k': NTYPE[n.type]?.[0] }">
            <span class="an__ic"><component :is="NTYPE[n.type]?.[1] ?? ReadOutlined" /></span>
            <div class="an__b">
                <header><b>{{ n.type_label }}</b><span v-if="n.general" class="an__g">Para todo el grupo</span><small>{{ n.date_full }}</small></header>
                <p>{{ textOf(n) }}</p>
                <small v-if="n.author" class="an__a"><UserOutlined /> {{ n.author }}</small>
            </div>
        </article>
    </div>
</template>

<style scoped>
.ca, .as, .an { display: flex; flex-direction: column; gap: 12px; }
.ca__per { display: flex; gap: 6px; flex-wrap: wrap; }
.ca__per button { height: 34px; padding: 0 14px; border-radius: 99px; border: 1px solid #e2e8f0; background: #fff; font-family: inherit; font-weight: 700; font-size: 13px; color: #475569; cursor: pointer; }
.ca__per button.on { background: #1d7fc9; border-color: #1d7fc9; color: #fff; }
.ca__kpi, .as__top { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.as__top { grid-template-columns: 1.2fr repeat(4, minmax(0, 1fr)); }
.k { display: flex; flex-direction: column; gap: 2px; padding: 12px 14px; border-radius: 16px; background: color-mix(in srgb, var(--k) 8%, #fff); border: 1px solid color-mix(in srgb, var(--k) 20%, #fff); color: var(--k); }
.k b { font-size: 22px; font-weight: 800; color: #0b2f55; }
.k small { font-size: 12px; color: #64748b; font-weight: 600; }
.ca__empty { margin: 0; padding: 16px; border-radius: 14px; background: #f8fafc; color: #64748b; display: flex; gap: 8px; align-items: center; }
.cr { border: 1px solid #e6edf5; border-radius: 16px; padding: 12px 14px; background: #fff; }
.cr header { display: flex; align-items: baseline; gap: 8px; margin-bottom: 6px; }
.cr header b { font-size: 15px; color: #0b2f55; }
.cr header small { color: #7c4ddb; font-weight: 700; background: #f1ecfd; padding: 1px 8px; border-radius: 99px; }
.cr__s { margin-left: auto; font-size: 18px; font-weight: 800; }
.cr__it { display: flex; align-items: center; gap: 10px; padding: 7px 0; border-top: 1px solid #f1f4f8; font-size: 13px; }
.cr__t { flex: 1; min-width: 0; color: #1e293b; }
.cr__t small { color: #94a3b8; }
.cr__st { font-size: 11.5px; font-weight: 700; color: var(--k); background: color-mix(in srgb, var(--k) 10%, #fff); padding: 2px 9px; border-radius: 99px; }
.cr__v { min-width: 60px; text-align: right; color: #0b2f55; }
.cr__att { margin: 6px 0 0; font-size: 13px; color: #475569; }
.ca__more { align-self: flex-start; font-weight: 700; display: inline-flex; gap: 6px; align-items: center; }
.as__rate { display: flex; flex-direction: column; justify-content: center; padding: 12px 16px; border-radius: 16px; color: #fff; background: linear-gradient(135deg, var(--k), color-mix(in srgb, var(--k) 70%, #0b2f55)); }
.as__rate b { font-size: 30px; font-weight: 800; }
.as__rate small { font-weight: 600; opacity: .9; }
.as h4 { margin: 6px 0 0; font-size: 15px; color: #0b2f55; }
.as__r { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 12px; background: color-mix(in srgb, var(--k) 6%, #fff); border-left: 4px solid var(--k); font-size: 13.5px; }
.as__r .anticon { color: var(--k); }
.as__r b { color: var(--k); }
.as__r small { color: #64748b; }
.an__it { display: flex; gap: 12px; padding: 12px 14px; border-radius: 16px; background: #fff; border: 1px solid #e6edf5; border-left: 4px solid var(--k); }
.an__ic { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; color: #fff; background: var(--k); flex: none; }
.an__b { flex: 1; min-width: 0; }
.an__b header { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.an__b header b { color: color-mix(in srgb, var(--k) 80%, #0b2f55); font-size: 14px; }
.an__b header small { margin-left: auto; color: #94a3b8; font-size: 12px; }
.an__g { font-size: 11px; font-weight: 700; color: #0b4f8a; background: #eaf4fc; padding: 1px 8px; border-radius: 99px; }
.an__b p { margin: 4px 0; font-size: 14px; color: #1e293b; }
.an__a { color: #64748b; font-size: 12px; display: inline-flex; gap: 5px; align-items: center; }
@media (max-width: 800px) { .ca__kpi, .as__top { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
