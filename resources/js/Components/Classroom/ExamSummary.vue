<script setup>
/** Resumen de respuestas del examen (como la pestaña "Respuestas" de Google Forms). */
import { computed } from 'vue';
import { TeamOutlined, RiseOutlined, ArrowUpOutlined, ArrowDownOutlined, CheckCircleFilled, InboxOutlined } from '@ant-design/icons-vue';
import { num } from '@/lib/format';

const props = defineProps({ summary: Object, total: { type: Number, default: 0 } });
const s = computed(() => props.summary ?? { responses: 0, questions: [], distribution: [] });
const peak = computed(() => Math.max(1, ...s.value.distribution.map((d) => d.count)));
const pct = (n, of) => (of ? Math.round((n / of) * 100) : 0);
const COLORS = ['#7c4ddb', '#1d7fc9', '#f39200', '#12a4a0', '#e0457b', '#2e9b43', '#e8533b', '#3f51b5'];
const hard = (q) => q.points > 0 && q.answered && pct(q.correct_count, q.answered) < 50;
</script>

<template>
    <div class="xs">
        <div v-if="!s.responses" class="xs__empty"><InboxOutlined /><b>Aún no hay respuestas</b><span>Cuando los alumnos envíen el examen verás aquí el resumen.</span></div>
        <template v-else>
            <div class="xs__kpis">
                <div class="k k1"><TeamOutlined /><b>{{ s.responses }}<small>/{{ total }}</small></b><span>Respuestas</span></div>
                <div class="k k2"><RiseOutlined /><b>{{ num(s.average) }}<small>/{{ num(s.max) }}</small></b><span>Promedio</span></div>
                <div class="k k3"><ArrowUpOutlined /><b>{{ num(s.highest) }}</b><span>Más alta</span></div>
                <div class="k k4"><ArrowDownOutlined /><b>{{ num(s.lowest) }}</b><span>Más baja</span></div>
            </div>

            <section class="xs__card">
                <h4>Distribución de calificaciones</h4>
                <div class="xs__dist">
                    <div v-for="d in s.distribution" :key="d.score" class="xs__col">
                        <small>{{ d.count }}</small>
                        <i :style="{ height: Math.max(6, (d.count / peak) * 120) + 'px', background: d.score / (s.max || 1) >= .8 ? '#2e9b43' : d.score / (s.max || 1) >= .6 ? '#f39200' : '#e3262b' }" />
                        <span>{{ num(d.score) }}</span>
                    </div>
                </div>
            </section>

            <section v-for="(q, i) in s.questions" :key="q.id" class="xs__card" :class="{ hard: hard(q) }">
                <div class="xs__qh">
                    <span class="xs__n">{{ i + 1 }}</span>
                    <b>{{ q.title }}</b>
                    <span v-if="q.points > 0" class="xs__ok" :class="{ low: hard(q) }"><CheckCircleFilled /> {{ q.correct_count }}/{{ q.answered }} correctas</span>
                </div>
                <small class="xs__sub">{{ q.answered }} respuesta{{ q.answered === 1 ? '' : 's' }}<template v-if="q.avg != null"> · promedio {{ num(q.avg) }}/{{ num(q.points) }} pts</template></small>
                <div v-if="q.options" class="xs__bars">
                    <div v-for="(o, oi) in q.options" :key="oi" class="xs__bar" :class="{ right: o.correct }">
                        <span class="xs__bl">{{ o.label }}<CheckCircleFilled v-if="o.correct" /></span>
                        <span class="xs__bt"><i :style="{ width: pct(o.count, q.answered) + '%', background: o.correct ? '#2e9b43' : COLORS[oi % COLORS.length] }" /></span>
                        <span class="xs__bc">{{ o.count }} <small>({{ pct(o.count, q.answered) }}%)</small></span>
                    </div>
                </div>
                <ul v-else class="xs__texts">
                    <li v-for="t in q.texts" :key="t.text"><span>{{ t.text }}</span><em v-if="t.count > 1">{{ t.count }}</em></li>
                    <li v-if="!q.texts?.length" class="none">Sin respuestas</li>
                </ul>
            </section>
        </template>
    </div>
</template>

<style scoped>
.xs { display: flex; flex-direction: column; gap: 14px; }
.xs__empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 40px; color: #6b6480; text-align: center; }
.xs__empty .anticon { font-size: 36px; color: #b6aecb; }
.xs__empty b { color: #1f1b2e; font-size: 16px; }
.xs__kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.k { display: flex; flex-direction: column; gap: 2px; padding: 14px 16px; border-radius: 16px; color: #fff; position: relative; overflow: hidden; }
.k .anticon { position: absolute; right: 12px; top: 12px; font-size: 22px; opacity: .45; }
.k b { font-size: 26px; font-weight: 800; line-height: 1.1; }
.k b small { font-size: 14px; opacity: .8; font-weight: 700; }
.k span { font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; opacity: .9; }
.k1 { background: linear-gradient(135deg, #7c4ddb, #5b3bb3); }
.k2 { background: linear-gradient(135deg, #1d7fc9, #0f5a99); }
.k3 { background: linear-gradient(135deg, #34b04f, #1f7a34); }
.k4 { background: linear-gradient(135deg, #f39200, #d07c00); }
.xs__card { background: #fff; border: 1px solid #e6e1f2; border-radius: 16px; padding: 16px 18px; display: flex; flex-direction: column; gap: 10px; }
.xs__card.hard { border-color: #f6c9c9; background: linear-gradient(135deg, #fff7f7, #fff 50%); }
.xs__card h4 { margin: 0; font-size: 15px; font-weight: 800; color: #1f1b2e; }
.xs__dist { display: flex; align-items: flex-end; gap: 10px; min-height: 150px; padding: 6px 4px 0; overflow-x: auto; border-bottom: 1px solid #ece7f8; }
.xs__col { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 34px; }
.xs__col i { width: 28px; border-radius: 8px 8px 0 0; }
.xs__col small { font-size: 11.5px; font-weight: 800; color: #4b4560; }
.xs__col span { font-size: 11.5px; color: #6b6480; padding-bottom: 4px; }
.xs__qh { display: flex; align-items: flex-start; gap: 10px; }
.xs__qh b { flex: 1; font-size: 14.5px; font-weight: 700; color: #1f1b2e; }
.xs__n { flex: none; width: 26px; height: 26px; border-radius: 8px;  font-size: 12px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); display: inline-flex !important; align-items: center; justify-content: center; text-align: center; line-height: 1; }
.xs__ok { flex: none; display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 99px; background: #e3f5e8; color: #1f7a34; }
.xs__ok.low { background: #fdeaea; color: #c81e24; }
.xs__sub { margin: -6px 0 0 36px; font-size: 12px; color: #6b6480; }
.xs__bars { display: flex; flex-direction: column; gap: 8px; padding-left: 36px; }
.xs__bar { display: grid; grid-template-columns: minmax(120px, 34%) 1fr 90px; gap: 12px; align-items: center; font-size: 13px; }
.xs__bl { display: inline-flex; gap: 6px; align-items: center; color: #2a2638; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.xs__bar.right .xs__bl { font-weight: 700; color: #1f7a34; }
.xs__bt { height: 14px; border-radius: 99px; background: #f1eef8; overflow: hidden; }
.xs__bt i { display: block; height: 100%; border-radius: 99px; min-width: 2px; }
.xs__bc { font-weight: 800; color: #2a2638; text-align: right; }
.xs__bc small { font-weight: 600; color: #6b6480; }
.xs__texts { list-style: none; margin: 0; padding: 0 0 0 36px; display: flex; flex-direction: column; gap: 6px; max-height: 260px; overflow-y: auto; }
.xs__texts li { display: flex; justify-content: space-between; gap: 10px; padding: 8px 12px; border-radius: 10px; background: #f6f4fb; font-size: 13.5px; color: #2a2638; white-space: pre-wrap; }
.xs__texts em { font-style: normal; font-weight: 800; color: #7c4ddb; }
.xs__texts li.none { color: #9a93ad; font-style: italic; }
@media (max-width: 760px) { .xs__kpis { grid-template-columns: repeat(2, 1fr); } .xs__bar { grid-template-columns: 1fr 70px; } .xs__bt { grid-column: 1 / -1; grid-row: 2; } .xs__bars, .xs__texts { padding-left: 0; } }
</style>
