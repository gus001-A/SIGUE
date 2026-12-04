<script setup>
/**
 * App del docente · Calificaciones de una clase:
 *  - Elegir el periodo.
 *  - Configurar cómo se califica: criterios (nombre, tipo, de dónde sale la nota y peso), que deben sumar 100 %.
 *  - Ver la calificación de cada alumno, capturar los criterios manuales y publicar el periodo.
 */
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    SettingOutlined, PlusOutlined, DeleteOutlined, SaveOutlined, CheckCircleFilled, WarningFilled, SendOutlined, LockOutlined,
    EditOutlined, CloseOutlined, ThunderboltOutlined, TeamOutlined, RightOutlined,
} from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import MDialog from '@/Components/App/MDialog.vue';
import { ripple as vRipple, initials } from '@/lib/ripple';
import { message } from '@/lib/notify';
import { num, gradeColor } from '@/lib/format';

const props = defineProps({
    course: Object, students: { type: Array, default: () => [] }, periods: { type: Array, default: () => [] }, periodId: [Number, null],
    evaluation: { type: Object, default: null }, options: Object, section: String,
});
const PALETTE = ['#1d7fc9', '#7c4ddb', '#f39200', '#12a4a0', '#e0457b', '#2e9b43', '#e8533b', '#3f51b5'];
const SOURCE_HINT = { manual: 'Tú capturas la calificación', tareas: 'Promedio de las tareas y exámenes ligados', asistencia: 'Sale del pase de lista' };
const closed = computed(() => !!props.evaluation?.is_closed);
const period = computed(() => props.periods.find((p) => p.value === props.periodId));
const goPeriod = (id) => router.get(route('app.docente.evaluacion', props.course.id), { period_id: id }, { preserveScroll: true });

// ---- Criterios ----
const toRows = () => (props.evaluation?.criteria ?? []).map((c) => ({ ...c, weight: Number(c.weight) }));
const crit = ref(toRows());
watch(() => props.evaluation, () => { crit.value = toRows(); editing.value = !crit.value.length; });
const editing = ref(!crit.value.length);
const sum = computed(() => Math.round(crit.value.reduce((t, c) => t + (Number(c.weight) || 0), 0) * 100) / 100);
const sumOk = computed(() => Math.abs(sum.value - 100) < 0.001);
const addCrit = () => crit.value.push({ id: null, name: '', type: 'tareas', source: 'tareas', weight: Math.max(0, 100 - sum.value) || 10 });
const PRESETS = [
    { l: 'Tareas, examen y asistencia', c: [['Tareas', 'tareas', 'tareas', 40], ['Examen', 'examenes', 'tareas', 40], ['Asistencia', 'asistencia', 'asistencia', 20]] },
    { l: 'Tareas, proyecto, examen y participación', c: [['Tareas', 'tareas', 'tareas', 30], ['Proyecto', 'proyectos', 'tareas', 20], ['Examen', 'examenes', 'tareas', 40], ['Participación', 'participacion', 'manual', 10]] },
];
function preset(p) {
    const old = crit.value;
    crit.value = p.c.map(([name, type, source, weight], i) => ({ id: old[i]?.id ?? null, name, type, source, weight }));
}
function onType(c) {
    // Sugerencia: asistencia sale del pase de lista; tareas, exámenes, proyectos y actividades del promedio de lo ligado
    if (c.type === 'asistencia') c.source = 'asistencia';
    else if (['tareas', 'examenes', 'proyectos', 'actividades'].includes(c.type) && c.source === 'asistencia') c.source = 'tareas';
    if (!c.name) c.name = props.options.criterionTypes.find((t) => t.value === c.type)?.label ?? '';
}
const saving = ref(false);
function saveCrit() {
    if (crit.value.some((c) => !c.name.trim())) { message.warning('Cada criterio necesita nombre.'); return; }
    if (!sumOk.value) { message.warning(`Los pesos deben sumar 100 % (ahora suman ${sum.value} %).`); return; }
    saving.value = true;
    router.put(route('docente.evaluacion.criterios', [props.course.id, props.periodId]), { criteria: crit.value }, {
        preserveScroll: true, onSuccess: () => (editing.value = false),
        onError: (e) => message.error(Object.values(e)[0] ?? 'No se pudo guardar.'), onFinish: () => (saving.value = false),
    });
}
function cancelEdit() { crit.value = toRows(); editing.value = !crit.value.length; }

// ---- Alumnos ----
const savedCrit = computed(() => (props.evaluation?.criteria ?? []).map((c, i) => ({ ...c, color: PALETTE[i % PALETTE.length] })));
const row = (s) => props.evaluation?.matrix?.[s.id] ?? { criteria: {}, computed: null, published: null };
const grade = (s) => row(s).computed;
const graded = computed(() => props.students.filter((s) => grade(s) != null));
const avg = computed(() => (graded.value.length ? graded.value.reduce((t, s) => t + grade(s), 0) / graded.value.length : null));
const passing = 6;
const failing = computed(() => graded.value.filter((s) => grade(s) < passing).length);
const publishedCount = computed(() => props.students.filter((s) => row(s).is_published).length);
const hasManual = computed(() => savedCrit.value.some((c) => c.source === 'manual'));

const sheet = ref(null);  // alumno abierto
const draft = ref({});
function openStudent(s) {
    sheet.value = s;
    draft.value = Object.fromEntries(savedCrit.value.filter((c) => c.source === 'manual').map((c) => [c.id, row(s).criteria?.[c.id] ?? null]));
}
const idx = computed(() => props.students.findIndex((s) => s.id === sheet.value?.id));
const step = (d) => { const n = props.students[idx.value + d]; if (n) { saveStudent(false); openStudent(n); } };
function saveStudent(close = true) {
    const s = sheet.value;
    if (!s) return;
    const grades = Object.entries(draft.value).map(([cid, v]) => ({ student_id: s.id, criterion_id: Number(cid), score: v === '' || v == null ? null : Number(v) }));
    if (grades.some((g) => g.score != null && (g.score < 0 || g.score > 10))) { message.warning('Las calificaciones van de 0 a 10.'); return; }
    const changed = grades.some((g) => String(g.score ?? '') !== String(row(s).criteria?.[g.criterion_id] ?? ''));
    if (!changed) { if (close) sheet.value = null; return; }
    router.put(route('docente.evaluacion.calificaciones', [props.course.id, props.periodId]), { grades }, {
        preserveScroll: true, preserveState: true, only: ['evaluation', 'flash'],
        onSuccess: () => { if (close) sheet.value = null; },
        onError: (e) => message.error(Object.values(e)[0] ?? 'No se pudo guardar.'),
    });
}

const pub = ref({ open: false, sending: false });
function publish() {
    pub.value.sending = true;
    router.post(route('docente.evaluacion.publicar', [props.course.id, props.periodId]), {}, {
        preserveScroll: true, onFinish: () => (pub.value = { open: false, sending: false }),
    });
}
</script>

<template>
    <MobileLayout title="Calificaciones" :subtitle="`${course.subject} · ${course.group}`" :back="route('app.docente.clase', course.id)" tint="#7c4ddb">
        <div class="ev">
            <!-- Periodos -->
            <nav class="pr">
                <button v-for="p in periods" :key="p.value" v-ripple type="button" class="pr__i" :class="{ on: p.value === periodId }" @click="goPeriod(p.value)">
                    {{ p.label }}<LockOutlined v-if="p.is_closed" />
                </button>
            </nav>
            <p v-if="closed" class="warn"><LockOutlined /> {{ period?.label }} está cerrado: solo el personal académico puede modificarlo.</p>

            <!-- Cómo se califica -->
            <section class="card">
                <header class="card__h">
                    <span class="card__ic"><SettingOutlined /></span>
                    <div><b>Cómo se califica</b><small>{{ period?.label }} · los pesos deben sumar 100 %</small></div>
                    <button v-if="!editing && !closed" v-ripple type="button" class="ib" @click="editing = true"><EditOutlined /></button>
                </header>

                <template v-if="!editing">
                    <div v-if="savedCrit.length" class="stack"><i v-for="c in savedCrit" :key="c.id" :style="{ width: c.weight + '%', background: c.color }"><span v-if="c.weight >= 12">{{ c.weight }}%</span></i></div>
                    <div v-for="c in savedCrit" :key="c.id" class="cr" :style="{ '--c': c.color }">
                        <i class="cr__dot" />
                        <span class="cr__t"><b>{{ c.name }}</b><small>{{ SOURCE_HINT[c.source] }}</small></span>
                        <em>{{ c.weight }}%</em>
                    </div>
                    <p v-if="!savedCrit.length" class="empty">Aún no configuras cómo se califica este periodo.</p>
                </template>

                <template v-else>
                    <div class="presets">
                        <small><ThunderboltOutlined /> Rápido:</small>
                        <button v-for="p in PRESETS" :key="p.l" type="button" @click="preset(p)">{{ p.l }}</button>
                    </div>
                    <div v-for="(c, i) in crit" :key="i" class="ce" :style="{ '--c': PALETTE[i % PALETTE.length] }">
                        <div class="ce__row">
                            <input v-model="c.name" class="ce__name" maxlength="80" placeholder="Nombre (ej. Tareas)" />
                            <label class="ce__w"><input v-model.number="c.weight" type="number" inputmode="decimal" min="1" max="100" /><span>%</span></label>
                            <button type="button" class="ce__x" title="Quitar" @click="crit.splice(i, 1)"><DeleteOutlined /></button>
                        </div>
                        <div class="ce__row">
                            <label class="ce__sel"><small>Tipo</small>
                                <select v-model="c.type" @change="onType(c)"><option v-for="t in options.criterionTypes" :key="t.value" :value="t.value">{{ t.label }}</option></select>
                            </label>
                            <label class="ce__sel"><small>La calificación sale de</small>
                                <select v-model="c.source"><option v-for="t in options.criterionSources" :key="t.value" :value="t.value">{{ t.label }}</option></select>
                            </label>
                        </div>
                    </div>
                    <button v-ripple type="button" class="add" @click="addCrit"><PlusOutlined /> Agregar criterio</button>
                    <div class="sum" :class="{ ok: sumOk }">
                        <div class="sum__bar"><i :style="{ width: Math.min(100, sum) + '%' }" /></div>
                        <span><component :is="sumOk ? CheckCircleFilled : WarningFilled" /> Suman {{ sum }} %{{ sumOk ? '' : ` · faltan ${Math.round((100 - sum) * 100) / 100} %` }}</span>
                    </div>
                    <div class="acts">
                        <button v-if="savedCrit.length" v-ripple type="button" class="btn out" @click="cancelEdit"><CloseOutlined /> Cancelar</button>
                        <button v-ripple type="button" class="btn fill" :disabled="saving || !crit.length" @click="saveCrit"><SaveOutlined /> Guardar</button>
                    </div>
                    <p class="tip">Las tareas y exámenes se ligan a un criterio desde la computadora, en «Cuenta para la evaluación» al crearlos.</p>
                </template>
            </section>

            <!-- Calificaciones del grupo -->
            <section v-if="savedCrit.length" class="card">
                <header class="card__h">
                    <span class="card__ic g"><TeamOutlined /></span>
                    <div><b>Calificaciones del grupo</b><small>{{ hasManual ? 'Toca un alumno para capturar sus calificaciones' : 'Se calculan solas con tareas y asistencia' }}</small></div>
                </header>
                <div class="kp">
                    <span><b :style="{ color: avg != null ? gradeColor(avg) : '#94a3b8' }">{{ avg != null ? num(avg, 1) : '—' }}</b>Promedio</span>
                    <span><b>{{ graded.length - failing }}</b>Aprobados</span>
                    <span><b :style="{ color: failing ? '#e3262b' : undefined }">{{ failing }}</b>En riesgo</span>
                    <span><b>{{ publishedCount }}</b>Publicadas</span>
                </div>
                <button v-for="s in students" :key="s.id" v-ripple type="button" class="st" @click="openStudent(s)">
                    <span class="av"><img v-if="s.photo_url" :src="s.photo_url" alt="" /><template v-else>{{ initials(s.list_name) }}</template></span>
                    <span class="st__t"><b>{{ s.list_name }}</b>
                        <span class="st__cr"><i v-for="c in savedCrit" :key="c.id" :style="{ background: c.color }">{{ row(s).criteria?.[c.id] != null ? num(row(s).criteria[c.id], 1) : '—' }}</i></span>
                    </span>
                    <span class="st__g" :style="{ '--g': grade(s) != null ? gradeColor(grade(s)) : '#94a3b8' }">{{ grade(s) != null ? num(grade(s), 1) : '—' }}<small v-if="row(s).is_published">publicada</small></span>
                    <RightOutlined class="st__go" />
                </button>
                <button v-if="!closed && sumOk" v-ripple type="button" class="btn fill pub" @click="pub.open = true"><SendOutlined /> Publicar calificaciones de {{ period?.label }}</button>
            </section>
        </div>

        <!-- Hoja de un alumno -->
        <template #sheet>
            <Transition name="fade"><div v-if="sheet" class="scrim" @click="saveStudent()" /></Transition>
            <Transition name="up">
                <section v-if="sheet" class="sh">
                    <header class="sh__h">
                        <button v-ripple type="button" class="ib" :disabled="idx <= 0" @click="step(-1)"><RightOutlined style="transform: rotate(180deg)" /></button>
                        <span class="av"><img v-if="sheet.photo_url" :src="sheet.photo_url" alt="" /><template v-else>{{ initials(sheet.list_name) }}</template></span>
                        <span class="sh__who"><b>{{ sheet.list_name }}</b><small>Calificación: {{ grade(sheet) != null ? num(grade(sheet), 1) : '—' }}</small></span>
                        <button v-ripple type="button" class="ib" :disabled="idx >= students.length - 1" @click="step(1)"><RightOutlined /></button>
                    </header>
                    <div v-for="c in savedCrit" :key="c.id" class="sc" :style="{ '--c': c.color }">
                        <span class="sc__t"><b>{{ c.name }} <em>{{ c.weight }}%</em></b><small>{{ SOURCE_HINT[c.source] }}</small></span>
                        <input v-if="c.source === 'manual'" v-model="draft[c.id]" type="number" inputmode="decimal" min="0" max="10" step="0.1" placeholder="—" :disabled="closed" class="sc__in" />
                        <b v-else class="sc__v">{{ row(sheet).criteria?.[c.id] != null ? num(row(sheet).criteria[c.id], 1) : '—' }}</b>
                    </div>
                    <div class="acts">
                        <button v-ripple type="button" class="btn out" @click="sheet = null">Cerrar</button>
                        <button v-if="hasManual && !closed" v-ripple type="button" class="btn fill" @click="saveStudent()"><SaveOutlined /> Guardar</button>
                    </div>
                </section>
            </Transition>
        </template>

        <MDialog v-model:open="pub.open" :title="`¿Publicar ${period?.label}?`" :loading="pub.sending" ok-text="Publicar"
            text="Se guardará la calificación final de cada alumno con su cálculo actual y se avisará a alumnos y tutores. Puedes volver a publicar si cambias algo." @ok="publish" />
    </MobileLayout>
</template>

<style scoped>
.ev { padding: 6px 14px 40px; display: flex; flex-direction: column; gap: 12px; }
.pr { display: flex; gap: 6px; overflow-x: auto; }
.pr__i { flex: none; display: inline-flex; gap: 6px; align-items: center; border: 0; border-radius: 99px; padding: 9px 16px; font-weight: 800; font-size: 13px; cursor: pointer;
    background: var(--m-surface); color: var(--m-on-var); box-shadow: var(--m-shadow); }
.pr__i.on { background: linear-gradient(135deg, #7c4ddb, #5b3bb3); color: #fff; }
.warn { margin: 0; padding: 10px 14px; border-radius: 14px; background: #fff4e3; color: #8a4b00; font-size: 13px; font-weight: 600; display: flex; gap: 8px; align-items: center; }
.card { background: var(--m-surface); border-radius: 22px; padding: 16px; box-shadow: var(--m-shadow); display: flex; flex-direction: column; gap: 10px; }
.card__h { display: flex; align-items: center; gap: 12px; }
.card__h > div { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.card__h b { font-size: 16px; font-weight: 800; }
.card__h small { font-size: 12px; color: var(--m-on-var); }
.card__ic { width: 40px; height: 40px; border-radius: 13px; display: grid; place-items: center; color: #fff; font-size: 17px; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); flex: none; }
.card__ic.g { background: linear-gradient(135deg, #2e9b43, #12a4a0); }
.ib { width: 40px; height: 40px; border-radius: 12px; border: 0; background: #f3effc; color: #7c4ddb; font-size: 16px; display: grid; place-items: center; cursor: pointer; flex: none; }
.ib:disabled { opacity: .35; }
.stack { display: flex; height: 24px; border-radius: 10px; overflow: hidden; gap: 2px; }
.stack i { display: grid; place-items: center; }
.stack span { font-size: 11px; font-weight: 800; color: #fff; font-style: normal; }
.cr { display: flex; align-items: center; gap: 10px; padding: 8px 4px; }
.cr__dot { width: 12px; height: 12px; border-radius: 4px; background: var(--c); flex: none; }
.cr__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.cr__t b { font-size: 14px; }
.cr__t small { font-size: 12px; color: var(--m-on-var); }
.cr em { font-style: normal; font-weight: 800; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); padding: 4px 10px; border-radius: 99px; font-size: 13px; }
.empty { margin: 0; text-align: center; color: var(--m-on-var); padding: 10px; }
.presets { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.presets small { font-size: 12px; font-weight: 800; color: #f39200; display: inline-flex; gap: 4px; align-items: center; }
.presets button { border: 1.5px solid #e3d9fa; background: #faf8ff; color: #5b3bb3; border-radius: 99px; padding: 6px 11px; font-size: 12px; font-weight: 700; cursor: pointer; }
.ce { border-radius: 16px; padding: 10px; background: color-mix(in srgb, var(--c) 6%, #fff); border-left: 5px solid var(--c); display: flex; flex-direction: column; gap: 8px; }
.ce__row { display: flex; gap: 8px; align-items: flex-end; }
.ce__name { flex: 1; min-width: 0; height: 44px; border: 1.5px solid var(--m-outline-var); border-radius: 12px; padding: 0 12px; font: inherit; font-size: 15px; font-weight: 700; outline: 0; background: #fff; }
.ce__name:focus, .ce__w:focus-within, .ce__sel select:focus { border-color: var(--c); }
.ce__w { display: flex; align-items: center; height: 44px; border: 1.5px solid var(--m-outline-var); border-radius: 12px; padding: 0 10px; background: #fff; }
.ce__w input { width: 46px; border: 0; outline: 0; font: inherit; font-size: 16px; font-weight: 800; text-align: right; color: var(--c); background: none; }
.ce__w span { font-weight: 800; color: var(--m-on-var); }
.ce__x { width: 44px; height: 44px; border-radius: 12px; border: 0; background: #fdeaea; color: #c81e24; cursor: pointer; flex: none; }
.ce__sel { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.ce__sel small { font-size: 11px; font-weight: 800; color: var(--m-on-var); }
.ce__sel select { height: 40px; border: 1.5px solid var(--m-outline-var); border-radius: 10px; padding: 0 8px; font: inherit; font-size: 13px; background: #fff; outline: 0; width: 100%; }
.add { height: 46px; border: 2px dashed #c9bdf0; border-radius: 14px; background: none; color: #5b3bb3; font-weight: 800; cursor: pointer; display: inline-flex; gap: 8px; align-items: center; justify-content: center; }
.sum { display: flex; flex-direction: column; gap: 6px; }
.sum__bar { height: 10px; border-radius: 99px; background: #f1eef8; overflow: hidden; }
.sum__bar i { display: block; height: 100%; border-radius: 99px; background: #f39200; transition: width .3s; }
.sum.ok .sum__bar i { background: #2e9b43; }
.sum span { font-size: 13px; font-weight: 800; color: #b35f00; display: inline-flex; gap: 6px; align-items: center; }
.sum.ok span { color: #1f7a34; }
.acts { display: flex; gap: 10px; }
.btn { flex: 1; height: 48px; border: 0; border-radius: 15px; font-size: 14.5px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
.btn.out { background: #f3effc; color: #5b3bb3; }
.btn.fill { color: #fff; background: linear-gradient(135deg, #7c4ddb, #5b3bb3); box-shadow: 0 10px 20px -12px rgba(124, 77, 219, .95); }
.btn:disabled { opacity: .5; }
.btn.pub { margin-top: 6px; background: linear-gradient(135deg, #2e9b43, #1f7a34); box-shadow: 0 10px 20px -12px rgba(46, 155, 67, .95); }
.tip { margin: 0; font-size: 12px; color: var(--m-on-var); }
.kp { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
.kp span { display: flex; flex-direction: column; align-items: center; padding: 8px 4px; border-radius: 14px; background: var(--m-surface-1); font-size: 10.5px; font-weight: 800; color: var(--m-on-var); text-transform: uppercase; }
.kp b { font-size: 19px; color: var(--m-on); text-transform: none; }
.st { display: flex; align-items: center; gap: 10px; padding: 9px 6px; border: 0; border-top: 1px solid #eef2f7; background: none; text-align: left; font: inherit; cursor: pointer; color: var(--m-on); }
.av { width: 38px; height: 38px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); color: #fff; font-size: 12px; font-weight: 800; flex: none; }
.av img { width: 100%; height: 100%; object-fit: cover; }
.st__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.st__t > b { font-size: 13.5px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.st__cr { display: flex; gap: 4px; flex-wrap: wrap; }
.st__cr i { font-style: normal; font-size: 10.5px; font-weight: 800; color: #fff; padding: 1px 7px; border-radius: 99px; }
.st__g { flex: none; display: flex; flex-direction: column; align-items: center; font-size: 18px; font-weight: 800; color: var(--g); min-width: 50px; }
.st__g small { font-size: 9.5px; color: #2e9b43; text-transform: uppercase; }
.st__go { color: var(--m-outline); font-size: 11px; }
.scrim { position: absolute; inset: 0; background: rgba(15, 31, 51, .45); z-index: 20; }
.sh { position: absolute; left: 0; right: 0; bottom: 0; z-index: 21; max-height: 88%; overflow-y: auto; background: var(--m-surface); border-radius: 28px 28px 0 0;
    padding: 16px 16px calc(16px + env(safe-area-inset-bottom)); display: flex; flex-direction: column; gap: 10px; box-shadow: 0 -16px 40px -16px rgba(15, 31, 51, .4); }
.sh__h { display: flex; align-items: center; gap: 10px; padding-bottom: 8px; border-bottom: 1px solid #eef2f7; }
.sh__who { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.sh__who b { font-size: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sh__who small { font-size: 12.5px; color: var(--m-on-var); font-weight: 700; }
.sc { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 14px; background: color-mix(in srgb, var(--c) 7%, #fff); border-left: 5px solid var(--c); }
.sc__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.sc__t b { font-size: 14px; }
.sc__t em { font-style: normal; font-size: 11px; color: var(--c); font-weight: 800; }
.sc__t small { font-size: 11.5px; color: var(--m-on-var); }
.sc__in { width: 80px; height: 46px; border: 2px solid var(--c); border-radius: 12px; text-align: center; font: inherit; font-size: 18px; font-weight: 800; outline: 0; }
.sc__v { font-size: 18px; color: var(--c); min-width: 50px; text-align: center; }
.fade-enter-active, .fade-leave-active { transition: opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.up-enter-active, .up-leave-active { transition: transform .25s cubic-bezier(.2, 0, 0, 1); }
.up-enter-from, .up-leave-to { transform: translateY(100%); }
</style>
