<script setup>
/**
 * El alumno contesta su examen (web y app): portada con instrucciones, contador de tiempo,
 * avance, guardado automático y envío. Ya enviado muestra la calificación y la revisión
 * cuando el docente lo permite. El tutor solo consulta.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    FormOutlined, FieldTimeOutlined, CalendarOutlined, OrderedListOutlined, TrophyOutlined, SendOutlined, ArrowLeftOutlined,
    CheckCircleFilled, ClockCircleOutlined, CloudSyncOutlined, PlayCircleFilled, LockOutlined, InfoCircleOutlined, UserOutlined,
} from '@ant-design/icons-vue';
import ExamSheet from '@/Components/Classroom/ExamSheet.vue';
import { confirmAction, message } from '@/lib/notify';
import { num } from '@/lib/format';

const props = defineProps({ exam: Object, attempt: Object, canAnswer: Boolean, app: Boolean });

const answers = ref({ ...(props.attempt.answers ?? {}) });
const missing = ref([]);
const sending = ref(false);
const savedAt = ref(null);
const saving = ref(false);

const limit = computed(() => props.exam.settings?.time_limit);
const needsStart = computed(() => props.canAnswer && !props.attempt.submitted && limit.value && !props.attempt.started);
const answering = computed(() => props.canAnswer && !props.attempt.submitted && !needsStart.value);
const questionsOnly = computed(() => props.exam.questions.filter((q) => q.type !== 'section'));
const answered = computed(() => questionsOnly.value.filter((q) => answers.value[q.id] !== undefined).length);
const progress = computed(() => (questionsOnly.value.length ? Math.round((answered.value / questionsOnly.value.length) * 100) : 0));
const backUrl = computed(() => (props.app ? route('app.tarea', props.exam.id) : route('portal.tarea', props.exam.id)));
const pageUrl = computed(() => (props.app ? route('app.examen', props.exam.id) : route('portal.examen', props.exam.id)));

// ---- Tiempo ----
const left = ref(props.attempt.remaining);
let tick = null;
const clock = computed(() => {
    if (left.value == null) return null;
    const s = Math.max(0, left.value);
    const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
    return (h ? `${h}:${String(m).padStart(2, '0')}` : String(m)) + ':' + String(x).padStart(2, '0');
});
onMounted(() => {
    if (answering.value && left.value != null) {
        tick = setInterval(() => {
            left.value -= 1;
            if (left.value === 60) message.warning('Te queda 1 minuto.');
            if (left.value <= 0) { clearInterval(tick); submit(true); }
        }, 1000);
    }
});
onBeforeUnmount(() => { clearInterval(tick); clearTimeout(saveTimer); });

// ---- Guardado automático ----
let saveTimer = null;
watch(answers, () => {
    if (!answering.value) return;
    missing.value = missing.value.filter((id) => answers.value[id] === undefined);
    clearTimeout(saveTimer);
    saveTimer = setTimeout(save, 1500);
}, { deep: true });
async function save() {
    if (!answering.value || sending.value) return;
    saving.value = true;
    try {
        const { data } = await axios.post(route('portal.examen.guardar', props.exam.id), { answers: answers.value }, { headers: { Accept: 'application/json' } });
        if (data.ok) savedAt.value = new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
    } catch (e) { /* se reintenta en el siguiente cambio */ } finally { saving.value = false; }
}

// ---- Archivos (preguntas "Subir archivo"): se suben al momento ----
const uploading = ref({});
async function upload({ q, file }) {
    if (file.size > 20 * 1048576) { message.warning('El archivo puede pesar máximo 20 MB.'); return; }
    uploading.value = { ...uploading.value, [q.id]: true };
    try {
        const fd = new FormData();
        fd.append('question_id', q.id);
        fd.append('file', file);
        const { data } = await axios.post(route('portal.examen.archivo', props.exam.id), fd, { headers: { Accept: 'application/json' } });
        answers.value = { ...answers.value, [q.id]: data.files };
        savedAt.value = new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
    } catch (e) {
        message.error(e.response?.data?.errors?.file?.[0] ?? e.response?.data?.message ?? 'No se pudo subir el archivo.');
    } finally { uploading.value = { ...uploading.value, [q.id]: false }; }
}
async function removeFile({ q, index }) {
    try {
        const { data } = await axios.post(route('portal.examen.archivo.quitar', props.exam.id), { question_id: q.id, index }, { headers: { Accept: 'application/json' } });
        const next = { ...answers.value };
        if (data.files.length) next[q.id] = data.files; else delete next[q.id];
        answers.value = next;
    } catch (e) { message.error('No se pudo quitar el archivo.'); }
}

// ---- Comenzar y enviar ----
const start = () => router.get(pageUrl.value, { iniciar: 1 }, { preserveScroll: false });
function submit(auto = false) {
    if (sending.value) return;
    const req = questionsOnly.value.filter((q) => q.required && answers.value[q.id] === undefined).map((q) => q.id);
    if (!auto && req.length) {
        missing.value = req;
        message.warning(`Te faltan ${req.length} pregunta${req.length === 1 ? '' : 's'} obligatoria${req.length === 1 ? '' : 's'}.`);
        nextTick(() => document.querySelector(`[data-q="${req[0]}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
        return;
    }
    const send = () => {
        sending.value = true;
        clearTimeout(saveTimer);
        router.post(route('portal.examen.responder', props.exam.id), { answers: answers.value, auto: auto ? 1 : 0, desde: props.app ? 'app' : '' }, {
            preserveScroll: false, onFinish: () => (sending.value = false),
            onError: (e) => message.error(e.answers ?? 'No se pudo enviar el examen.'),
        });
    };
    if (auto) { message.info('Se terminó el tiempo: tu examen se envió con tus respuestas.'); send(); return; }
    const blank = questionsOnly.value.length - answered.value;
    confirmAction({
        title: '¿Enviar tu examen?',
        content: blank ? `Dejaste ${blank} pregunta${blank === 1 ? '' : 's'} sin contestar. Ya enviado no podrás cambiar tus respuestas.` : 'Ya enviado no podrás cambiar tus respuestas.',
        okText: 'Enviar', onOk: send,
    });
}

const pct = computed(() => (props.attempt.score != null && props.exam.max_score ? Math.round((props.attempt.score / props.exam.max_score) * 100) : 0));
const tone = computed(() => (pct.value >= 80 ? '#2e9b43' : pct.value >= 60 ? '#f39200' : '#e3262b'));
</script>

<template>
    <div class="ex" :class="{ app }">
        <!-- Barra fija: tiempo, avance y guardado -->
        <div v-if="answering" class="ex__bar">
            <Link :href="backUrl" class="ex__back" title="Salir"><ArrowLeftOutlined /></Link>
            <div class="ex__prog">
                <small>{{ answered }} de {{ questionsOnly.length }} contestadas</small>
                <div class="ex__track"><i :style="{ width: progress + '%' }" /></div>
            </div>
            <span class="ex__saved"><CloudSyncOutlined :spin="saving" /> {{ saving ? 'Guardando…' : savedAt ? `Guardado ${savedAt}` : 'Se guarda solo' }}</span>
            <span v-if="clock" class="ex__clock" :class="{ low: left <= 60, mid: left > 60 && left <= 300 }"><FieldTimeOutlined /> {{ clock }}</span>
        </div>

        <div class="ex__wrap">
            <Link v-if="!answering && !app" :href="backUrl" class="ex__crumb"><ArrowLeftOutlined /> {{ exam.subject }}</Link>

            <!-- Encabezado del formulario -->
            <header class="ex__head">
                <div class="ex__band"><span class="ex__ic"><FormOutlined /></span><span class="ex__kind">Examen · {{ exam.subject }}</span></div>
                <div class="ex__hb">
                    <h1>{{ exam.title }}</h1>
                    <p class="ex__who"><UserOutlined /> {{ exam.teacher || 'Docente' }}</p>
                    <p v-if="exam.description" class="ex__desc">{{ exam.description }}</p>
                    <div class="ex__chips">
                        <span><OrderedListOutlined /> {{ exam.count }} pregunta{{ exam.count === 1 ? '' : 's' }}</span>
                        <span><TrophyOutlined /> {{ num(exam.max_score) }} puntos</span>
                        <span v-if="limit"><FieldTimeOutlined /> {{ limit }} minutos</span>
                        <span v-if="exam.due_at" :class="{ late: exam.overdue && !attempt.submitted }"><CalendarOutlined /> {{ exam.overdue ? 'Venció' : 'Cierra' }} {{ exam.due_at }}</span>
                    </div>
                    <p v-if="answering" class="ex__reqnote"><i>*</i> Indica que la pregunta es obligatoria</p>
                </div>
            </header>

            <!-- Antes de empezar (con tiempo límite) -->
            <section v-if="needsStart" class="ex__start">
                <span class="ex__big"><FieldTimeOutlined /></span>
                <h2>Tienes {{ limit }} minutos para contestar</h2>
                <p>El tiempo empieza a correr al pulsar <b>Comenzar</b> y no se detiene aunque cierres la página. Tus respuestas se guardan solas; al terminar el tiempo el examen se envía automáticamente.</p>
                <p v-if="exam.overdue" class="ex__warn"><InfoCircleOutlined /> La fecha límite ya pasó: se marcará como entregado con retraso.</p>
                <a-button type="primary" size="large" class="ex__go" @click="start"><PlayCircleFilled /> Comenzar examen</a-button>
            </section>

            <!-- Contestando -->
            <template v-else-if="answering">
                <p v-if="exam.overdue" class="ex__warn"><InfoCircleOutlined /> La fecha límite ya pasó: tu examen se marcará como entregado con retraso.</p>
                <ExamSheet v-model:answers="answers" :questions="exam.questions" mode="answer" :missing="missing" :uploading="uploading" @upload="upload" @remove-file="removeFile" />
                <div class="ex__send">
                    <a-button type="primary" size="large" class="ex__go" :loading="sending" @click="submit(false)"><SendOutlined /> Enviar examen</a-button>
                    <small>Revisa tus respuestas antes de enviar: solo tienes un intento.</small>
                </div>
            </template>

            <!-- Enviado -->
            <template v-else-if="attempt.submitted">
                <section class="ex__done" :style="{ '--t': tone }">
                    <template v-if="attempt.released">
                        <div class="ex__ring" :style="{ '--p': pct }"><div><b>{{ num(attempt.score) }}</b><small>de {{ num(exam.max_score) }}</small></div></div>
                        <div class="ex__dt">
                            <h2>{{ pct >= 80 ? '¡Excelente trabajo!' : pct >= 60 ? '¡Bien hecho!' : 'Sigue practicando' }}</h2>
                            <p>Enviado el {{ attempt.submitted_at }} · {{ pct }}% de aciertos</p>
                            <p v-if="attempt.feedback" class="ex__fb">{{ attempt.feedback }}</p>
                            <p v-if="!attempt.reveal" class="ex__mut"><LockOutlined /> Tu docente no muestra las respuestas correctas de este examen.</p>
                        </div>
                    </template>
                    <template v-else>
                        <span class="ex__big ok"><CheckCircleFilled /></span>
                        <div class="ex__dt">
                            <h2>{{ canAnswer ? 'Tu examen fue enviado' : 'Examen contestado' }}</h2>
                            <p>Enviado el {{ attempt.submitted_at }}.</p>
                            <p class="ex__mut"><ClockCircleOutlined /> La calificación aparecerá aquí cuando {{ exam.teacher || 'tu docente' }} la revise.</p>
                        </div>
                    </template>
                </section>
                <ExamSheet :questions="exam.questions" :answers="attempt.answers" :scores="attempt.released ? attempt.answer_scores : {}" mode="review" :reveal="attempt.reveal" :show-scores="attempt.released" />
            </template>

            <!-- Tutor sin respuesta todavía -->
            <section v-else class="ex__done">
                <span class="ex__big"><ClockCircleOutlined /></span>
                <div class="ex__dt"><h2>Aún no contesta este examen</h2><p>Cuando el alumno lo envíe podrás ver aquí su resultado.</p></div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.ex { flex: 1 1 auto; min-height: 0; overflow-y: auto; border-radius: 18px; background: linear-gradient(180deg, #efe9fd 0, #f3f6fb 340px); }
.ex.app { border-radius: 0; background: linear-gradient(180deg, #ece5fd 0, var(--m-bg, #f4f7fb) 300px); overflow: visible; }
.ex__wrap { max-width: 820px; margin: 0 auto; padding: 22px 18px 60px; display: flex; flex-direction: column; gap: 14px; }
.ex.app .ex__wrap { padding: 12px 14px 120px; }
.ex__crumb { align-self: flex-start; display: inline-flex; gap: 8px; align-items: center; font-weight: 700; font-size: 13.5px; color: #5b3bb3; padding: 6px 12px; border-radius: 99px; background: #fff; box-shadow: 0 4px 12px -8px rgba(91, 59, 179, .6); }

.ex__bar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; gap: 14px; padding: 10px 18px; background: rgba(255, 255, 255, .9); backdrop-filter: blur(12px);
    border-bottom: 1px solid #e6e1f2; }
.ex__back { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; color: #5b3bb3; background: #f3effc; flex: none; }
.ex__prog { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 5px; max-width: 420px; }
.ex__prog small { font-size: 12px; font-weight: 700; color: #4b4560; }
.ex__track { height: 8px; border-radius: 99px; background: #ece7f8; overflow: hidden; }
.ex__track i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #7c4ddb, #1d7fc9); transition: width .3s; }
.ex__saved { margin-left: auto; font-size: 12px; color: #6b6480; display: inline-flex; gap: 6px; align-items: center; white-space: nowrap; }
.ex__clock { display: inline-flex; gap: 6px; align-items: center; font-size: 16px; font-weight: 800; font-variant-numeric: tabular-nums; padding: 6px 14px; border-radius: 99px; color: #fff;
    background: linear-gradient(135deg, #2e9b43, #1f7a34); }
.ex__clock.mid { background: linear-gradient(135deg, #f39200, #d07c00); }
.ex__clock.low { background: linear-gradient(135deg, #ef5257, #c81e24); animation: ex-pulse 1s ease-in-out infinite; }
@keyframes ex-pulse { 50% { transform: scale(1.06); } }

.ex__head { border-radius: 18px; overflow: hidden; background: #fff; box-shadow: 0 16px 34px -24px rgba(91, 59, 179, .8); }
.ex__band { position: relative; display: flex; align-items: center; gap: 12px; padding: 16px 22px; color: #fff; background: linear-gradient(120deg, #5b3bb3, #7c4ddb 45%, #1d7fc9); overflow: hidden; }
.ex__band::after { content: ''; position: absolute; width: 180px; height: 180px; right: -40px; top: -90px; border-radius: 50%; background: rgba(255, 255, 255, .14); }
.ex__ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; background: rgba(255, 255, 255, .2); font-size: 18px; }
.ex__kind { font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.ex__hb { padding: 18px 22px 20px; display: flex; flex-direction: column; gap: 8px; }
.ex__hb h1 { margin: 0; font-size: 28px; font-weight: 800; letter-spacing: -.02em; color: #1f1b2e; line-height: 1.2; }
.ex__who { margin: 0; font-size: 13.5px; font-weight: 600; color: #625b78; display: inline-flex; gap: 6px; align-items: center; }
.ex__desc { margin: 4px 0 0; font-size: 14.5px; color: #3c3650; white-space: pre-wrap; line-height: 1.6; }
.ex__chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
.ex__chips span { display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 700; padding: 5px 12px; border-radius: 99px; background: #f3effc; color: #5b3bb3; }
.ex__chips span:nth-child(2) { background: #fff1dc; color: #b35f00; }
.ex__chips span:nth-child(3) { background: #e3f5e8; color: #1f7a34; }
.ex__chips span:nth-child(4) { background: #eaf4fc; color: #0f5a99; }
.ex__chips span.late { background: #fdeaea; color: #c81e24; }
.ex__reqnote { margin: 4px 0 0; font-size: 12.5px; color: #e3262b; }
.ex__reqnote i { font-style: normal; font-weight: 800; }

.ex__start, .ex__done { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 10px; padding: 30px 24px; border-radius: 18px; background: #fff;
    box-shadow: 0 12px 30px -24px rgba(40, 30, 90, .7); }
.ex__start h2, .ex__done h2 { margin: 0; font-size: 21px; font-weight: 800; color: #1f1b2e; }
.ex__start p, .ex__done p { margin: 0; font-size: 14px; color: #4b4560; max-width: 520px; line-height: 1.55; }
.ex__big { width: 64px; height: 64px; border-radius: 20px; display: grid; place-items: center; font-size: 30px; color: #fff; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); }
.ex__big.ok { background: linear-gradient(135deg, #34b04f, #1f7a34); }
.ex__go { height: 50px !important; padding: 0 28px !important; border-radius: 99px !important; font-weight: 800 !important; font-size: 15px !important;
    background: linear-gradient(135deg, #7c4ddb, #5b3bb3) !important; box-shadow: 0 12px 24px -12px rgba(124, 77, 219, .95) !important; }
.ex__warn { margin: 0; padding: 10px 14px; border-radius: 12px; background: #fff4e3; color: #8a4b00; font-size: 13px; font-weight: 600; display: flex; gap: 8px; align-items: center; }
.ex__send { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 10px 0; }
.ex__send small { font-size: 12.5px; color: #6b6480; }

.ex__done { flex-direction: row; text-align: left; gap: 22px; }
.ex__ring { --p: 0; flex: none; width: 118px; height: 118px; border-radius: 50%; display: grid; place-items: center; padding: 9px;
    background: conic-gradient(var(--t) calc(var(--p) * 1%), #eef0f5 0); }
.ex__ring > div { width: 100%; height: 100%; border-radius: 50%; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.ex__ring b { font-size: 28px; font-weight: 800; color: var(--t); line-height: 1; }
.ex__ring small { font-size: 12px; color: #6b6480; font-weight: 600; }
.ex__dt { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.ex__fb { padding: 10px 14px; border-radius: 12px; background: #eef6fd; color: #0f4b80 !important; white-space: pre-wrap; }
.ex__mut { font-size: 13px !important; color: #6b6480 !important; display: inline-flex; gap: 6px; align-items: center; }
@media (max-width: 640px) {
    .ex__hb h1 { font-size: 22px; }
    .ex__done { flex-direction: column; text-align: center; align-items: center; }
    .ex__saved { display: none; }
    .ex__bar { padding: 8px 12px; gap: 10px; }
}
</style>
