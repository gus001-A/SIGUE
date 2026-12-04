<script setup>
/** App · Calificaciones: promedio general y una tarjeta por materia con su calificación de cada periodo. */
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { TrophyOutlined, CheckCircleFilled, WarningFilled, RightOutlined, InfoCircleOutlined } from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple, CLASS_THEMES } from '@/lib/ripple';
import { num, gradeColor } from '@/lib/format';

const props = defineProps({ student: Object, children: Array, isGuardian: Boolean, periods: Array, rows: Array, passing: Number });
const cell = (r, p) => r.periods[p.id]?.final ?? r.periods[p.id]?.partial ?? null;
const latest = (r) => { const v = props.periods.map((p) => cell(r, p)).filter((x) => x !== null); return v.length ? v[v.length - 1] : null; };
const finals = computed(() => props.rows.flatMap((r) => Object.values(r.periods).map((p) => p.final)).filter((v) => v !== null));
const general = computed(() => (finals.value.length ? finals.value.reduce((a, b) => a + b, 0) / finals.value.length : null));
const ok = computed(() => props.rows.filter((r) => (r.average ?? latest(r)) !== null && (r.average ?? latest(r)) >= props.passing).length);
const risk = computed(() => props.rows.filter((r) => (r.average ?? latest(r)) !== null && (r.average ?? latest(r)) < props.passing).length);
const theme = (i) => CLASS_THEMES[i % CLASS_THEMES.length];
</script>

<template>
    <MobileLayout title="Calificaciones" :subtitle="student?.group ? `${student.first_name} · ${student.group}` : ''">
        <div class="cg">
            <section class="hero">
                <div class="hero__ring" :style="{ '--v': (general ?? 0) * 10 }"><div><b>{{ general != null ? num(general, 1) : '—' }}</b><small>promedio</small></div></div>
                <div class="hero__t">
                    <b>Promedio general</b>
                    <small>{{ general != null ? 'De las calificaciones finales publicadas' : 'Aún no hay calificaciones finales publicadas' }}</small>
                    <div class="hero__chips">
                        <span class="ok"><CheckCircleFilled /> {{ ok }} aprobadas</span>
                        <span v-if="risk" class="bad"><WarningFilled /> {{ risk }} en riesgo</span>
                    </div>
                </div>
            </section>

            <p v-if="!rows.length" class="empty">Sin materias en el ciclo actual.</p>
            <Link v-for="(r, i) in rows" :key="r.id" v-ripple :href="route('app.calificacion', r.id)" class="sc" :style="{ '--c': theme(i) }">
                <div class="sc__h">
                    <span class="sc__ic">{{ r.subject?.[0] }}</span>
                    <span class="sc__t"><b>{{ r.subject }}</b><small>{{ r.teacher || 'Sin docente' }}</small></span>
                    <span class="sc__g" :style="{ '--g': latest(r) != null ? gradeColor(latest(r), passing) : '#94a3b8' }">{{ latest(r) != null ? num(latest(r), 1) : '—' }}</span>
                </div>
                <div class="sc__ps">
                    <span v-for="p in periods" :key="p.id" class="sp" :class="{ dash: r.periods[p.id]?.final == null && r.periods[p.id]?.partial != null }"
                        :style="{ '--p': cell(r, p) != null ? gradeColor(cell(r, p), passing) : '#cbd5e1' }">
                        <small>{{ p.name }}</small><b>{{ cell(r, p) != null ? num(cell(r, p), 1) : '—' }}</b>
                    </span>
                </div>
                <span class="sc__go">Ver desglose <RightOutlined /></span>
            </Link>
            <p class="note"><InfoCircleOutlined /> Línea punteada = parcial (cálculo preliminar). La final es la que publica tu docente al cerrar el periodo.</p>
        </div>
    </MobileLayout>
</template>

<style scoped>
.cg { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 12px; }
.hero { position: relative; overflow: hidden; display: flex; align-items: center; gap: 16px; padding: 18px; border-radius: 26px; color: #fff; background: var(--m-hero); box-shadow: var(--m-shadow-lg); }
.hero::after { content: ''; position: absolute; width: 160px; height: 160px; right: -50px; top: -70px; border-radius: 50%; background: rgba(255, 255, 255, .14); }
.hero__ring { flex: none; width: 92px; height: 92px; border-radius: 50%; padding: 7px; background: conic-gradient(#fff calc(var(--v) * 1%), rgba(255, 255, 255, .25) 0); }
.hero__ring > div { width: 100%; height: 100%; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; background: rgba(11, 63, 110, .55); }
.hero__ring b { font-size: 26px; font-weight: 800; line-height: 1; }
.hero__ring small { font-size: 10px; font-weight: 700; opacity: .85; text-transform: uppercase; }
.hero__t { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.hero__t > b { font-size: 18px; font-weight: 800; }
.hero__t > small { font-size: 12px; opacity: .88; }
.hero__chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
.hero__chips span { display: inline-flex; gap: 5px; align-items: center; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 99px; background: #fff; }
.hero__chips .ok { color: #1f7a34; } .hero__chips .bad { background: #f39200; color: #fff; }
.sc { display: flex; flex-direction: column; gap: 10px; padding: 14px; border-radius: 22px; background: var(--m-surface); box-shadow: var(--m-shadow); border-top: 5px solid var(--c); color: var(--m-on); }
.sc__h { display: flex; align-items: center; gap: 12px; }
.sc__ic { width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center; color: #fff; font-weight: 800; font-size: 18px; flex: none;
    background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 65%, #0b1f3a)); }
.sc__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.sc__t b { font-size: 15px; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sc__t small { font-size: 12px; color: var(--m-on-var); }
.sc__g { flex: none; min-width: 54px; text-align: center; font-size: 22px; font-weight: 800; color: var(--g); background: color-mix(in srgb, var(--g) 10%, #fff); padding: 4px 10px; border-radius: 14px; }
.sc__ps { display: flex; gap: 6px; overflow-x: auto; }
.sp { flex: 1; min-width: 70px; display: flex; flex-direction: column; align-items: center; padding: 6px; border-radius: 12px; background: color-mix(in srgb, var(--p) 9%, #fff); border: 1.5px solid color-mix(in srgb, var(--p) 30%, #fff); }
.sp.dash { border-style: dashed; }
.sp small { font-size: 10px; font-weight: 800; color: var(--m-on-var); text-transform: uppercase; }
.sp b { font-size: 16px; font-weight: 800; color: var(--p); }
.sc__go { align-self: flex-end; font-size: 12.5px; font-weight: 800; color: var(--c); display: inline-flex; gap: 6px; align-items: center; }
.empty { text-align: center; color: var(--m-on-var); padding: 30px; background: var(--m-surface); border-radius: 20px; }
.note { margin: 0; font-size: 12px; color: var(--m-on-var); display: flex; gap: 6px; align-items: flex-start; }
</style>
