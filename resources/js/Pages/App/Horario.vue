<script setup>
/** App del alumno · Horario: chips por día (Lun–Vie) y las clases del día con su hora, docente y aula. */
import { computed, ref } from 'vue';
import { UserOutlined, EnvironmentOutlined, CoffeeOutlined, CalendarOutlined } from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple, CLASS_THEMES } from '@/lib/ripple';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean, schedule: { type: Array, default: () => [] },
    days: { type: Object, default: () => ({}) }, break: { type: Object, default: null }, teachers: Array,
});
const SHORT = { 1: 'Lun', 2: 'Mar', 3: 'Mié', 4: 'Jue', 5: 'Vie', 6: 'Sáb', 7: 'Dom' };
const dayList = computed(() => {
    const used = new Set(props.schedule.map((s) => Number(s.day)));
    return [1, 2, 3, 4, 5, 6, 7].filter((d) => d <= 5 || used.has(d));
});
const todayIso = ((new Date().getDay() + 6) % 7) + 1;
const day = ref(dayList.value.includes(todayIso) ? todayIso : dayList.value[0]);
const subjects = computed(() => [...new Set(props.schedule.map((s) => s.subject))].sort());
const colorOf = (s) => CLASS_THEMES[subjects.value.indexOf(s) % CLASS_THEMES.length];
const nowHM = new Date().toTimeString().slice(0, 5);

const rows = computed(() => {
    const list = props.schedule.filter((s) => Number(s.day) === day.value).map((s) => ({ ...s, kind: 'class' }));
    if (props.break?.start && list.length) list.push({ kind: 'break', starts_at: props.break.start.slice(0, 5), ends_at: props.break.end.slice(0, 5) });
    return list.sort((a, b) => a.starts_at.localeCompare(b.starts_at));
});
const isNow = (r) => day.value === todayIso && nowHM >= r.starts_at && nowHM < r.ends_at;
</script>

<template>
    <MobileLayout title="Horario">
        <div class="days">
            <button v-for="d in dayList" :key="d" v-ripple type="button" class="days__c" :class="{ on: day === d, today: d === todayIso }" @click="day = d">
                <small>{{ SHORT[d] }}</small><b>{{ schedule.filter((s) => Number(s.day) === d).length }}</b>
            </button>
        </div>
        <h2 class="hd">{{ days[day] ?? SHORT[day] }}<small v-if="day === todayIso"> · Hoy</small></h2>

        <div v-if="!rows.length" class="empty"><CalendarOutlined /><b>Sin clases este día</b></div>
        <div class="tl">
            <div v-for="(r, i) in rows" :key="i" class="tl__r">
                <span class="tl__t"><b>{{ r.starts_at }}</b><small>{{ r.ends_at }}</small></span>
                <div v-if="r.kind === 'break'" class="tl__brk"><CoffeeOutlined /> Receso</div>
                <div v-else class="tl__c" :class="{ now: isNow(r) }" :style="{ '--c': colorOf(r.subject) }">
                    <b>{{ r.subject }}</b>
                    <small v-if="r.teacher"><UserOutlined /> {{ r.teacher }}</small>
                    <small v-if="r.room"><EnvironmentOutlined /> {{ r.room }}</small>
                    <span v-if="isNow(r)" class="tl__now">Ahora</span>
                </div>
            </div>
        </div>
    </MobileLayout>
</template>

<style scoped>
.days { display: flex; gap: 8px; padding: 8px 16px 4px; overflow-x: auto; scrollbar-width: none; }
.days__c { position: relative; flex: 1; min-width: 54px; height: 68px; border-radius: 18px; border: 0; background: var(--m-surface); box-shadow: var(--m-shadow); display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 2px; font-family: inherit; cursor: pointer; color: var(--m-on-var); transition: transform .15s; }
.days__c small { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.days__c b { font-size: 19px; font-weight: 800; color: var(--m-on); }
.days__c.today::after { content: ''; position: absolute; bottom: 7px; width: 6px; height: 6px; border-radius: 50%; background: #2e9b43; }
.days__c.on { background: linear-gradient(160deg, #2e9b43, #12a4a0); color: rgba(255, 255, 255, .85); transform: translateY(-2px); box-shadow: 0 12px 22px -12px rgba(46, 155, 67, .9); }
.days__c.on b { color: #fff; }
.days__c.on.today::after { background: #fff; }
.hd { margin: 16px 18px 8px; font-size: 22px; font-weight: 800; letter-spacing: -.02em; color: var(--m-on); }
.hd small { font-size: 13px; font-weight: 700; color: #fff; background: #2e9b43; padding: 2px 10px; border-radius: 99px; margin-left: 4px; vertical-align: middle; }
.empty { display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 10px 16px; padding: 40px 20px; color: var(--m-on-var); background: var(--m-surface); border-radius: 24px; box-shadow: var(--m-shadow); }
.empty .anticon { font-size: 28px; color: #2e9b43; width: 60px; height: 60px; border-radius: 18px; display: grid; place-items: center; background: #ddf3e5; }
.empty b { font-weight: 700; font-size: 15px; }
.tl { padding: 4px 16px 28px; display: flex; flex-direction: column; gap: 10px; }
.tl__r { display: flex; gap: 12px; align-items: stretch; }
.tl__t { width: 48px; flex: none; display: flex; flex-direction: column; padding-top: 12px; line-height: 1.2; text-align: right; }
.tl__t b { font-size: 14px; font-weight: 800; }
.tl__t small { font-size: 11.5px; font-weight: 600; color: var(--m-on-var); }
.tl__c { position: relative; flex: 1; min-width: 0; border-radius: 18px; padding: 12px 14px 12px 18px; background: var(--m-surface); box-shadow: var(--m-shadow); display: flex; flex-direction: column; gap: 3px; overflow: hidden; }
.tl__c::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: var(--c); }
.tl__c::after { content: ''; position: absolute; right: -30px; top: -30px; width: 90px; height: 90px; border-radius: 50%; background: color-mix(in srgb, var(--c) 10%, transparent); }
.tl__c b { font-size: 15px; font-weight: 800; color: var(--m-on); }
.tl__c small { font-size: 12.5px; font-weight: 500; color: var(--m-on-var); display: flex; gap: 6px; align-items: center; }
.tl__c small .anticon { color: var(--c); }
.tl__c.now { background: color-mix(in srgb, var(--c) 8%, #fff); box-shadow: 0 0 0 2px var(--c), 0 14px 26px -16px var(--c); }
.tl__now { position: absolute; z-index: 1; top: 10px; right: 12px; font-size: 11px; font-weight: 800; color: #fff; background: var(--c); padding: 3px 10px; border-radius: 99px; }
.tl__brk { flex: 1; border-radius: 18px; border: 2px dashed #f6c47a; background: #fff8ec; padding: 11px 14px; font-size: 13px; font-weight: 700; color: #b35f00; display: flex; gap: 8px; align-items: center; }
</style>
