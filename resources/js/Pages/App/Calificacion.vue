<script setup>
/** App · Desglose de una materia: pestañas por periodo y, del elegido, criterios, actividades y asistencia. */
import { computed, ref } from 'vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import GradeBreakdown from '@/Components/GradeBreakdown.vue';
import { num, gradeColor } from '@/lib/format';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean, subject: Object, periods: Array, current: [Number, null],
    average: [Number, null], passing: Number, others: Array,
});
const sel = ref(props.periods.find((p) => p.id === props.current)?.id ?? props.periods[0]?.id ?? null);
const period = computed(() => props.periods.find((p) => p.id === sel.value));
const gradeOf = (p) => p.final ?? p.computed;
</script>

<template>
    <MobileLayout :title="subject.name" :subtitle="subject.teacher || 'Calificaciones'" :back="route('app.calificaciones')">
        <div class="cd">
            <p v-if="!periods.length" class="none">Aún no hay periodos de evaluación en el ciclo.</p>
            <template v-else>
                <nav class="pt">
                    <button v-for="p in periods" :key="p.id" type="button" class="pt__i" :class="{ on: p.id === sel }"
                        :style="{ '--g': gradeOf(p) != null ? gradeColor(gradeOf(p), passing) : '#94a3b8' }" @click="sel = p.id">
                        <small>{{ p.name }}</small>
                        <b>{{ gradeOf(p) != null ? num(gradeOf(p), 1) : '—' }}</b>
                        <i>{{ p.final != null ? 'final' : p.computed != null ? 'parcial' : '' }}</i>
                    </button>
                </nav>
                <p v-if="average != null" class="avg">Promedio final de la materia: <b :style="{ color: gradeColor(average, passing) }">{{ num(average, 1) }}</b></p>
                <GradeBreakdown v-if="period" :key="period.id" :period="period" :passing="passing" app task-route="app.tarea" />
            </template>
        </div>
    </MobileLayout>
</template>

<style scoped>
.cd { padding: 6px 14px 28px; display: flex; flex-direction: column; gap: 12px; }
.pt { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 2px; }
.pt__i { flex: 1; min-width: 86px; display: flex; flex-direction: column; align-items: center; padding: 10px 8px; border-radius: 18px; border: 2px solid transparent; cursor: pointer;
    background: var(--m-surface); box-shadow: var(--m-shadow); font-family: inherit; transition: all .15s; }
.pt__i.on { border-color: var(--g); background: color-mix(in srgb, var(--g) 9%, #fff); }
.pt__i small { font-size: 11px; font-weight: 800; color: var(--m-on-var); text-transform: uppercase; }
.pt__i b { font-size: 21px; font-weight: 800; color: var(--g); }
.pt__i i { font-style: normal; font-size: 10px; font-weight: 700; color: var(--m-on-var); min-height: 13px; }
.avg { margin: 0; font-size: 13px; color: var(--m-on-var); text-align: center; }
.avg b { font-size: 15px; }
.none { text-align: center; color: var(--m-on-var); padding: 30px; background: var(--m-surface); border-radius: 20px; }
</style>
