<script setup>
/**
 * Desglose de calificaciones de una materia (web): encabezado de la materia, pestañas por periodo
 * con su calificación y, del periodo elegido, criterios, actividades y asistencia.
 */
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeftOutlined, ReadOutlined, UserOutlined, TrophyOutlined, SwapOutlined } from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalHeader from '@/Components/PortalHeader.vue';
import GradeBreakdown from '@/Components/GradeBreakdown.vue';
import { num, gradeColor } from '@/lib/format';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean, subject: Object, periods: Array, current: [Number, null],
    average: [Number, null], passing: Number, others: Array,
});
const sel = ref(props.periods.find((p) => p.id === props.current)?.id ?? props.periods[0]?.id ?? null);
const period = computed(() => props.periods.find((p) => p.id === sel.value));
const gradeOf = (p) => p.final ?? p.computed;
const change = (id) => router.visit(route('portal.calificacion', id));
</script>

<template>
    <AppLayout :title="`Calificaciones · ${subject.name}`" scroll>
        <PortalHeader :student="student" :children="children" :is-guardian="isGuardian" title="Desglose de calificaciones" />

        <section class="sh">
            <Link :href="route('portal.calificaciones')" class="sh__back" title="Todas las materias"><ArrowLeftOutlined /></Link>
            <span class="sh__ic"><ReadOutlined /></span>
            <div class="sh__t">
                <h2>{{ subject.name }}</h2>
                <small><UserOutlined /> {{ subject.teacher || 'Sin docente' }}</small>
            </div>
            <a-select :value="subject.id" :options="others.map((o) => ({ value: o.id, label: o.name }))" class="sh__sel" @change="change">
                <template #suffixIcon><SwapOutlined /></template>
            </a-select>
            <div class="sh__avg" :style="{ '--g': average != null ? gradeColor(average, passing) : '#cbd5e1' }">
                <b>{{ average != null ? num(average, 1) : '—' }}</b><small><TrophyOutlined /> promedio final</small>
            </div>
        </section>

        <div v-if="!periods.length" class="none">Aún no hay periodos de evaluación en el ciclo.</div>
        <template v-else>
            <nav class="pt">
                <button v-for="p in periods" :key="p.id" type="button" class="pt__i" :class="{ on: p.id === sel }"
                    :style="{ '--g': gradeOf(p) != null ? gradeColor(gradeOf(p), passing) : '#94a3b8' }" @click="sel = p.id">
                    <span class="pt__n">{{ p.name }}<small v-if="p.id === current">actual</small></span>
                    <b>{{ gradeOf(p) != null ? num(gradeOf(p), 1) : '—' }}</b>
                    <i>{{ p.final != null ? 'final' : p.computed != null ? 'parcial' : 'sin calificar' }}</i>
                </button>
            </nav>
            <p v-if="period?.range" class="pt__range">Del {{ period.range }}</p>
            <GradeBreakdown v-if="period" :key="period.id" :period="period" :passing="passing" task-route="portal.tarea" />
        </template>
    </AppLayout>
</template>

<style scoped>
.sh { position: relative; overflow: hidden; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 18px 20px; border-radius: 22px; margin-bottom: 16px; color: #fff;
    background: linear-gradient(120deg, #0b3f6e, #1d7fc9 55%, #7c4ddb); box-shadow: 0 20px 40px -26px rgba(29, 127, 201, .9); }
.sh::after { content: ''; position: absolute; width: 240px; height: 240px; right: -60px; top: -130px; border-radius: 50%; background: rgba(255, 255, 255, .12); pointer-events: none; }
.sh__back { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; color: #fff !important; background: rgba(255, 255, 255, .18); flex: none; }
.sh__back:hover { background: rgba(255, 255, 255, .28); }
.sh__ic { width: 50px; height: 50px; border-radius: 15px; display: grid; place-items: center; font-size: 22px; background: rgba(255, 255, 255, .2); flex: none; }
.sh__t { flex: 1; min-width: 180px; }
.sh__t h2 { margin: 0; font-size: 24px; font-weight: 800; color: #fff; letter-spacing: -.02em; }
.sh__t small { font-size: 13px; opacity: .9; display: inline-flex; gap: 6px; align-items: center; }
.sh__sel { width: 220px; position: relative; z-index: 1; }
.sh__avg { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: center; padding: 8px 18px; border-radius: 16px; background: #fff; }
.sh__avg b { font-size: 26px; font-weight: 800; color: var(--g); line-height: 1.1; }
.sh__avg small { font-size: 11px; font-weight: 700; color: #64748b; display: inline-flex; gap: 4px; align-items: center; }
.pt { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
.pt__i { flex: 1; min-width: 140px; display: flex; flex-direction: column; align-items: flex-start; gap: 2px; padding: 12px 16px; border-radius: 16px; cursor: pointer; font-family: inherit;
    text-align: left; background: #fff; border: 2px solid #e8edf4; transition: all .15s; }
.pt__i:hover { border-color: color-mix(in srgb, var(--g) 50%, #fff); }
.pt__i.on { border-color: var(--g); background: color-mix(in srgb, var(--g) 8%, #fff); box-shadow: 0 12px 24px -18px var(--g); }
.pt__n { font-size: 13px; font-weight: 800; color: #0b2f55; display: inline-flex; gap: 6px; align-items: center; }
.pt__n small { font-size: 10px; font-weight: 800; text-transform: uppercase; color: #fff; background: #1d7fc9; padding: 1px 7px; border-radius: 99px; }
.pt__i b { font-size: 24px; font-weight: 800; color: var(--g); }
.pt__i i { font-style: normal; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
.pt__range { margin: 0 0 12px; font-size: 12.5px; color: #64748b; }
.none { padding: 30px; text-align: center; color: #64748b; background: #fff; border-radius: 16px; }
@media (max-width: 700px) { .sh__sel { width: 100%; } }
</style>
