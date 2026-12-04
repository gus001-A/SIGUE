<script setup>
/**
 * Editor de examen a pantalla completa (como Google Forms), en lugar del modal:
 *  - Barra superior fija: regresar, nombre, puntos, Vista previa, Guardar borrador y Asignar.
 *  - Pestañas: Preguntas (formulario centrado con barra lateral para agregar), Ajustes (entrega,
 *    tiempo, orden aleatorio y resultados) y Vista previa (así lo ve el alumno).
 *  - Avisa de preguntas incompletas antes de asignar y de cambios sin guardar al salir.
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AvisoAlumnos from '@/Components/Classroom/AvisoAlumnos.vue';
import axios from 'axios';
import dayjs from 'dayjs';
import {
    ArrowLeftOutlined, FormOutlined, EyeOutlined, SaveOutlined, SendOutlined, SettingOutlined, UnorderedListOutlined, PlusOutlined,
    SplitCellsOutlined, DatabaseOutlined, CheckCircleFilled, CheckSquareOutlined, DownSquareOutlined, SwapOutlined, EditOutlined, AlignLeftOutlined,
    NumberOutlined, CloudUploadOutlined, DashOutlined, CalendarOutlined, FieldTimeOutlined, TrophyOutlined, TeamOutlined, WarningFilled,
    InfoCircleOutlined, PieChartOutlined, OrderedListOutlined, LockOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import QuizBuilder from '@/Components/Classroom/QuizBuilder.vue';
import ExamSheet from '@/Components/Classroom/ExamSheet.vue';
import { message, confirmAction } from '@/lib/notify';

const props = defineProps({
    course: Object, students: { type: Array, default: () => [] }, periods: { type: Array, default: () => [] }, periodId: [Number, null],
    topics: { type: Array, default: () => [] }, criteria: { type: Array, default: () => [] }, exam: { type: Object, default: null }, section: String,
});

const QUIZ = { time_limit: 0, shuffle_questions: false, shuffle_options: false, release: 'inmediato', show_correct: true };
const e = props.exam;
const form = useForm({
    type: 'examen', title: e?.title ?? '', description: e?.description ?? '', due_at: e?.due_at ?? null,
    period_id: e?.period_id ?? props.periodId ?? props.periods[0]?.value ?? null, evaluation_criterion_id: e?.evaluation_criterion_id ?? null,
    topic_id: e?.topic_id ?? null, is_published: e?.is_published ?? true,
    notify_students: e?.notify_students ?? true, remind_before: e?.remind_before ?? null,
    questions: JSON.parse(JSON.stringify(e?.questions ?? [])).map((q) => ({ description: '', feedback: '', options: [], correct: [], accepted: [],
        scale: { min: 1, max: 5, min_label: '', max_label: '' }, answer: null, tolerance: 0, max_files: 1, ...q, description: q.description ?? '', feedback: q.feedback ?? '' })),
    quiz: { ...QUIZ, ...(e?.quiz ?? {}), time_limit: e?.quiz?.time_limit ?? 0 },
});

const tab = ref('preguntas');
const builder = ref(null);
const total = computed(() => form.questions.reduce((t, q) => t + (Number(q.points) || 0), 0));
const count = computed(() => form.questions.filter((q) => q.type !== 'section').length);
const criteriaOf = computed(() => props.criteria.filter((c) => !form.period_id || c.period_id === form.period_id));
const topicOptions = computed(() => [{ value: null, label: 'Sin tema' }, ...localTopics.value]);

// ---- Preguntas con problemas ----
const CHOICE = ['multiple', 'checkbox', 'dropdown', 'truefalse'];
const issueOf = (q) => {
    if (q.type === 'section') return null;
    if (!q.title?.trim()) return 'Falta escribir la pregunta';
    if (CHOICE.includes(q.type) && q.type !== 'truefalse' && q.options.filter((o) => o.label?.trim()).length < 2) return 'Necesita al menos 2 opciones';
    if (CHOICE.includes(q.type) && Number(q.points) > 0 && !q.correct?.length) return 'Falta marcar la respuesta correcta';
    return null;
};
const issues = computed(() => form.questions.map((q, i) => ({ q, i, msg: issueOf(q) })).filter((x) => x.msg));
function irA(q) {
    tab.value = 'preguntas';
    builder.value?.activar(q.id);
    setTimeout(() => document.querySelector(`[data-q="${q.id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' }), 60);
}

// ---- Agregar desde la barra lateral ----
const RAPIDO = [
    { t: 'multiple', l: 'Opción múltiple', i: CheckCircleFilled }, { t: 'checkbox', l: 'Casillas', i: CheckSquareOutlined },
    { t: 'truefalse', l: 'Verdadero o falso', i: SwapOutlined }, { t: 'dropdown', l: 'Desplegable', i: DownSquareOutlined },
    { t: 'short', l: 'Respuesta corta', i: EditOutlined }, { t: 'paragraph', l: 'Pregunta abierta', i: AlignLeftOutlined },
    { t: 'number', l: 'Respuesta numérica', i: NumberOutlined }, { t: 'file', l: 'Subir archivo', i: CloudUploadOutlined },
    { t: 'scale', l: 'Escala lineal', i: DashOutlined },
];
const agregar = (t) => { tab.value = 'preguntas'; setTimeout(() => builder.value?.add(t), 0); };

// ---- Temas: crear uno nuevo al momento ----
const localTopics = ref([...props.topics]);
const newTopic = ref({ open: false, name: '', saving: false });
async function createTopic() {
    const name = newTopic.value.name.trim();
    if (!name) return;
    newTopic.value.saving = true;
    try {
        const { data } = await axios.post(route('docente.temas.store', props.course.id), { name }, { headers: { Accept: 'application/json' } });
        localTopics.value.push(data);
        form.topic_id = data.value;
        newTopic.value = { open: false, name: '', saving: false };
    } catch (err) {
        message.error(err.response?.data?.errors?.name?.[0] ?? 'No se pudo crear el tema.');
        newTopic.value.saving = false;
    }
}

// ---- Vista previa ----
const previewAnswers = ref({});

// ---- Guardar ----
const sucio = ref(false);
let cargado = false;
watch(() => [form.title, form.description, form.due_at, form.period_id, form.evaluation_criterion_id, form.topic_id, JSON.stringify(form.questions), JSON.stringify(form.quiz)],
    () => { if (cargado) sucio.value = true; });
onMounted(() => { setTimeout(() => (cargado = true), 0); });

function guardar(publicar, salir = false) {
    if (!form.title.trim()) { tab.value = 'preguntas'; message.warning('Escribe el título del examen.'); document.querySelector('.xe__title')?.focus(); return; }
    if (!count.value) { message.warning('Agrega al menos una pregunta.'); return; }
    if (total.value <= 0) { message.warning('Asigna puntos al menos a una pregunta.'); return; }
    if (publicar && issues.value.length) {
        message.warning(`${issues.value.length} pregunta(s) necesitan atención antes de asignar.`);
        irA(issues.value[0].q);
        return;
    }
    const enviar = () => {
        form.is_published = publicar;
        form.transform(({ questions, quiz, ...d }) => ({
            ...d, desde: 'pagina', salir: salir ? 1 : 0, rubric: [], links: [], max_score: total.value,
            questions_json: JSON.stringify(questions.map((q) => Object.fromEntries(Object.entries(q).filter(([k]) => !k.startsWith('_'))))),
            quiz_json: JSON.stringify(quiz),
        }));
        const o = { preserveScroll: true, onSuccess: () => (sucio.value = false), onError: (err) => message.error(Object.values(err)[0] ?? 'Revisa el examen.') };
        props.exam ? form.post(route('docente.actividades.update', props.exam.id), o) : form.post(route('docente.actividades.store', props.course.id), o);
    };
    if (props.exam?.responses && publicar) {
        confirmAction({ title: '¿Guardar los cambios?', content: `${props.exam.responses} alumno(s) ya contestaron: si cambiaste respuestas correctas o puntos, sus exámenes se vuelven a calificar.`,
            okText: 'Guardar', onOk: enviar });
    } else enviar();
}

// ---- Salir con cambios sin guardar ----
const volver = () => router.visit(route('docente.clase.classroom', props.course.id));
const antesDeSalir = (ev) => { if (sucio.value && !form.processing) { ev.preventDefault(); ev.returnValue = ''; } };
let quitarAviso = null;
onMounted(() => {
    window.addEventListener('beforeunload', antesDeSalir);
    quitarAviso = router.on('before', (ev) => {
        if (!sucio.value || form.processing || ev.detail.visit.method !== 'get') return;
        if (!window.confirm('Tienes cambios sin guardar en el examen. ¿Salir de todas formas?')) ev.preventDefault();
    });
});
onBeforeUnmount(() => { window.removeEventListener('beforeunload', antesDeSalir); quitarAviso?.(); });

const disabledDate = (d) => d && d.isBefore(dayjs().startOf('day'));
const estado = computed(() => (props.exam ? (props.exam.is_published ? 'Asignado' : 'Borrador') : 'Nuevo'));
</script>

<template>
    <AppLayout :title="form.title || 'Nuevo examen'" scroll>
        <div class="xe">
            <div class="xe__top">
            <!-- Barra superior -->
            <header class="xe__bar">
                <button type="button" class="xe__ib" title="Volver al Classroom" @click="volver"><ArrowLeftOutlined /></button>
                <span class="xe__ic"><FormOutlined /></span>
                <div class="xe__bt">
                    <b>{{ form.title || 'Examen sin título' }}</b>
                    <small>{{ course.subject }} · {{ course.group }} · <i :class="estado.toLowerCase()">{{ estado }}</i><template v-if="sucio"> · cambios sin guardar</template></small>
                </div>
                <div class="xe__sum">
                    <span><OrderedListOutlined /> {{ count }}</span>
                    <span><TrophyOutlined /> {{ total }} pts</span>
                    <span v-if="form.quiz.time_limit"><FieldTimeOutlined /> {{ form.quiz.time_limit }} min</span>
                </div>
                <a-button v-if="exam?.responses" shape="round" @click="router.visit(route('docente.actividad', exam.id))"><PieChartOutlined /> {{ exam.responses }} respuestas</a-button>
                <a-button shape="round" :loading="form.processing && !form.is_published" @click="guardar(false)"><SaveOutlined /> {{ exam?.is_published ? 'Pasar a borrador' : 'Guardar borrador' }}</a-button>
                <a-button type="primary" shape="round" class="xe__pub" :loading="form.processing && form.is_published" @click="guardar(true, true)">
                    <SendOutlined /> {{ exam?.is_published ? 'Guardar' : 'Asignar' }}
                </a-button>
            </header>

            <!-- Pestañas -->
            <nav class="xe__tabs">
                <button type="button" :class="{ on: tab === 'preguntas' }" @click="tab = 'preguntas'"><UnorderedListOutlined /> Preguntas <em>{{ count }}</em></button>
                <button type="button" :class="{ on: tab === 'ajustes' }" @click="tab = 'ajustes'"><SettingOutlined /> Ajustes</button>
                <button type="button" :class="{ on: tab === 'vista' }" @click="tab = 'vista'"><EyeOutlined /> Vista previa</button>
            </nav>
            </div>

            <!-- ============ PREGUNTAS ============ -->
            <div v-show="tab === 'preguntas'" class="xe__body">
                <div class="xe__col">
                    <section class="xe__head">
                        <input v-model="form.title" class="xe__title" maxlength="200" placeholder="Título del examen" />
                        <textarea v-model="form.description" class="xe__desc" rows="2" maxlength="5000" placeholder="Instrucciones para el alumno (opcional)" />
                        <div class="xe__chips">
                            <span><CalendarOutlined /> {{ form.due_at ? 'Cierra ' + dayjs(form.due_at).format('ddd D [de] MMM, HH:mm') : 'Sin fecha límite' }}</span>
                            <span><FieldTimeOutlined /> {{ form.quiz.time_limit ? form.quiz.time_limit + ' minutos' : 'Sin límite de tiempo' }}</span>
                            <span><TeamOutlined /> {{ students.length }} alumnos</span>
                            <a @click="tab = 'ajustes'">Cambiar ajustes</a>
                        </div>
                    </section>

                    <div v-if="issues.length" class="xe__issues">
                        <WarningFilled />
                        <span><b>{{ issues.length }} pregunta{{ issues.length === 1 ? '' : 's' }} por completar</b>
                            <a v-for="x in issues.slice(0, 4)" :key="x.q.id" @click="irA(x.q)">#{{ form.questions.slice(0, x.i + 1).filter((q) => q.type !== 'section').length }} {{ x.msg.toLowerCase() }}</a>
                        </span>
                    </div>

                    <QuizBuilder ref="builder" v-model="form.questions" :error="form.errors.questions" :class-id="course.id" :exam-id="exam?.id ?? null" />
                </div>

                <!-- Barra lateral para agregar -->
                <aside class="xe__tools">
                    <div class="xe__tool-box">
                        <small>Agregar</small>
                        <a-tooltip v-for="r in RAPIDO" :key="r.t" :title="r.l" placement="left">
                            <button type="button" class="xe__tool" @click="agregar(r.t)"><component :is="r.i" /></button>
                        </a-tooltip>
                        <span class="xe__sep" />
                        <a-tooltip title="Sección" placement="left"><button type="button" class="xe__tool" @click="agregar('section')"><SplitCellsOutlined /></button></a-tooltip>
                        <a-tooltip title="Reutilizar preguntas de otros exámenes" placement="left"><button type="button" class="xe__tool bank" @click="builder?.abrirBanco()"><DatabaseOutlined /></button></a-tooltip>
                    </div>
                </aside>
            </div>

            <!-- ============ AJUSTES ============ -->
            <div v-if="tab === 'ajustes'" class="xe__body one">
                <div class="xe__col">
                    <section class="xs">
                        <h3><CalendarOutlined /> Entrega</h3>
                        <div class="xs__g">
                            <label><span>Fecha y hora límite</span>
                                <a-date-picker v-model:value="form.due_at" show-time value-format="YYYY-MM-DD HH:mm" format="ddd D [de] MMM, HH:mm" placeholder="Sin fecha límite"
                                    :disabled-date="disabledDate" size="large" style="width: 100%" />
                            </label>
                            <label><span>Para</span><div class="xs__pill"><TeamOutlined /> Todos los alumnos ({{ students.length }})</div></label>
                            <div class="xs__full"><span class="xs__lbl">Aviso a los alumnos</span>
                                <AvisoAlumnos v-model:notify="form.notify_students" v-model:remind="form.remind_before" :due="form.due_at" /></div>
                            <label><span>Tema</span>
                                <a-select v-model:value="form.topic_id" :options="topicOptions" size="large" />
                                <div v-if="newTopic.open" class="xs__nt"><a-input v-model:value="newTopic.name" placeholder="Nuevo tema" :maxlength="120" @press-enter="createTopic" />
                                    <a-button type="primary" :loading="newTopic.saving" @click="createTopic">Crear</a-button></div>
                                <a v-else class="xs__link" @click="newTopic.open = true"><PlusOutlined /> Crear tema</a>
                            </label>
                            <label><span>Periodo de evaluación</span><a-select v-model:value="form.period_id" :options="periods" allow-clear placeholder="Sin periodo" size="large" /></label>
                            <label class="xs__full"><span>Cuenta para la evaluación <a-tooltip title="Si eliges un criterio (por ejemplo EXÁMENES), la calificación se promedia en la evaluación del periodo."><InfoCircleOutlined /></a-tooltip></span>
                                <a-select v-model:value="form.evaluation_criterion_id" :options="criteriaOf" allow-clear placeholder="No cuenta" size="large" />
                            </label>
                        </div>
                    </section>

                    <section class="xs">
                        <h3><FieldTimeOutlined /> Al contestar</h3>
                        <label class="xs__row"><span><b>Tiempo para contestar</b><small>Empieza a correr cuando el alumno pulsa Comenzar; al terminar se envía solo.</small></span>
                            <a-select v-model:value="form.quiz.time_limit" style="width: 170px" :options="[{ value: 0, label: 'Sin límite' }, ...[10, 15, 20, 30, 40, 45, 50, 60, 90, 120].map((m) => ({ value: m, label: `${m} minutos` }))]" />
                        </label>
                        <label class="xs__row"><span><b>Preguntas en orden aleatorio</b><small>Cada alumno las ve en distinto orden (las secciones se respetan).</small></span><a-switch v-model:checked="form.quiz.shuffle_questions" /></label>
                        <label class="xs__row"><span><b>Opciones en orden aleatorio</b><small>Revuelve las opciones de cada pregunta.</small></span><a-switch v-model:checked="form.quiz.shuffle_options" /></label>
                    </section>

                    <section class="xs">
                        <h3><TrophyOutlined /> Calificación y resultados</h3>
                        <div class="xs__rel">
                            <button type="button" :class="{ on: form.quiz.release === 'inmediato' }" @click="form.quiz.release = 'inmediato'">
                                <b>Al enviar el examen</b><small>El alumno ve su calificación en cuanto termina (si no hay preguntas que revisar a mano).</small></button>
                            <button type="button" :class="{ on: form.quiz.release === 'revision' }" @click="form.quiz.release = 'revision'">
                                <b>Cuando yo la revise</b><small>La ve hasta que devuelves el examen.</small></button>
                        </div>
                        <label class="xs__row"><span><b>Mostrar respuestas correctas</b><small>Al ver su calificación, el alumno ve la clave y tus comentarios.</small></span><a-switch v-model:checked="form.quiz.show_correct" /></label>
                        <p class="xs__nota"><LockOutlined /> Cada alumno tiene un solo intento. Desde las respuestas puedes darle otro intento a quien lo necesite.</p>
                    </section>
                </div>
            </div>

            <!-- ============ VISTA PREVIA ============ -->
            <div v-if="tab === 'vista'" class="xe__body one">
                <div class="xe__col prev">
                    <p class="xe__prevnote"><EyeOutlined /> Así lo verá el alumno. Puedes contestar para probar; nada se guarda.</p>
                    <section class="pv__head">
                        <div class="pv__band"><FormOutlined /> Examen · {{ course.subject }}</div>
                        <div class="pv__hb">
                            <h1>{{ form.title || 'Examen sin título' }}</h1>
                            <p v-if="form.description">{{ form.description }}</p>
                            <div class="xe__chips">
                                <span><OrderedListOutlined /> {{ count }} preguntas</span><span><TrophyOutlined /> {{ total }} puntos</span>
                                <span v-if="form.quiz.time_limit"><FieldTimeOutlined /> {{ form.quiz.time_limit }} minutos</span>
                            </div>
                        </div>
                    </section>
                    <p v-if="!count" class="xe__empty">Aún no hay preguntas.</p>
                    <ExamSheet v-else v-model:answers="previewAnswers" :questions="form.questions.map((q) => ({ ...q, manual: false }))" mode="answer" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.xe { margin: -18px -22px 0; min-height: calc(100% + 18px); background: linear-gradient(180deg, #efe9fd 0, #f3f6fb 360px); }
.xe__top { position: sticky; top: -18px; z-index: 20; background: rgba(255, 255, 255, .94); backdrop-filter: blur(12px); border-bottom: 1px solid #e6e1f2; }
.xe__bar { display: flex; align-items: center; gap: 10px; padding: 10px 20px 4px; flex-wrap: wrap; }
.xe__ib { width: 40px; height: 40px; border-radius: 50%; border: 0; background: #f3effc; color: #5b3bb3; font-size: 16px; cursor: pointer; flex: none; }
.xe__ib:hover { background: #e6dcfa; }
.xe__ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 18px; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); flex: none; }
.xe__bt { flex: 1; min-width: 180px; display: flex; flex-direction: column; }
.xe__bt b { font-size: 16px; font-weight: 800; color: #1f1b2e; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.xe__bt small { font-size: 12.5px; color: #6b6480; }
.xe__bt i { font-style: normal; font-weight: 800; }
.xe__bt i.borrador { color: #b35f00; } .xe__bt i.asignado { color: #1f7a34; } .xe__bt i.nuevo { color: #5b3bb3; }
.xe__sum { display: flex; gap: 6px; }
.xe__sum span { display: inline-flex; gap: 5px; align-items: center; font-size: 12.5px; font-weight: 800; padding: 5px 11px; border-radius: 99px; background: #f3effc; color: #5b3bb3; }
.xe__sum span:nth-child(2) { background: #fff1dc; color: #b35f00; }
.xe__sum span:nth-child(3) { background: #e3f5e8; color: #1f7a34; }
.xe__pub { background: linear-gradient(135deg, #7c4ddb, #5b3bb3) !important; border: 0 !important; font-weight: 800; padding: 0 22px !important; }

.xe__tabs { display: flex; justify-content: center; gap: 4px; padding: 4px 20px 0; }
.xe__tabs button { display: inline-flex; gap: 8px; align-items: center; border: 0; background: none; border-radius: 12px 12px 0 0; padding: 10px 20px;
    font: inherit; font-size: 14px; font-weight: 700; color: #6b6480; cursor: pointer; border-bottom: 3px solid transparent; }
.xe__tabs button.on { background: #f6f2ff; color: #5b3bb3; border-bottom-color: #7c4ddb; }
.xe__tabs em { font-style: normal; font-size: 11px; background: #7c4ddb; color: #fff; padding: 0 7px; border-radius: 99px; }

.xe__body { display: grid; grid-template-columns: minmax(0, 860px) 64px; justify-content: center; gap: 18px; padding: 18px 20px 80px; }
.xe__body.one { grid-template-columns: minmax(0, 860px); }
.xe__col { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
.xe__head { background: #fff; border-radius: 16px; border-top: 10px solid #7c4ddb; padding: 20px 24px; box-shadow: 0 12px 28px -22px rgba(91, 59, 179, .8); display: flex; flex-direction: column; gap: 10px; }
.xe__title { border: 0; border-bottom: 2px solid transparent; outline: 0; font: inherit; font-size: 30px; font-weight: 800; color: #1f1b2e; padding: 4px 0; letter-spacing: -.02em; }
.xe__title:focus { border-bottom-color: #7c4ddb; }
.xe__desc { border: 0; border-bottom: 1px solid #ece7f8; outline: 0; resize: vertical; font: inherit; font-size: 14.5px; color: #3c3650; padding: 4px 0 8px; }
.xe__desc:focus { border-bottom-color: #7c4ddb; }
.xe__chips { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.xe__chips span { display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 700; padding: 5px 12px; border-radius: 99px; background: #f3effc; color: #5b3bb3; }
.xe__chips span:nth-child(2) { background: #e3f5e8; color: #1f7a34; }
.xe__chips span:nth-child(3) { background: #eaf4fc; color: #0f5a99; }
.xe__chips a { font-size: 12.5px; font-weight: 700; }
.xe__issues { display: flex; gap: 10px; align-items: flex-start; padding: 12px 16px; border-radius: 14px; background: #fff4e3; border: 1px solid #fbd9a0; color: #8a4b00; font-size: 13px; }
.xe__issues > .anticon { font-size: 18px; color: #f39200; margin-top: 1px; }
.xe__issues span { display: flex; flex-wrap: wrap; gap: 4px 12px; }
.xe__issues b { width: 100%; }
.xe__issues a { color: #b35f00; text-decoration: underline; }

.xe__tools { position: relative; }
.xe__tool-box { position: sticky; top: 130px; display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 10px 8px; background: #fff; border-radius: 18px;
    box-shadow: 0 12px 28px -18px rgba(60, 40, 120, .6); border: 1px solid #ece7f8; }
.xe__tool-box small { font-size: 10px; font-weight: 800; color: #8a83a0; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
.xe__tool { width: 44px; height: 44px; border-radius: 12px; border: 0; background: none; color: #5b3bb3; font-size: 18px; cursor: pointer; display: grid; place-items: center; }
.xe__tool:hover { background: #f3effc; }
.xe__tool.bank { color: #0e7f78; }
.xe__tool.bank:hover { background: #e2f6f5; }
.xe__sep { width: 28px; height: 1px; background: #ece7f8; margin: 4px 0; }

.xs { background: #fff; border-radius: 16px; padding: 18px 22px; box-shadow: 0 10px 24px -22px rgba(40, 30, 90, .8); display: flex; flex-direction: column; gap: 14px; }
.xs h3 { margin: 0; font-size: 16px; font-weight: 800; color: #2d1f55; display: flex; gap: 8px; align-items: center; }
.xs h3 .anticon { color: #7c4ddb; }
.xs__g { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.xs__g label { display: flex; flex-direction: column; gap: 6px; }
.xs__g > div.xs__full { display: flex; flex-direction: column; gap: 6px; }
.xs__lbl { font-size: 13px; font-weight: 700; color: #4b4560; }
.xs__g label > span { font-size: 13px; font-weight: 700; color: #4b4560; display: inline-flex; gap: 6px; align-items: center; }
.xs__full { grid-column: 1 / -1; }
.xs__pill { display: flex; align-items: center; gap: 8px; height: 40px; padding: 0 14px; border-radius: 10px; background: #f6f4fb; color: #5b3bb3; font-weight: 700; }
.xs__nt { display: flex; gap: 6px; }
.xs__link { font-size: 13px; font-weight: 600; align-self: flex-start; }
.xs__row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 10px 0; border-top: 1px solid #f1eef8; cursor: pointer; }
.xs__row span { display: flex; flex-direction: column; }
.xs__row b { font-size: 14px; color: #1f1b2e; }
.xs__row small { font-size: 12.5px; color: #6b6480; }
.xs__rel { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.xs__rel button { display: flex; flex-direction: column; gap: 4px; text-align: left; padding: 14px; border-radius: 14px; border: 2px solid #e6e1f2; background: #fff; cursor: pointer; font: inherit; }
.xs__rel button.on { border-color: #7c4ddb; background: #f6f2ff; }
.xs__rel b { font-size: 14px; color: #2d1f55; }
.xs__rel small { font-size: 12.5px; color: #6b6480; }
.xs__nota { margin: 0; font-size: 12.5px; color: #6b6480; display: flex; gap: 6px; align-items: center; }

.xe__prevnote { margin: 0; padding: 10px 14px; border-radius: 12px; background: #eaf4fc; color: #0f4b80; font-size: 13px; font-weight: 600; display: flex; gap: 8px; align-items: center; }
.pv__head { border-radius: 18px; overflow: hidden; background: #fff; box-shadow: 0 16px 34px -24px rgba(91, 59, 179, .8); }
.pv__band { padding: 14px 22px; color: #fff; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; display: flex; gap: 10px; align-items: center;
    background: linear-gradient(120deg, #5b3bb3, #7c4ddb 45%, #1d7fc9); }
.pv__hb { padding: 18px 22px 20px; display: flex; flex-direction: column; gap: 8px; }
.pv__hb h1 { margin: 0; font-size: 26px; font-weight: 800; color: #1f1b2e; }
.pv__hb p { margin: 0; font-size: 14.5px; color: #3c3650; white-space: pre-wrap; }
.xe__empty { text-align: center; padding: 30px; color: #6b6480; background: #fff; border-radius: 16px; }

@media (max-width: 1000px) {
    .xe__body { grid-template-columns: minmax(0, 1fr); padding: 14px 12px 80px; }
    .xe__tools { display: none; }
    .xe__sum { display: none; }
    .xs__g, .xs__rel { grid-template-columns: 1fr; }
}
</style>
