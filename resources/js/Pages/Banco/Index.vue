<script setup>
/**
 * Banco de recursos y de preguntas de SIGUE (compartido entre instituciones).
 * Docente: consulta por materia y tema, sube material y agrega preguntas (con justificación obligatoria).
 * Superadministrador: sube y depura el banco; administra a los depuradores.
 * Depurador del banco: solo consulta, corrige y elimina.
 */
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    DatabaseOutlined, CloudUploadOutlined, PlusOutlined, SearchOutlined, FilePdfOutlined, FileWordOutlined, FileExcelOutlined, FilePptOutlined,
    PlayCircleOutlined, FileImageOutlined, LinkOutlined, FileOutlined, DeleteOutlined, EditOutlined, ReadOutlined, TagOutlined, UserOutlined,
    QuestionCircleOutlined, CheckCircleFilled, BulbOutlined, EyeOutlined, NumberOutlined, FolderOpenOutlined, LoadingOutlined, PaperClipOutlined, StarOutlined,
    SafetyOutlined, MailOutlined, LockOutlined, StopOutlined, CheckOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHead from '@/Components/PageHead.vue';
import StatCard from '@/Components/StatCard.vue';
import SgModal from '@/Components/SgModal.vue';
import SgTable from '@/Components/SgTable.vue';
import QuizBuilder from '@/Components/Classroom/QuizBuilder.vue';
import { confirmDelete, message } from '@/lib/notify';

const props = defineProps({ admin: Boolean, canUpload: Boolean, curators: { type: Array, default: null }, mySubjects: Array, subjects: Array, kinds: Array, stats: Object });

const KIND = {
    pdf: [FilePdfOutlined, '#e3262b'], word: [FileWordOutlined, '#1d7fc9'], excel: [FileExcelOutlined, '#2e9b43'], powerpoint: [FilePptOutlined, '#f39200'],
    video: [PlayCircleOutlined, '#7c4ddb'], imagen: [FileImageOutlined, '#e0457b'], enlace: [LinkOutlined, '#14a39a'], archivo: [FileOutlined, '#64748b'],
};
const TYPE_LABEL = { multiple: 'Opción múltiple', checkbox: 'Casillas', dropdown: 'Desplegable', truefalse: 'Verdadero o falso', short: 'Respuesta corta',
    paragraph: 'Pregunta abierta', number: 'Respuesta numérica', file: 'Subir archivo', scale: 'Escala lineal' };

// ---------------- Filtros ----------------
const tab = ref('recursos');
const subjectOptions = computed(() => {
    const set = new Set([...props.mySubjects.map((s) => s.value), ...props.subjects]);
    return [...set].sort().map((v) => ({ value: v, label: v }));
});
// Sin filtros arriba: se carga todo y se filtra con los filtros al pie de cada tabla
const f = ref({ materia: null, tema: null, tipo: null, buscar: '', mios: false });
const topics = ref([]);
async function loadTopics(materia, target = topics) {
    target.value = [];
    if (!materia) return;
    const { data } = await axios.get(route('banco.temas', { materia }));
    target.value = data;
}
watch(() => f.value.materia, (m) => { f.value.tema = null; loadTopics(m); }, { immediate: true });

const loading = ref(false);
const res = ref({ total: 0, items: [] });
const qs = ref({ total: 0, items: [] });
let timer;
async function load() {
    loading.value = true;
    const p = Object.fromEntries(Object.entries({ ...f.value, mios: f.value.mios ? 1 : null }).filter(([, v]) => v !== null && v !== ''));
    try {
        const [r, q] = await Promise.all([axios.get(route('banco.recursos', p)), axios.get(route('banco.preguntas', p))]);
        res.value = r.data;
        qs.value = q.data;
    } finally { loading.value = false; }
}
watch(f, () => { clearTimeout(timer); timer = setTimeout(load, 250); }, { deep: true, immediate: true });
const reload = () => load();

const sizeLabel = (s) => (!s ? '' : s > 1048576 ? `${(s / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(s / 1024))} KB`);
const ytId = (u) => (String(u ?? '').match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{11})/) ?? [])[1];

// ---------------- Tablas ----------------
const resCols = [
    { title: 'Recurso', key: 'title', icon: FolderOpenOutlined, filterValue: (r) => `${r.title} ${r.description ?? ''}` },
    { title: 'Materia', key: 'subject', dataIndex: 'subject', icon: ReadOutlined, width: 170, filter: 'select' },
    { title: 'Tema', key: 'topic', dataIndex: 'topic', icon: TagOutlined, width: 190, filter: 'select' },
    { title: 'Tipo', key: 'kind', icon: FileOutlined, width: 150, filter: 'select', filterValue: (r) => r.kind_label },
    { title: 'Subido por', key: 'author', icon: UserOutlined, width: 180, filterValue: (r) => r.author },
    { title: 'Usos', key: 'uses', icon: NumberOutlined, width: 80, align: 'center', filter: false },
    { title: 'Acciones', key: 'actions', width: 130, align: 'center' },
];
const qCols = [
    { title: 'Pregunta', key: 'question', icon: QuestionCircleOutlined, filterValue: (q) => q.question.title },
    { title: 'Respuesta', key: 'answer', icon: CheckCircleFilled, width: 170, filter: false },
    { title: 'Justificación', key: 'justification', icon: BulbOutlined, width: 240, filterValue: (q) => q.justification },
    { title: 'Materia', key: 'subject', dataIndex: 'subject', icon: ReadOutlined, width: 150, filter: 'select' },
    { title: 'Tema', key: 'topic', dataIndex: 'topic', icon: TagOutlined, width: 170, filter: 'select' },
    { title: 'Autor', key: 'author', icon: UserOutlined, width: 160, filterValue: (q) => q.author },
    { title: 'Usos', key: 'uses', icon: NumberOutlined, width: 70, align: 'center', filter: false },
    { title: 'Acciones', key: 'actions', width: 110, align: 'center' },
];

// ---------------- Subir recurso ----------------
const rOpen = ref(false);
const rTopics = ref([]);
const rForm = useForm({ subject: null, level: null, topic: '', title: '', description: '', mode: 'archivo', file: null, url: '' });
function newResource() {
    rForm.reset();
    rForm.clearErrors();
    rForm.subject = f.value.materia && props.mySubjects.some((s) => s.value === f.value.materia) ? f.value.materia : (props.mySubjects[0]?.value ?? null);
    rForm.topic = f.value.tema ?? '';
    rOpen.value = true;
}
watch(() => rForm.subject, (m) => { rForm.level = props.mySubjects.find((s) => s.value === m)?.level ?? null; loadTopics(m, rTopics); });
const fileIn = ref(null);
function pickFile(e) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    if (file.size > 50 * 1048576) { message.warning('El archivo puede pesar máximo 50 MB.'); return; }
    rForm.file = file;
    if (!rForm.title) rForm.title = file.name.replace(/\.[^.]+$/, '');
}
function saveResource() {
    rForm.transform(({ mode, file, url, ...d }) => ({ ...d, file: mode === 'archivo' ? file : null, url: mode === 'enlace' ? url : null }))
        .post(route('banco.recursos.store'), { forceFormData: true, preserveScroll: true, onSuccess: () => { rOpen.value = false; reload(); } });
}

// ---------------- Agregar preguntas ----------------
const qOpen = ref(false);
const qTopics = ref([]);
const qForm = useForm({ subject: null, level: null, topic: '', questions: [], just: {} });
function newQuestions() {
    qForm.reset();
    qForm.clearErrors();
    qForm.questions = [];
    qForm.just = {};
    qForm.subject = f.value.materia && props.mySubjects.some((s) => s.value === f.value.materia) ? f.value.materia : (props.mySubjects[0]?.value ?? null);
    qForm.topic = f.value.tema ?? '';
    qOpen.value = true;
}
watch(() => qForm.subject, (m) => { qForm.level = props.mySubjects.find((s) => s.value === m)?.level ?? null; loadTopics(m, qTopics); });
const realQs = computed(() => qForm.questions.filter((q) => q.type !== 'section'));
const missingJust = computed(() => realQs.value.filter((q) => (qForm.just[q.id] ?? '').trim().length < 5).length);
function saveQuestions() {
    if (!realQs.value.length) { message.warning('Agrega al menos una pregunta.'); return; }
    if (missingJust.value) { message.warning('Cada pregunta necesita su justificación.'); return; }
    qForm.transform((d) => ({
        subject: d.subject, level: d.level, topic: d.topic,
        items: realQs.value.map((q) => ({ question: Object.fromEntries(Object.entries(q).filter(([k]) => !k.startsWith('_'))), justification: d.just[q.id] })),
    })).post(route('banco.preguntas.store'), { preserveScroll: true, onSuccess: () => { qOpen.value = false; tab.value = 'preguntas'; reload(); } });
}
const qErr = computed(() => Object.entries(qForm.errors).find(([k]) => k.startsWith('items'))?.[1]);

// ---------------- Depurar ----------------
const removeRes = (r) => confirmDelete({ title: '¿Eliminar el recurso del banco?', content: r.title,
    onOk: () => router.delete(route('banco.recursos.destroy', r.id), { preserveScroll: true, onSuccess: reload }) });
const removeQ = (q) => confirmDelete({ title: '¿Eliminar la pregunta del banco?', content: q.question.title,
    onOk: () => router.delete(route('banco.preguntas.destroy', q.id), { preserveScroll: true, onSuccess: reload }) });
const cls = ref({ open: false, type: 'recurso', id: null, subject: '', topic: '', saving: false, errors: {} });
const reclass = (type, x) => (cls.value = { open: true, type, id: x.id, subject: x.subject, topic: x.topic, saving: false, errors: {},
    title: x.title ?? '', description: x.description ?? '', question: x.question?.title ?? '', justification: x.justification ?? '' });
function saveReclass() {
    const c = cls.value;
    c.saving = true;
    router.put(route('banco.clasificar'), { type: c.type, id: c.id, subject: c.subject, topic: c.topic,
        title: c.title, description: c.description, question: c.question, justification: c.justification }, {
        preserveScroll: true, onSuccess: () => { c.open = false; reload(); }, onError: (e) => (c.errors = e), onFinish: () => (c.saving = false) });
}
const clsErr = (k) => (cls.value.errors?.[k] ? { validateStatus: 'error', help: cls.value.errors[k] } : {});

// ---------------- Depuradores (superadministrador) ----------------
const depOpen = ref(false);
const depForm = useForm({ id: null, name: '', paternal_surname: '', maternal_surname: '', email: '', password: '' });
const depEdit = (u) => { depForm.clearErrors(); Object.assign(depForm, { id: u?.id ?? null, name: u?.name ?? '', paternal_surname: u?.paternal_surname ?? '',
    maternal_surname: u?.maternal_surname ?? '', email: u?.email ?? '', password: '' }); };
function saveDep() {
    const opts = { preserveScroll: true, onSuccess: () => depEdit(null) };
    depForm.id ? depForm.put(route('banco.depuradores.update', depForm.id), opts) : depForm.post(route('banco.depuradores.store'), opts);
}
const toggleDep = (u) => router.put(route('banco.depuradores.update', u.id), { toggle: 1 }, { preserveScroll: true });

const openQ = ref(null);
const correctOf = (q) => {
    if (q.type === 'truefalse') return q.correct?.[0] === 'v' ? 'Verdadero' : q.correct?.[0] === 'f' ? 'Falso' : null;
    if (['multiple', 'checkbox', 'dropdown'].includes(q.type)) return (q.options ?? []).filter((o) => (q.correct ?? []).includes(o.id)).map((o) => o.label).join(', ') || null;
    if (q.type === 'short') return (q.accepted ?? []).join(' / ') || null;
    if (q.type === 'number') return q.answer != null ? String(q.answer) : null;
    return null;
};
</script>

<template>
    <AppLayout title="Banco de recursos">
        <PageHead title="Banco de recursos y preguntas"
            :subtitle="admin && !canUpload ? 'Revisa el material y las preguntas que comparten los docentes: corrige o elimina lo que no sirva o esté mal capturado' : admin ? 'Material y preguntas que comparten los docentes de SIGUE: depura lo que no sirva o esté mal clasificado' : 'Material y preguntas por materia y tema para usar en tu Classroom; comparte lo tuyo con otros docentes'"
            :icon="DatabaseOutlined">
            <template v-if="canUpload || curators" #actions>
                <a-button v-if="curators" size="large" @click="depEdit(null); depOpen = true"><template #icon><SafetyOutlined style="color: #0f5a99" /></template>Depuradores <em class="cnt" style="margin-left: 6px">{{ curators.length }}</em></a-button>
                <template v-if="canUpload">
                <a-button size="large" :disabled="!mySubjects.length" @click="newQuestions"><template #icon><QuestionCircleOutlined style="color: #7c4ddb" /></template>Agregar preguntas</a-button>
                <a-button type="primary" size="large" :disabled="!mySubjects.length" @click="newResource"><template #icon><CloudUploadOutlined /></template>Subir recurso</a-button>
                </template>
            </template>
        </PageHead>

        <div class="sg-stats bk-stats">
            <StatCard label="Recursos" :value="stats.resources" :icon="FolderOpenOutlined" color="indigo" />
            <StatCard label="Preguntas" :value="stats.questions" :icon="QuestionCircleOutlined" color="purple" />
            <StatCard label="Materias" :value="stats.subjects" :icon="ReadOutlined" color="green" />
            <StatCard v-if="canUpload" label="Mis aportaciones" :value="stats.mine" :icon="StarOutlined" color="amber" />
        </div>

        <a-card :bordered="false" class="bk">

            <a-tabs v-model:active-key="tab">
                <template #rightExtra><LoadingOutlined v-if="loading" class="bk__spin" /></template>
                <a-tab-pane key="recursos"><template #tab><span class="sg-tab"><FolderOpenOutlined /> Recursos <em class="cnt">{{ res.total }}</em></span></template>
                    <SgTable :columns="resCols" :data-source="res.items" unit="recursos" :fill="false" :max-height="560" :loading="loading">
                        <template #bodyCell="{ column, record: r }">
                            <template v-if="column.key === 'title'">
                                <div class="tr" :style="{ '--k': KIND[r.kind]?.[1] ?? '#64748b' }">
                                    <a :href="r.url" target="_blank" rel="noopener" class="tr__th">
                                        <img v-if="ytId(r.url)" :src="`https://img.youtube.com/vi/${ytId(r.url)}/default.jpg`" alt="" />
                                        <component :is="KIND[r.kind]?.[0] ?? FileOutlined" v-else />
                                    </a>
                                    <span class="tr__tx"><a :href="r.url" target="_blank" rel="noopener">{{ r.title }}</a><small v-if="r.description">{{ r.description }}</small></span>
                                </div>
                            </template>
                            <template v-else-if="column.key === 'subject'"><span class="tg t1">{{ r.subject }}</span></template>
                            <template v-else-if="column.key === 'topic'"><span class="tg t2">{{ r.topic }}</span></template>
                            <template v-else-if="column.key === 'kind'">
                                <span class="kd" :style="{ '--k': KIND[r.kind]?.[1] ?? '#64748b' }"><component :is="KIND[r.kind]?.[0] ?? FileOutlined" /> {{ r.kind_label }}</span>
                                <small v-if="r.size" class="muted"> · {{ sizeLabel(r.size) }}</small>
                            </template>
                            <template v-else-if="column.key === 'author'"><div class="au"><b>{{ r.author || 'Docente' }}</b><small>{{ r.created }}</small></div></template>
                            <template v-else-if="column.key === 'uses'"><b class="uses">{{ r.uses }}</b></template>
                            <template v-else-if="column.key === 'actions'">
                                <div class="acts">
                                    <a-tooltip title="Abrir"><a :href="r.url" target="_blank" rel="noopener"><a-button size="small" class="sg-ab green"><EyeOutlined /></a-button></a></a-tooltip>
                                    <a-tooltip v-if="admin" title="Editar"><a-button size="small" class="sg-ab blue" @click="reclass('recurso', r)"><EditOutlined /></a-button></a-tooltip>
                                    <a-tooltip v-if="admin || r.mine" title="Eliminar del banco"><a-button size="small" class="sg-ab red" @click="removeRes(r)"><DeleteOutlined /></a-button></a-tooltip>
                                </div>
                            </template>
                        </template>
                    </SgTable>
                    <p v-if="res.total > res.items.length" class="bk__more">Se muestran {{ res.items.length }} de {{ res.total }}. Filtra por materia o tema para encontrar más.</p>
                </a-tab-pane>

                <a-tab-pane key="preguntas"><template #tab><span class="sg-tab"><QuestionCircleOutlined /> Preguntas <em class="cnt">{{ qs.total }}</em></span></template>
                    <SgTable :columns="qCols" :data-source="qs.items" unit="preguntas" :fill="false" :max-height="560" :loading="loading">
                        <template #bodyCell="{ column, record: q }">
                            <template v-if="column.key === 'question'">
                                <div class="qq"><b>{{ q.question.title }}</b><small>{{ TYPE_LABEL[q.question.type] ?? q.question.type }}<template v-if="q.question.options?.length && q.question.type !== 'truefalse'"> · {{ q.question.options.map((o) => o.label).join(' / ') }}</template></small></div>
                            </template>
                            <template v-else-if="column.key === 'answer'"><span class="ans">{{ correctOf(q.question) ?? 'Abierta (la revisa el docente)' }}</span></template>
                            <template v-else-if="column.key === 'justification'">
                                <a-tooltip :title="q.justification" placement="topLeft"><span class="just"><BulbOutlined /> {{ q.justification }}</span></a-tooltip>
                            </template>
                            <template v-else-if="column.key === 'subject'"><span class="tg t1">{{ q.subject }}</span></template>
                            <template v-else-if="column.key === 'topic'"><span class="tg t2">{{ q.topic }}</span></template>
                            <template v-else-if="column.key === 'author'"><div class="au"><b>{{ q.author || 'Docente' }}</b><small>{{ q.created }}</small></div></template>
                            <template v-else-if="column.key === 'uses'"><b class="uses">{{ q.uses }}</b></template>
                            <template v-else-if="column.key === 'actions'">
                                <div class="acts">
                                    <a-tooltip v-if="admin" title="Editar"><a-button size="small" class="sg-ab blue" @click="reclass('pregunta', q)"><EditOutlined /></a-button></a-tooltip>
                                    <a-tooltip v-if="admin || q.mine" title="Eliminar del banco"><a-button size="small" class="sg-ab red" @click="removeQ(q)"><DeleteOutlined /></a-button></a-tooltip>
                                    <span v-if="!admin && !q.mine" class="muted">—</span>
                                </div>
                            </template>
                        </template>
                    </SgTable>
                    <p v-if="qs.total > qs.items.length" class="bk__more">Se muestran {{ qs.items.length }} de {{ qs.total }}. Filtra por materia o tema para encontrar más.</p>
                </a-tab-pane>
            </a-tabs>
        </a-card>

        <!-- ============ Subir recurso ============ -->
        <SgModal v-model:open="rOpen" title="Subir recurso al banco" subtitle="Captura de qué materia y de qué tema es, para que otros docentes lo encuentren"
            :icon="CloudUploadOutlined" color="linear-gradient(135deg, #0f5a99, #14a39a)" width="min(760px, 96vw)" ok-text="Subir al banco" :loading="rForm.processing" @ok="saveResource">
            <a-form layout="vertical" class="sg-grid-2">
                <a-form-item label="Materia" required :validate-status="rForm.errors.subject ? 'error' : undefined" :help="rForm.errors.subject">
                    <a-select v-model:value="rForm.subject" :options="mySubjects.map((s) => ({ value: s.value, label: s.value + (s.level ? ` · ${s.level}` : '') }))" placeholder="Elige la materia" />
                </a-form-item>
                <a-form-item label="Tema" required :validate-status="rForm.errors.topic ? 'error' : undefined" :help="rForm.errors.topic">
                    <a-auto-complete v-model:value="rForm.topic" :options="rTopics.filter((t) => t.toLowerCase().includes((rForm.topic ?? '').toLowerCase())).map((t) => ({ value: t }))"
                        placeholder="Ej. FRACCIONES EQUIVALENTES" :maxlength="150" />
                </a-form-item>
                <a-form-item label="Título" required class="full" :validate-status="rForm.errors.title ? 'error' : undefined" :help="rForm.errors.title">
                    <a-input v-model:value="rForm.title" :maxlength="200" placeholder="Ej. Guía de ejercicios de fracciones" />
                </a-form-item>
                <a-form-item label="Descripción" class="full"><a-textarea v-model:value="rForm.description" :rows="2" :maxlength="2000" placeholder="Opcional: para qué sirve, grado sugerido…" /></a-form-item>
                <a-form-item label="Recurso" class="full" :validate-status="rForm.errors.file || rForm.errors.url ? 'error' : undefined" :help="rForm.errors.file || rForm.errors.url">
                    <a-segmented v-model:value="rForm.mode" :options="[{ value: 'archivo', label: 'Archivo (PDF, Office, video, imagen)' }, { value: 'enlace', label: 'Enlace o video de YouTube' }]" block style="margin-bottom: 10px" />
                    <template v-if="rForm.mode === 'archivo'">
                        <button type="button" class="up" :class="{ has: rForm.file }" @click="fileIn?.click()">
                            <component :is="rForm.file ? PaperClipOutlined : CloudUploadOutlined" />
                            <span>{{ rForm.file ? `${rForm.file.name} · ${sizeLabel(rForm.file.size)}` : 'Elegir archivo (máx. 50 MB)' }}</span>
                        </button>
                        <input ref="fileIn" type="file" hidden accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.csv,.txt,.rtf,image/*,video/*,audio/*,.zip" @change="pickFile" />
                    </template>
                    <a-input v-else v-model:value="rForm.url" placeholder="https://…"><template #prefix><LinkOutlined style="color: #14a39a" /></template></a-input>
                </a-form-item>
            </a-form>
        </SgModal>

        <!-- ============ Agregar preguntas ============ -->
        <SgModal v-model:open="qOpen" title="Agregar preguntas al banco" subtitle="Cada pregunta debe llevar su justificación: por qué esa es la respuesta correcta"
            :icon="QuestionCircleOutlined" color="linear-gradient(135deg, #7c4ddb, #1d7fc9)" width="min(1100px, 97vw)" :ok-text="`Guardar ${realQs.length || ''} en el banco`" :loading="qForm.processing" @ok="saveQuestions">
            <a-form layout="vertical" class="sg-grid-2">
                <a-form-item label="Materia" required :validate-status="qForm.errors.subject ? 'error' : undefined" :help="qForm.errors.subject">
                    <a-select v-model:value="qForm.subject" :options="mySubjects.map((s) => ({ value: s.value, label: s.value + (s.level ? ` · ${s.level}` : '') }))" placeholder="Elige la materia" />
                </a-form-item>
                <a-form-item label="Tema" required :validate-status="qForm.errors.topic ? 'error' : undefined" :help="qForm.errors.topic">
                    <a-auto-complete v-model:value="qForm.topic" :options="qTopics.filter((t) => t.toLowerCase().includes((qForm.topic ?? '').toLowerCase())).map((t) => ({ value: t }))"
                        placeholder="Ej. FRACCIONES EQUIVALENTES" :maxlength="150" />
                </a-form-item>
            </a-form>
            <QuizBuilder v-model="qForm.questions" :error="qErr" />
            <section v-if="realQs.length" class="js">
                <h4><BulbOutlined /> Justificaciones <small>(obligatorias · {{ realQs.length - missingJust }}/{{ realQs.length }})</small></h4>
                <div v-for="(q, i) in realQs" :key="q.id" class="js__it" :class="{ miss: (qForm.just[q.id] ?? '').trim().length < 5 }">
                    <span class="js__n">{{ i + 1 }}</span>
                    <div><b>{{ q.title || 'Pregunta sin texto' }}</b>
                        <a-textarea v-model:value="qForm.just[q.id]" :rows="2" :maxlength="2000" placeholder="¿Por qué esa es la respuesta correcta?" /></div>
                </div>
            </section>
        </SgModal>

        <!-- ============ Editar (superadmin / depurador) ============ -->
        <SgModal v-model:open="cls.open" :title="cls.type === 'recurso' ? 'Editar recurso' : 'Editar pregunta'" subtitle="Corrige lo que esté mal capturado en el banco" :icon="EditOutlined"
            width="min(640px, 96vw)" ok-text="Guardar cambios" :loading="cls.saving" @ok="saveReclass">
            <a-form layout="vertical" class="sg-grid-2">
                <a-form-item label="Materia" required v-bind="clsErr('subject')"><a-auto-complete v-model:value="cls.subject" :options="subjects.map((s) => ({ value: s }))" :maxlength="150" /></a-form-item>
                <a-form-item label="Tema" required v-bind="clsErr('topic')"><a-input v-model:value="cls.topic" :maxlength="150" /></a-form-item>
                <template v-if="cls.type === 'recurso'">
                    <a-form-item label="Título" required class="full" v-bind="clsErr('title')"><a-input v-model:value="cls.title" :maxlength="200" /></a-form-item>
                    <a-form-item label="Descripción" class="full" v-bind="clsErr('description')"><a-textarea v-model:value="cls.description" :rows="2" :maxlength="2000" /></a-form-item>
                </template>
                <template v-else>
                    <a-form-item label="Pregunta" required class="full" v-bind="clsErr('question')"><a-textarea v-model:value="cls.question" :rows="2" :maxlength="2000" /></a-form-item>
                    <a-form-item label="Justificación" required class="full" v-bind="clsErr('justification')"><a-textarea v-model:value="cls.justification" :rows="3" :maxlength="2000" /></a-form-item>
                </template>
            </a-form>
        </SgModal>

        <!-- ============ Depuradores del banco (superadmin) ============ -->
        <SgModal v-if="curators" v-model:open="depOpen" title="Depuradores del banco" subtitle="Cuentas que solo consultan, corrigen y eliminan recursos y preguntas del banco"
            :icon="SafetyOutlined" color="linear-gradient(135deg, #0f5a99, #1d7fc9)" width="min(820px, 96vw)" :footer="null">
            <div v-if="curators.length" class="dp">
                <div v-for="u in curators" :key="u.id" class="dp__it" :class="{ off: !u.is_active }">
                    <span class="dp__ic"><SafetyOutlined /></span>
                    <span class="dp__tx"><b>{{ u.full_name }}</b><small><MailOutlined /> {{ u.email }}</small></span>
                    <a-tag :color="u.is_active ? 'green' : 'default'">{{ u.is_active ? 'Activo' : 'Inactivo' }}</a-tag>
                    <a-tooltip title="Editar"><a-button size="small" class="sg-ab blue" @click="depEdit(u)"><EditOutlined /></a-button></a-tooltip>
                    <a-tooltip :title="u.is_active ? 'Desactivar' : 'Activar'"><a-button size="small" class="sg-ab" :class="u.is_active ? 'red' : 'green'" @click="toggleDep(u)"><component :is="u.is_active ? StopOutlined : CheckOutlined" /></a-button></a-tooltip>
                </div>
            </div>
            <p v-else class="muted dp__empty">Todavía no hay depuradores.</p>

            <h4 class="dp__h">{{ depForm.id ? 'Editar depurador' : 'Agregar depurador' }}</h4>
            <a-form layout="vertical" class="sg-grid-2" @submit.prevent="saveDep">
                <a-form-item label="Nombre(s)" required :validate-status="depForm.errors.name ? 'error' : undefined" :help="depForm.errors.name"><a-input v-model:value="depForm.name" :maxlength="120" /></a-form-item>
                <a-form-item label="Primer apellido" :validate-status="depForm.errors.paternal_surname ? 'error' : undefined" :help="depForm.errors.paternal_surname"><a-input v-model:value="depForm.paternal_surname" :maxlength="120" /></a-form-item>
                <a-form-item label="Segundo apellido"><a-input v-model:value="depForm.maternal_surname" :maxlength="120" /></a-form-item>
                <a-form-item label="Correo" required :validate-status="depForm.errors.email ? 'error' : undefined" :help="depForm.errors.email">
                    <a-input v-model:value="depForm.email" :maxlength="150"><template #prefix><MailOutlined style="color: #1d7fc9" /></template></a-input></a-form-item>
                <a-form-item :label="depForm.id ? 'Nueva contraseña (opcional)' : 'Contraseña'" :required="!depForm.id" :validate-status="depForm.errors.password ? 'error' : undefined" :help="depForm.errors.password">
                    <a-input-password v-model:value="depForm.password" :maxlength="100" placeholder="Mínimo 8 caracteres"><template #prefix><LockOutlined style="color: #7c4ddb" /></template></a-input-password></a-form-item>
                <div class="dp__btns">
                    <a-button v-if="depForm.id" @click="depEdit(null)">Cancelar</a-button>
                    <a-button type="primary" html-type="submit" :loading="depForm.processing"><template #icon><CheckOutlined /></template>{{ depForm.id ? 'Guardar cambios' : 'Agregar depurador' }}</a-button>
                </div>
            </a-form>
        </SgModal>
    </AppLayout>
</template>

<style scoped>
.bk-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.dp { display: flex; flex-direction: column; gap: 8px; margin-bottom: 6px; }
.dp__it { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: 1px solid #e3eaf3; border-radius: 12px; background: #fff; }
.dp__it.off { opacity: .6; }
.dp__ic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #fff; background: #0f5a99; flex: none; }
.dp__tx { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.dp__tx b { color: #0b2f55; font-size: 13.5px; } .dp__tx small { color: #94a3b8; font-size: 12px; display: inline-flex; gap: 5px; align-items: center; }
.dp__h { margin: 16px 0 10px; color: #0b2f55; font-size: 14px; }
.dp__empty { margin: 0 0 4px; }
.dp__btns { grid-column: 1 / -1; display: flex; justify-content: flex-end; gap: 8px; }
@media (max-width: 900px) { .bk-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.bk { margin-top: 2px; }
.bk__filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 4px; }
.w-mat { width: 260px; } .w-tema { width: 260px; } .w-tipo { width: 170px; } .w-buscar { width: 220px; }
.bk__spin { color: #1d7fc9; font-size: 18px; }
.cnt { font-style: normal; font-size: 11px; font-weight: 800; background: #eef4fb; color: #1d7fc9; padding: 0 7px; border-radius: 99px; }
.bk__more { text-align: center; color: #94a3b8; font-size: 12.5px; margin: 14px 0 0; }

/* Recursos */
.rg { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
.rc { position: relative; display: flex; gap: 12px; padding: 12px; border-radius: 14px; border: 1px solid #e3eaf3; background: #fff; transition: box-shadow .15s, transform .15s; min-width: 0; }
.rc:hover { box-shadow: 0 12px 26px -20px var(--k); transform: translateY(-2px); }
.rc__thumb { position: relative; width: 92px; height: 74px; flex: none; border-radius: 11px; display: grid; place-items: center; font-size: 30px; color: var(--k);
    background: color-mix(in srgb, var(--k) 10%, #fff); overflow: hidden; }
.rc__thumb img { width: 100%; height: 100%; object-fit: cover; }
.rc__kind { position: absolute; bottom: 4px; left: 4px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; color: #fff; background: var(--k); padding: 1px 6px; border-radius: 6px; }
.rc__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.rc__title { font-weight: 700; color: #0b2f55; font-size: 14px; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.rc__title:hover { color: #1d7fc9; }
.rc__desc { margin: 0; font-size: 12px; color: #64748b; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.rc__tags { display: flex; gap: 6px; flex-wrap: wrap; }
.rc__tags span { display: inline-flex; gap: 4px; align-items: center; font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 99px; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.t1 { color: #1d7fc9; background: #eef5fd; } .t2 { color: #7c4ddb; background: #f4effd; } .t3 { color: #64748b; background: #f3f6f9; font-weight: 600 !important; }
.rc__meta { display: flex; gap: 10px; flex-wrap: wrap; font-size: 11.5px; color: #94a3b8; margin-top: auto; }
.rc__meta span { display: inline-flex; gap: 4px; align-items: center; }
.rc__acts { position: absolute; top: 8px; right: 8px; display: flex; gap: 4px; opacity: 0; transition: opacity .15s; }
.rc:hover .rc__acts { opacity: 1; }
@media (hover: none) { .rc__acts { opacity: 1; } }

/* Preguntas */
.ql { display: flex; flex-direction: column; gap: 8px; }
.qi { padding: 10px 14px; border-radius: 12px; border: 1px solid #e3eaf3; border-left: 4px solid #7c4ddb; background: #fff; cursor: pointer; display: flex; flex-direction: column; gap: 6px; }
.qi:hover, .qi.open { background: #fbf9ff; }
.qi__top { display: flex; gap: 10px; align-items: center; }
.qi__type { flex: none; font-size: 10.5px; font-weight: 800; color: #7c4ddb; background: #f4effd; padding: 2px 8px; border-radius: 99px; }
.qi__title { flex: 1; min-width: 0; color: #0b2f55; font-size: 13.5px; }
.qi__acts { display: flex; gap: 4px; }
.qi__det { border-top: 1px dashed #e6dcf9; padding-top: 8px; display: flex; flex-direction: column; gap: 6px; cursor: default; }
.qi__opts { margin: 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 4px; }
.qi__opts li { font-size: 12.5px; color: #475569; padding: 4px 10px; border-radius: 8px; background: #f8fafc; }
.qi__opts li.ok { color: #2e9b43; background: #f0faf3; font-weight: 700; }
.qi__ans { margin: 0; font-size: 12.5px; color: #2e9b43; }
.qi__just { margin: 0; display: flex; gap: 8px; font-size: 12.5px; color: #7a4b00; background: #fff8ec; border: 1px solid #fde2b8; padding: 8px 10px; border-radius: 10px; }
.qi__just .anticon { color: #f39200; margin-top: 2px; }

/* Tablas */
.tr { display: flex; gap: 10px; align-items: center; min-width: 0; }
.tr__th { width: 46px; height: 36px; flex: none; border-radius: 8px; display: grid; place-items: center; font-size: 18px; color: var(--k); background: color-mix(in srgb, var(--k) 10%, #fff); overflow: hidden; }
.tr__th img { width: 100%; height: 100%; object-fit: cover; }
.tr__tx { display: flex; flex-direction: column; min-width: 0; }
.tr__tx a { font-weight: 700; color: #0b2f55; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tr__tx a:hover { color: #1d7fc9; }
.tr__tx small { font-size: 11.5px; color: #94a3b8; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tg { display: inline-block; max-width: 100%; font-size: 11.5px; font-weight: 700; padding: 1px 9px; border-radius: 99px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.kd { display: inline-flex; gap: 5px; align-items: center; font-size: 12.5px; font-weight: 700; color: var(--k); }
.au { display: flex; flex-direction: column; line-height: 1.25; }
.au b { font-size: 12.5px; color: #334155; font-weight: 600; }
.au small { font-size: 11px; color: #94a3b8; }
.uses { color: #0b2f55; }
.acts { display: flex; gap: 6px; justify-content: center; }
.muted { color: #94a3b8; }
.qq { display: flex; flex-direction: column; min-width: 0; }
.qq b { color: #0b2f55; font-size: 13px; }
.qq small { font-size: 11.5px; color: #7c4ddb; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ans { font-size: 12.5px; font-weight: 700; color: #2e9b43; }
.just { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: 12px; color: #7a4b00; }
.just .anticon { color: #f39200; }

/* Formularios */
.up { width: 100%; height: 44px; display: flex; gap: 8px; align-items: center; justify-content: center; border: 1.5px dashed #c8d6e5; border-radius: 10px; background: #fafcff; color: #1d7fc9; cursor: pointer; font: inherit; font-size: 13px; font-weight: 600; overflow: hidden; }
.up span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.up.has { border-style: solid; border-color: #9fd3ae; background: #f0faf3; color: #2e9b43; }
.js { margin-top: 14px; padding: 12px; border-radius: 14px; background: #fffaf0; border: 1px solid #fde2b8; display: flex; flex-direction: column; gap: 10px; }
.js h4 { margin: 0; font-size: 13px; color: #b45309; display: flex; gap: 6px; align-items: center; }
.js h4 small { color: #94a3b8; font-weight: 600; }
.js__it { display: flex; gap: 10px; }
.js__it > div { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.js__it b { font-size: 12.5px; color: #0b2f55; }
.js__n { width: 24px; height: 24px; flex: none; border-radius: 50%; display: grid; place-items: center; font-size: 12px; font-weight: 800; color: #fff; background: #f39200; }
.js__it.miss .js__n { background: #e3262b; }
.js__it.miss :deep(textarea) { border-color: #f5b1b3; }
</style>
