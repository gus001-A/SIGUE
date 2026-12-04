<script setup>
/**
 * Horario semanal alineado por hora: cada fila es una franja (misma hora en todos los días)
 * y el receso ocupa una fila completa, así nunca queda desfasado entre columnas.
 *   <SemanaHorario :items="[{ day, starts_at, ends_at, title, lines: [{icon, text}], color, href }]" :days="{1:'Lunes',…}" :break="{start,end}" />
 */
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ClockCircleOutlined, CoffeeOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    days: { type: Object, required: true },
    break: { type: Object, default: null },
    minCol: { type: Number, default: 130 },
});

const today = new Date().getDay() || 7;
/** La clase cae (aunque sea en parte) dentro del receso: hay que moverla. */
const chocaReceso = (s) => !!props.break?.start && s.starts_at < props.break.end.slice(0, 5) && s.ends_at > props.break.start.slice(0, 5);
const usedDays = computed(() => [1, 2, 3, 4, 5, 6, 7].filter((d) => d <= 5 || props.items.some((s) => s.day === d)));
const rows = computed(() => {
    const map = {};
    for (const s of props.items) {
        const k = s.starts_at;
        map[k] ??= { start: s.starts_at, end: s.ends_at, cells: {} };
        if (s.ends_at > map[k].end) map[k].end = s.ends_at;
        (map[k].cells[s.day] ??= []).push(s);
    }
    const list = Object.values(map);
    if (props.break?.start && list.length) list.push({ start: props.break.start.slice(0, 5), end: props.break.end.slice(0, 5), isBreak: true });
    return list.sort((a, b) => a.start.localeCompare(b.start) || (a.isBreak ? -1 : 1));
});
</script>

<template>
    <div class="sh">
        <table class="sh__t" :style="{ minWidth: `${70 + usedDays.length * minCol}px` }">
            <thead>
                <tr>
                    <th class="sh__h"><ClockCircleOutlined /></th>
                    <th v-for="d in usedDays" :key="d" :class="{ today: d === today }">{{ days[d] }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="r in rows" :key="r.start + (r.isBreak ? 'b' : '')" :class="{ brkrow: r.isBreak }">
                    <td class="sh__h"><b>{{ r.start }}</b><small>{{ r.end }}</small></td>
                    <td v-if="r.isBreak" :colspan="usedDays.length" class="sh__brk"><span><CoffeeOutlined /> RECESO · {{ r.start }}–{{ r.end }}</span></td>
                    <template v-else>
                        <td v-for="d in usedDays" :key="d" :class="{ today: d === today }">
                            <component :is="s.href ? Link : 'div'" v-for="(s, i) in r.cells[d] ?? []" :key="i" :href="s.href" class="sh__c" :class="{ link: s.href }" :style="{ '--c': s.color }">
                                <b>{{ s.title }}</b>
                                <small v-for="(l, j) in s.lines ?? []" :key="j" v-show="l.text"><component :is="l.icon" v-if="l.icon" /> {{ l.text }}</small>
                                <small v-if="s.ends_at !== r.end" class="sh__end">hasta {{ s.ends_at }}</small>
                                <small v-if="chocaReceso(s)" class="sh__warn">⚠ Choca con el receso</small>
                            </component>
                        </td>
                    </template>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.sh { width: 100%; overflow-x: auto; }
.sh__t { width: 100%; border-collapse: separate; border-spacing: 6px; table-layout: fixed; }
.sh__t th { background: #eef4fb; color: #0b2f55; font-size: 13px; font-weight: 700; padding: 8px; border-radius: 10px; }
.sh__t th.today { background: linear-gradient(135deg, #1d7fc9, #14a39a); color: #fff; }
.sh__h { width: 64px; text-align: center; }
td.sh__h b { display: block; font-size: 12.5px; color: #0b2f55; }
td.sh__h small { font-size: 10.5px; color: #94a3b8; }
.sh__t td { vertical-align: top; height: 64px; }
.sh__t td.today { background: #f5faff; border-radius: 10px; }
.sh__c { display: flex; flex-direction: column; gap: 1px; height: 100%; padding: 7px 9px; border-radius: 10px; background: color-mix(in srgb, var(--c) 10%, #fff); border-left: 3px solid var(--c); color: inherit; }
.sh__c + .sh__c { margin-top: 4px; }
.sh__c.link { transition: transform .15s, box-shadow .15s; }
.sh__c.link:hover { transform: translateY(-2px); box-shadow: 0 8px 18px -12px var(--c); }
.sh__c b { font-size: 12.5px; color: color-mix(in srgb, var(--c) 80%, #0f172a); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sh__c small { font-size: 11px; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: flex; gap: 4px; align-items: center; }
.sh__end { color: #94a3b8 !important; font-style: italic; }
.sh__warn { color: #c2410c !important; font-weight: 700; }
.brkrow td { height: 36px; }
.sh__brk span { display: flex; align-items: center; justify-content: center; gap: 8px; height: 100%; min-height: 32px; border-radius: 10px; font-weight: 800; letter-spacing: .08em; font-size: 12px; color: #b45309;
    background: repeating-linear-gradient(135deg, #fff7e6, #fff7e6 10px, #fdecc8 10px, #fdecc8 20px); border: 1px dashed #f5c26b; }
</style>
