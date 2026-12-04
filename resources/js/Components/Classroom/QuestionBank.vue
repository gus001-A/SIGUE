<script setup>
/**
 * Banco de preguntas: exámenes anteriores del docente (en todos sus grupos) para copiar
 * preguntas a un examen nuevo. Se eligen una por una o todas las de un examen.
 */
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { DatabaseOutlined, SearchOutlined, CheckOutlined, PlusOutlined, FormOutlined, InboxOutlined, LoadingOutlined } from '@ant-design/icons-vue';
import SgModal from '@/Components/SgModal.vue';

const props = defineProps({ open: Boolean, classId: Number, excludeId: { type: Number, default: null } });
const emit = defineEmits(['update:open', 'add']);

const TYPE = { multiple: 'Opción múltiple', checkbox: 'Casillas', dropdown: 'Desplegable', truefalse: 'Verdadero o falso', short: 'Respuesta corta',
    paragraph: 'Pregunta abierta', number: 'Respuesta numérica', file: 'Subir archivo', scale: 'Escala lineal' };
const mine = ref([]);   // exámenes anteriores del docente
const bank = ref([]);   // Banco de preguntas de SIGUE agrupado por tema
const src = ref('mios');
const exams = computed(() => (src.value === 'mios' ? mine.value : bank.value));
const loading = ref(false);
const search = ref('');
const current = ref(null);
const picked = ref(new Set());

watch(() => props.open, async (v) => {
    if (!v) return;
    picked.value = new Set();
    loading.value = true;
    try {
        const [{ data }, b] = await Promise.all([
            axios.get(route('docente.examenes.banco', props.classId)),
            axios.get(route('banco.preguntas', { clase: props.classId })).catch(() => ({ data: { items: [] } })),
        ]);
        mine.value = data.filter((e) => e.id !== props.excludeId);
        // La justificación del banco se copia como comentario de la pregunta
        const byTopic = {};
        for (const it of b.data.items ?? []) {
            (byTopic[it.topic] ??= { id: 'b:' + it.topic, title: it.topic, subject: it.subject, group: 'Banco SIGUE', created: 'Banco de preguntas', points: 0, questions: [] })
                .questions.push({ ...it.question, feedback: it.justification, _bank: it.id });
        }
        bank.value = Object.values(byTopic).map((e) => ({ ...e, count: e.questions.length, points: e.questions.reduce((t, q) => t + (Number(q.points) || 0), 0) }));
        src.value = mine.value.length || !bank.value.length ? 'mios' : 'banco';
        current.value = exams.value[0]?.id ?? null;
    } finally { loading.value = false; }
});
const shown = computed(() => {
    const s = search.value.trim().toLowerCase();
    if (!s) return exams.value;
    return exams.value.filter((e) => e.title.toLowerCase().includes(s) || e.questions.some((q) => q.title.toLowerCase().includes(s)));
});
const exam = computed(() => exams.value.find((e) => e.id === current.value));
const key = (e, q) => `${e.id}:${q.id}`;
const toggle = (e, q) => { const k = key(e, q); const s = new Set(picked.value); s.has(k) ? s.delete(k) : s.add(k); picked.value = s; };
const allOn = computed(() => exam.value && exam.value.questions.every((q) => picked.value.has(key(exam.value, q))));
function toggleAll() {
    const s = new Set(picked.value);
    for (const q of exam.value.questions) allOn.value ? s.delete(key(exam.value, q)) : s.add(key(exam.value, q));
    picked.value = s;
}
const count = computed(() => picked.value.size);
const matches = (q) => !search.value.trim() || q.title.toLowerCase().includes(search.value.trim().toLowerCase());

/** Copia las preguntas elegidas con identificadores nuevos (también los de sus opciones). */
function add() {
    const uid = (n = 10) => Math.random().toString(36).slice(2, 2 + n) + Date.now().toString(36).slice(-3);
    const out = [];
    const usedBank = [];
    for (const e of [...mine.value, ...bank.value]) {
        for (const q of e.questions) {
            if (!picked.value.has(key(e, q))) continue;
            const c = JSON.parse(JSON.stringify(q));
            if (c._bank) usedBank.push(c._bank);
            delete c._bank;
            c.id = uid();
            if (c.type !== 'truefalse' && Array.isArray(c.options)) {
                const map = {};
                c.options = c.options.map((o) => { const n = uid(8); map[o.id] = n; return { ...o, id: n }; });
                c.correct = (c.correct ?? []).map((id) => map[id]).filter(Boolean);
            }
            out.push(c);
        }
    }
    emit('add', out);
    if (usedBank.length) axios.post(route('banco.usado'), { questions: usedBank }).catch(() => {});
    emit('update:open', false);
}
</script>

<template>
    <SgModal :open="open" title="Reutilizar preguntas" subtitle="De tus exámenes anteriores o del Banco de preguntas de SIGUE (por materia y tema)" :icon="DatabaseOutlined"
        color="linear-gradient(135deg, #7c4ddb, #12a4a0)" width="min(1100px, 96vw)" :ok-text="count ? `Agregar ${count} pregunta${count === 1 ? '' : 's'}` : 'Agregar'" :ok-icon="PlusOutlined"
        :ok-disabled="!count" @update:open="emit('update:open', $event)" @ok="add">
        <a-segmented v-if="!loading" v-model:value="src" block class="qbk__src" :options="[{ value: 'mios', label: `Mis exámenes (${mine.length})` }, { value: 'banco', label: `Banco SIGUE de la materia (${bank.reduce((t, e) => t + e.count, 0)})` }]"
            @change="current = exams[0]?.id ?? null" />
        <div v-if="loading" class="qbk__empty"><LoadingOutlined /> Cargando preguntas…</div>
        <div v-else-if="!exams.length" class="qbk__empty"><InboxOutlined />
            <template v-if="src === 'mios'"><b>Aún no tienes otros exámenes</b><span>Cuando crees exámenes, aquí podrás reutilizar sus preguntas.</span></template>
            <template v-else><b>El banco aún no tiene preguntas de esta materia</b><span>Puedes agregarlas desde «Banco de recursos» → Agregar preguntas.</span></template>
        </div>
        <div v-else class="qbk">
            <aside class="qbk__list">
                <label class="qbk__search"><SearchOutlined /><input v-model="search" placeholder="Buscar examen o pregunta" /></label>
                <button v-for="e in shown" :key="e.id" type="button" class="qbk__ex" :class="{ on: e.id === current }" @click="current = e.id">
                    <span class="qbk__ic"><FormOutlined /></span>
                    <span class="qbk__t"><b>{{ e.title }}</b><small>{{ e.subject }} · {{ e.group }} · {{ e.count }} preguntas</small></span>
                    <em v-if="[...picked].some((k) => k.startsWith(e.id + ':'))">{{ [...picked].filter((k) => k.startsWith(e.id + ':')).length }}</em>
                </button>
            </aside>
            <section v-if="exam" class="qbk__qs">
                <header>
                    <div><b>{{ exam.title }}</b><small>{{ exam.created }} · {{ exam.points }} puntos</small></div>
                    <a-button size="small" shape="round" @click="toggleAll"><CheckOutlined /> {{ allOn ? 'Quitar todas' : 'Elegir todas' }}</a-button>
                </header>
                <button v-for="(q, i) in exam.questions" v-show="matches(q)" :key="q.id" type="button" class="qbk__q" :class="{ on: picked.has(key(exam, q)) }" @click="toggle(exam, q)">
                    <span class="qbk__ck"><CheckOutlined /></span>
                    <span class="qbk__qt">
                        <b>{{ i + 1 }}. {{ q.title }}</b>
                        <small>{{ TYPE[q.type] ?? q.type }} · {{ q.points }} pt{{ Number(q.points) === 1 ? '' : 's' }}</small>
                        <span v-if="q.options?.length" class="qbk__ops">
                            <i v-for="o in q.options" :key="o.id" :class="{ ok: (q.correct ?? []).includes(o.id) }">{{ o.label }}</i>
                        </span>
                    </span>
                </button>
            </section>
        </div>
    </SgModal>
</template>

<style scoped>
.qbk { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 16px; min-height: 420px; }
.qbk__src { margin-bottom: 12px; }
.qbk__empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 50px; color: #6b6480; text-align: center; }
.qbk__empty .anticon { font-size: 30px; color: #b6aecb; }
.qbk__empty b { color: #1f1b2e; }
.qbk__list { display: flex; flex-direction: column; gap: 6px; max-height: 60vh; overflow-y: auto; padding-right: 4px; }
.qbk__search { display: flex; align-items: center; gap: 8px; padding: 0 12px; height: 42px; border-radius: 12px; background: #f4f1fb; color: #6b6480; margin-bottom: 4px; }
.qbk__search input { flex: 1; border: 0; outline: 0; background: none; font: inherit; }
.qbk__ex { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 14px; border: 1.5px solid transparent; background: #fff; text-align: left; font: inherit; cursor: pointer; }
.qbk__ex:hover { background: #f8f6fd; }
.qbk__ex.on { border-color: #7c4ddb; background: #f3effc; }
.qbk__ic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); flex: none; }
.qbk__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.qbk__t b { font-size: 13.5px; color: #1f1b2e; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qbk__t small { font-size: 11.5px; color: #6b6480; }
.qbk__ex em { font-style: normal; font-size: 11px; font-weight: 800; color: #fff; background: #2e9b43; padding: 2px 8px; border-radius: 99px; }
.qbk__qs { display: flex; flex-direction: column; gap: 8px; max-height: 60vh; overflow-y: auto; padding: 4px; }
.qbk__qs header { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 6px; border-bottom: 1px solid #ece7f8; }
.qbk__qs header div { display: flex; flex-direction: column; }
.qbk__qs header b { font-size: 16px; color: #1f1b2e; }
.qbk__qs header small { font-size: 12px; color: #6b6480; }
.qbk__q { display: flex; gap: 12px; padding: 12px 14px; border-radius: 14px; border: 1.5px solid #e6e1f2; background: #fff; text-align: left; font: inherit; cursor: pointer; transition: all .15s; }
.qbk__q:hover { border-color: #c7b6f2; }
.qbk__q.on { border-color: #2e9b43; background: #f1faf3; }
.qbk__ck { width: 22px; height: 22px; border-radius: 7px; border: 2px solid #c9c2da;  color: transparent; flex: none; margin-top: 1px; font-size: 12px; display: inline-flex !important; align-items: center; justify-content: center; text-align: center; line-height: 1; }
.qbk__q.on .qbk__ck { background: #2e9b43; border-color: #2e9b43; color: #fff; }
.qbk__qt { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.qbk__qt b { font-size: 14px; color: #1f1b2e; font-weight: 700; }
.qbk__qt small { font-size: 12px; color: #6b5a9a; font-weight: 600; }
.qbk__ops { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 3px; }
.qbk__ops i { font-style: normal; font-size: 11.5px; padding: 2px 8px; border-radius: 99px; background: #f1eef8; color: #4b4560; }
.qbk__ops i.ok { background: #dcf3e2; color: #1f7a34; font-weight: 700; }
@media (max-width: 800px) { .qbk { grid-template-columns: 1fr; } }
</style>
