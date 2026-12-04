<script setup>
/**
 * Editor de preguntas del examen (como Google Forms): una tarjeta por pregunta con su tipo,
 * opciones, respuesta correcta, puntos, obligatoria y comentario; secciones para dividir el examen.
 * La tarjeta activa se resalta y muestra todas sus herramientas.
 */
import { computed, nextTick, ref } from 'vue';
import {
    PlusOutlined, CopyOutlined, DeleteOutlined, ArrowUpOutlined, ArrowDownOutlined, CloseOutlined, CheckOutlined,
    CheckCircleFilled, BorderOutlined, CheckSquareOutlined, DownSquareOutlined, SwapOutlined, EditOutlined, AlignLeftOutlined,
    DashOutlined, SplitCellsOutlined, CommentOutlined, KeyOutlined, MenuOutlined, CloudUploadOutlined, NumberOutlined, DatabaseOutlined,
} from '@ant-design/icons-vue';
import QuestionBank from '@/Components/Classroom/QuestionBank.vue';

const questions = defineModel({ type: Array, default: () => [] });
const props = defineProps({ error: { type: String, default: null }, classId: { type: Number, default: null }, examId: { type: Number, default: null } });
const bankOpen = ref(false);
/** Agrega las preguntas copiadas del banco al final del examen. */
function addFromBank(list) {
    for (const q of list) questions.value.push({ ...blank(q.type), ...q, description: q.description ?? '', feedback: q.feedback ?? '' });
    if (list.length) active.value = list[list.length - 1].id;
}

const TYPES = [
    { value: 'multiple', label: 'Opción múltiple', icon: CheckCircleFilled },
    { value: 'checkbox', label: 'Casillas', icon: CheckSquareOutlined },
    { value: 'dropdown', label: 'Desplegable', icon: DownSquareOutlined },
    { value: 'truefalse', label: 'Verdadero o falso', icon: SwapOutlined },
    { value: 'short', label: 'Respuesta corta', icon: EditOutlined },
    { value: 'paragraph', label: 'Pregunta abierta', icon: AlignLeftOutlined },
    { value: 'number', label: 'Respuesta numérica', icon: NumberOutlined },
    { value: 'file', label: 'Subir archivo', icon: CloudUploadOutlined },
    { value: 'scale', label: 'Escala lineal', icon: DashOutlined },
];
const TYPE = Object.fromEntries(TYPES.map((t) => [t.value, t]));
const CHOICE = ['multiple', 'checkbox', 'dropdown', 'truefalse'];
const TF = [{ id: 'v', label: 'Verdadero' }, { id: 'f', label: 'Falso' }];

const uid = (n = 10) => Math.random().toString(36).slice(2, 2 + n) + Date.now().toString(36).slice(-3);
const opt = (label = '') => ({ id: uid(8), label });

/** Pregunta nueva con valores por defecto según su tipo. */
function blank(type = 'multiple') {
    return { id: uid(), type, title: '', description: '', required: true, points: type === 'scale' || type === 'section' ? 0 : 1,
        options: type === 'truefalse' ? TF.map((o) => ({ ...o })) : CHOICE.includes(type) ? [opt('Opción 1'), opt('Opción 2')] : [],
        correct: [], accepted: [], feedback: '', scale: { min: 1, max: 5, min_label: '', max_label: '' }, answer: null, tolerance: 0, max_files: 1,
        _desc: false, _fb: false, _key: false };
}

const active = ref(questions.value[0]?.id ?? null);
const root = ref(null);
const numbered = computed(() => { let n = 0; return questions.value.map((q) => (q.type === 'section' ? null : ++n)); });
const total = computed(() => questions.value.reduce((t, q) => t + (Number(q.points) || 0), 0));

async function add(type = 'multiple', after = null) {
    const q = blank(type);
    const i = after ? questions.value.findIndex((x) => x.id === after) : questions.value.findIndex((x) => x.id === active.value);
    questions.value.splice(i >= 0 ? i + 1 : questions.value.length, 0, q);
    active.value = q.id;
    await nextTick();
    root.value?.querySelector(`[data-q="${q.id}"] .qb__title`)?.focus();
    root.value?.querySelector(`[data-q="${q.id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function duplicate(q) {
    const c = JSON.parse(JSON.stringify(q));
    c.id = uid();
    const map = {};
    if (q.type !== 'truefalse') c.options = c.options.map((o) => { const n = uid(8); map[o.id] = n; return { ...o, id: n }; });
    if (q.type !== 'truefalse') c.correct = c.correct.map((id) => map[id]).filter(Boolean);
    questions.value.splice(questions.value.indexOf(q) + 1, 0, c);
    active.value = c.id;
}
function remove(q) {
    const i = questions.value.indexOf(q);
    questions.value.splice(i, 1);
    active.value = questions.value[Math.max(0, i - 1)]?.id ?? null;
}
function move(q, d) {
    const i = questions.value.indexOf(q);
    const j = i + d;
    if (j < 0 || j >= questions.value.length) return;
    questions.value.splice(i, 1);
    questions.value.splice(j, 0, q);
}
function changeType(q, type) {
    const wasChoice = CHOICE.includes(q.type) && q.type !== 'truefalse';
    q.type = type;
    if (type === 'truefalse') { q.options = TF.map((o) => ({ ...o })); q.correct = []; }
    else if (CHOICE.includes(type) && !wasChoice) { q.options = [opt('Opción 1'), opt('Opción 2')]; q.correct = []; }
    if (type !== 'checkbox' && q.correct.length > 1) q.correct = q.correct.slice(0, 1);
    if (type === 'scale') q.points = 0;
    else if (!q.points) q.points = 1;
}
async function addOption(q) {
    q.options.push(opt(`Opción ${q.options.length + 1}`));
    await nextTick();
    const inputs = root.value?.querySelectorAll(`[data-q="${q.id}"] .qb__opt input`);
    inputs?.[inputs.length - 1]?.select();
}
function removeOption(q, o) {
    q.options.splice(q.options.indexOf(o), 1);
    q.correct = q.correct.filter((id) => id !== o.id);
}
function toggleCorrect(q, o) {
    if (q.type === 'checkbox') q.correct = q.correct.includes(o.id) ? q.correct.filter((x) => x !== o.id) : [...q.correct, o.id];
    else q.correct = q.correct[0] === o.id ? [] : [o.id];
}
function onOptKey(e, q, i) {
    if (e.key === 'Enter') { e.preventDefault(); if (i === q.options.length - 1) addOption(q); else e.target.closest('.qb__opts').querySelectorAll('input')[i + 1]?.focus(); }
}
const acceptedText = (q) => (q.accepted ?? []).join('\n');
const setAccepted = (q, v) => (q.accepted = v.split('\n').map((x) => x.trim()).filter(Boolean).slice(0, 20));

/** Avisos por pregunta (antes de guardar). */
const issue = (q) => {
    if (q.type === 'section') return null;
    if (!q.title.trim()) return 'Escribe la pregunta';
    if (CHOICE.includes(q.type) && q.type !== 'truefalse' && q.options.filter((o) => o.label.trim()).length < 2) return 'Necesita al menos 2 opciones';
    if (CHOICE.includes(q.type) && Number(q.points) > 0 && !q.correct.length) return 'Falta marcar la respuesta correcta';
    return null;
};
const scaleRange = (q) => Array.from({ length: q.scale.max - q.scale.min + 1 }, (_, i) => q.scale.min + i);
defineExpose({ add, total, issue, abrirBanco: () => (bankOpen.value = true), activar: (id) => (active.value = id) });
</script>

<template>
    <div ref="root" class="qb">
        <div v-if="!questions.length" class="qb__empty">
            <KeyOutlined />
            <b>Tu examen aún no tiene preguntas</b>
            <span>Agrega preguntas de opción múltiple, casillas, verdadero o falso, respuesta corta, párrafo o escala.</span>
            <a-button type="primary" size="large" class="qb__first" @click="add('multiple')"><PlusOutlined /> Agregar la primera pregunta</a-button>
        </div>

        <TransitionGroup name="qb-list" tag="div" class="qb__list">
            <section v-for="(q, i) in questions" :key="q.id" :data-q="q.id" class="qb__card"
                :class="{ on: active === q.id, sec: q.type === 'section', bad: active !== q.id && issue(q) }" @click="active = q.id">
                <!-- ===== Sección ===== -->
                <template v-if="q.type === 'section'">
                    <div class="qb__sectag"><SplitCellsOutlined /> Sección</div>
                    <input v-model="q.title" class="qb__title big" maxlength="500" placeholder="Título de la sección" />
                    <textarea v-model="q.description" class="qb__desc" rows="1" maxlength="1500" placeholder="Descripción (opcional)" />
                </template>

                <!-- ===== Pregunta ===== -->
                <template v-else>
                    <div class="qb__head">
                        <span class="qb__num">{{ numbered[i] }}</span>
                        <input v-model="q.title" class="qb__title" maxlength="500" placeholder="Pregunta" />
                        <a-select v-if="active === q.id" :value="q.type" class="qb__type" popup-class-name="qb-type-pop" @change="(v) => changeType(q, v)">
                            <a-select-option v-for="t in TYPES" :key="t.value" :value="t.value"><span class="qb__topt"><component :is="t.icon" /> {{ t.label }}</span></a-select-option>
                        </a-select>
                        <span v-else class="qb__typetag"><component :is="TYPE[q.type]?.icon" /> {{ TYPE[q.type]?.label }}</span>
                    </div>
                    <textarea v-if="q._desc || q.description" v-model="q.description" class="qb__desc" rows="1" maxlength="1500" placeholder="Descripción o instrucciones de la pregunta" />

                    <!-- Opciones -->
                    <div v-if="CHOICE.includes(q.type)" class="qb__opts">
                        <div v-for="(o, oi) in q.options" :key="o.id" class="qb__opt" :class="{ ok: q.correct.includes(o.id) }">
                            <span class="qb__mark" :class="q.type">
                                <template v-if="q.type === 'dropdown'">{{ oi + 1 }}.</template>
                                <CheckSquareOutlined v-else-if="q.type === 'checkbox' && q.correct.includes(o.id)" />
                                <BorderOutlined v-else-if="q.type === 'checkbox'" />
                                <i v-else />
                            </span>
                            <input v-model="o.label" maxlength="300" :readonly="q.type === 'truefalse'" @keydown="onOptKey($event, q, oi)" />
                            <a-tooltip :title="q.correct.includes(o.id) ? 'Respuesta correcta' : 'Marcar como correcta'">
                                <button type="button" class="qb__ok" :class="{ on: q.correct.includes(o.id) }" @click.stop="toggleCorrect(q, o)"><CheckOutlined /></button>
                            </a-tooltip>
                            <button v-if="q.type !== 'truefalse' && q.options.length > 2" type="button" class="qb__x" title="Quitar opción" @click.stop="removeOption(q, o)"><CloseOutlined /></button>
                        </div>
                        <button v-if="q.type !== 'truefalse' && q.options.length < 20" type="button" class="qb__addopt" @click.stop="addOption(q)">
                            <span class="qb__mark" :class="q.type"><template v-if="q.type === 'dropdown'">{{ q.options.length + 1 }}.</template><BorderOutlined v-else-if="q.type === 'checkbox'" /><i v-else /></span>
                            Agregar opción
                        </button>
                        <small class="qb__hint"><CheckOutlined /> {{ q.type === 'checkbox' ? 'Marca todas las respuestas correctas: se califica bien solo si elige exactamente esas.' : 'Marca la respuesta correcta con la palomita.' }}</small>
                    </div>

                    <!-- Respuesta corta -->
                    <div v-else-if="q.type === 'short'" class="qb__text">
                        <div class="qb__fake">Texto de respuesta corta</div>
                        <label class="qb__acc">
                            <span><KeyOutlined /> Respuestas aceptadas <small>(una por renglón; sin importar mayúsculas ni acentos)</small></span>
                            <textarea :value="acceptedText(q)" rows="2" maxlength="2000" placeholder="Ej. fotosíntesis" @input="setAccepted(q, $event.target.value)" />
                            <small v-if="!q.accepted?.length && q.points > 0" class="qb__warn">Sin respuestas aceptadas la calificas tú al revisar.</small>
                        </label>
                    </div>
                    <div v-else-if="q.type === 'paragraph'" class="qb__text">
                        <div class="qb__fake long">El alumno escribe su respuesta con sus palabras</div>
                        <small v-if="q.points > 0" class="qb__hint"><EditOutlined /> Esta pregunta la calificas tú al revisar las respuestas.</small>
                    </div>

                    <!-- Respuesta numérica -->
                    <div v-else-if="q.type === 'number'" class="qb__text">
                        <div class="qb__fake">El alumno escribe un número (acepta decimales)</div>
                        <div class="qb__numans">
                            <label><span><KeyOutlined /> Respuesta correcta</span><a-input-number v-model:value="q.answer" placeholder="Ej. 42.5" style="width: 160px" /></label>
                            <label><span>Margen aceptado (±)</span><a-input-number v-model:value="q.tolerance" :min="0" placeholder="0" style="width: 120px" /></label>
                        </div>
                        <small v-if="q.answer == null && q.points > 0" class="qb__warn">Sin respuesta correcta la calificas tú al revisar.</small>
                        <small v-else class="qb__hint"><CheckOutlined /> Se califica sola: correcta si está entre {{ (Number(q.answer) - Number(q.tolerance || 0)).toString() }} y {{ (Number(q.answer) + Number(q.tolerance || 0)).toString() }}.</small>
                    </div>

                    <!-- Subir archivo -->
                    <div v-else-if="q.type === 'file'" class="qb__text">
                        <div class="qb__drop"><CloudUploadOutlined /> El alumno sube su archivo (foto, PDF, Word, Excel…) · máx. 20 MB c/u</div>
                        <label class="qb__mf"><span>Archivos permitidos</span>
                            <a-select v-model:value="q.max_files" :options="[1, 2, 3, 4, 5].map((n) => ({ value: n, label: n === 1 ? '1 archivo' : `Hasta ${n} archivos` }))" style="width: 170px" />
                        </label>
                        <small v-if="q.points > 0" class="qb__hint"><EditOutlined /> La calificas tú al revisar: verás el archivo de cada alumno.</small>
                    </div>

                    <!-- Escala -->
                    <div v-else-if="q.type === 'scale'" class="qb__scale">
                        <div class="qb__srange">
                            <a-select v-model:value="q.scale.min" :options="[{ value: 0, label: '0' }, { value: 1, label: '1' }]" style="width: 70px" />
                            <span>a</span>
                            <a-select v-model:value="q.scale.max" :options="[2, 3, 4, 5, 6, 7, 8, 9, 10].map((v) => ({ value: v, label: String(v) }))" style="width: 70px" />
                        </div>
                        <div class="qb__slabels">
                            <input v-model="q.scale.min_label" maxlength="60" :placeholder="`Etiqueta para ${q.scale.min} (opcional)`" />
                            <input v-model="q.scale.max_label" maxlength="60" :placeholder="`Etiqueta para ${q.scale.max} (opcional)`" />
                        </div>
                        <div class="qb__sprev"><span v-for="n in scaleRange(q)" :key="n"><i />{{ n }}</span></div>
                        <small class="qb__hint">La escala es una pregunta de opinión: no suma puntos.</small>
                    </div>

                    <!-- Comentario al revisar -->
                    <label v-if="q._fb || q.feedback" class="qb__fb">
                        <span><CommentOutlined /> Comentario para el alumno al ver la revisión</span>
                        <textarea v-model="q.feedback" rows="2" maxlength="1000" placeholder="Ej. Repasa la página 42 del libro." />
                    </label>

                    <p v-if="issue(q) && active !== q.id" class="qb__issue">{{ issue(q) }}</p>

                    <!-- Pie de la tarjeta -->
                    <footer v-if="active === q.id" class="qb__foot">
                        <span v-if="q.type !== 'scale'" class="qb__pts">
                            <a-input-number v-model:value="q.points" :min="0" :max="100" :precision="1" size="small" :controls="false" />
                            <small>{{ Number(q.points) === 1 ? 'punto' : 'puntos' }}</small>
                        </span>
                        <span class="qb__sp" />
                        <a-tooltip title="Agregar descripción"><button type="button" class="qb__ib" :class="{ on: q._desc || q.description }" @click.stop="q._desc = !q._desc"><MenuOutlined /></button></a-tooltip>
                        <a-tooltip title="Comentario al revisar"><button type="button" class="qb__ib" :class="{ on: q._fb || q.feedback }" @click.stop="q._fb = !q._fb"><CommentOutlined /></button></a-tooltip>
                        <a-tooltip title="Subir"><button type="button" class="qb__ib" :disabled="i === 0" @click.stop="move(q, -1)"><ArrowUpOutlined /></button></a-tooltip>
                        <a-tooltip title="Bajar"><button type="button" class="qb__ib" :disabled="i === questions.length - 1" @click.stop="move(q, 1)"><ArrowDownOutlined /></button></a-tooltip>
                        <a-tooltip title="Duplicar"><button type="button" class="qb__ib" @click.stop="duplicate(q)"><CopyOutlined /></button></a-tooltip>
                        <a-tooltip title="Eliminar"><button type="button" class="qb__ib danger" @click.stop="remove(q)"><DeleteOutlined /></button></a-tooltip>
                        <span class="qb__vr" />
                        <label class="qb__req">Obligatoria <a-switch v-model:checked="q.required" size="small" /></label>
                    </footer>
                    <span v-else-if="q.points > 0" class="qb__ptsbadge">{{ q.points }} pt{{ Number(q.points) === 1 ? '' : 's' }}</span>
                </template>

                <footer v-if="q.type === 'section' && active === q.id" class="qb__foot">
                    <span class="qb__sp" />
                    <a-tooltip title="Subir"><button type="button" class="qb__ib" :disabled="i === 0" @click.stop="move(q, -1)"><ArrowUpOutlined /></button></a-tooltip>
                    <a-tooltip title="Bajar"><button type="button" class="qb__ib" :disabled="i === questions.length - 1" @click.stop="move(q, 1)"><ArrowDownOutlined /></button></a-tooltip>
                    <a-tooltip title="Eliminar sección"><button type="button" class="qb__ib danger" @click.stop="remove(q)"><DeleteOutlined /></button></a-tooltip>
                </footer>
            </section>
        </TransitionGroup>
        <QuestionBank v-if="classId" v-model:open="bankOpen" :class-id="classId" :exclude-id="examId" @add="addFromBank" />

        <p v-if="error" class="qb__err">{{ error }}</p>

        <div v-if="questions.length || classId" class="qb__bar">
            <button v-if="questions.length" type="button" class="qb__add" @click="add('multiple')"><PlusOutlined /> Pregunta</button>
            <button v-if="questions.length" type="button" class="qb__add alt" @click="add('section')"><SplitCellsOutlined /> Sección</button>
            <button v-if="classId" type="button" class="qb__add bank" @click="bankOpen = true"><DatabaseOutlined /> Reutilizar preguntas</button>
            <span class="qb__sum"><b>{{ questions.filter((q) => q.type !== 'section').length }}</b> preguntas · <b>{{ total }}</b> puntos</span>
        </div>
    </div>
</template>

<style scoped>
.qb { --qc: #7c4ddb; display: flex; flex-direction: column; gap: 12px; }
.qb__list { display: flex; flex-direction: column; gap: 12px; }
.qb__empty { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; padding: 34px 20px; border: 2px dashed #d9cdf5; border-radius: 16px; background: #faf7ff; color: #5b4a86; }
.qb__empty > .anticon { font-size: 34px; color: var(--qc); }
.qb__empty b { font-size: 16px; color: #2d1f55; }
.qb__empty span { font-size: 13px; max-width: 420px; }
.qb__first { margin-top: 8px; border-radius: 99px !important; background: linear-gradient(135deg, #7c4ddb, #5b3bb3) !important; }

.qb__card { position: relative; background: #fff; border: 1px solid #e3ddf3; border-radius: 14px; padding: 18px 20px 14px 24px; display: flex; flex-direction: column; gap: 12px;
    cursor: pointer; transition: box-shadow .18s, border-color .18s; }
.qb__card::before { content: ''; position: absolute; left: -1px; top: 14px; bottom: 14px; width: 5px; border-radius: 0 5px 5px 0; background: transparent; transition: background .18s; }
.qb__card:hover { border-color: #cfc2f0; }
.qb__card.on { cursor: default; border-color: #c7b6f2; box-shadow: 0 14px 30px -20px rgba(124, 77, 219, .7); }
.qb__card.on::before { background: linear-gradient(180deg, #7c4ddb, #1d7fc9); top: 0; bottom: 0; border-radius: 14px 0 0 14px; width: 6px; }
.qb__card.bad { border-color: #f4c7c3; }
.qb__card.sec { background: linear-gradient(120deg, #f3eefe, #fff 65%); border-color: #d6c8f6; }
.qb__sectag { align-self: flex-start; display: inline-flex; gap: 6px; align-items: center; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    color: #fff; background: linear-gradient(135deg, #7c4ddb, #5b3bb3); padding: 4px 10px; border-radius: 99px; }

.qb__head { display: flex; align-items: flex-start; gap: 12px; }
.qb__num { flex: none; width: 28px; height: 28px; margin-top: 8px; border-radius: 9px;  font-size: 13px; font-weight: 800; color: #fff;
    background: linear-gradient(135deg, #7c4ddb, #1d7fc9); display: inline-flex !important; align-items: center; justify-content: center; text-align: center; line-height: 1; }
.qb__title { flex: 1; min-width: 0; border: 0; border-bottom: 1px solid transparent; background: #f6f4fb; border-radius: 8px 8px 0 0; padding: 10px 12px; font: inherit; font-size: 15.5px;
    font-weight: 600; color: #1f1b2e; outline: 0; transition: border-color .15s, background .15s; }
.qb__title:focus { background: #f1edfb; border-bottom: 2px solid var(--qc); }
.qb__title.big { font-size: 20px; font-weight: 800; }
.qb__card:not(.on) .qb__title { background: transparent; padding-left: 0; }
.qb__type { width: 210px; flex: none; }
.qb__type :deep(.ant-select-selector) { height: 44px !important; border-radius: 10px !important; align-items: center; }
.qb__topt { display: inline-flex; align-items: center; gap: 10px; }
.qb__typetag { flex: none; display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 700; color: #6b5a9a; background: #f3effc; padding: 5px 10px; border-radius: 99px; margin-top: 8px; }
.qb__desc { border: 0; border-bottom: 1px solid #e6e1f2; background: none; resize: vertical; font: inherit; font-size: 13.5px; color: #4b4560; padding: 4px 0 6px 40px; outline: 0; }
.qb__desc:focus { border-bottom-color: var(--qc); }
.qb__card.sec .qb__desc { padding-left: 0; }

.qb__opts { display: flex; flex-direction: column; gap: 4px; padding-left: 40px; }
.qb__opt { display: flex; align-items: center; gap: 10px; padding: 3px 6px 3px 8px; border-radius: 10px; transition: background .12s; }
.qb__opt.ok { background: #e8f6ec; }
.qb__opt input { flex: 1; min-width: 0; border: 0; border-bottom: 1px solid transparent; background: none; font: inherit; font-size: 14px; padding: 7px 2px; outline: 0; color: #2a2638; }
.qb__opt input:hover { border-bottom-color: #e2dcef; }
.qb__opt input:focus { border-bottom: 2px solid var(--qc); }
.qb__opt.ok input { font-weight: 700; color: #1f7a34; }
.qb__mark { flex: none; width: 20px; display: grid; place-items: center; color: #9a93ad; font-size: 17px; }
.qb__mark i { width: 17px; height: 17px; border-radius: 50%; border: 2px solid #b6aecb; }
.qb__mark.dropdown { font-size: 13px; font-weight: 700; color: #6b6480; }
.qb__opt.ok .qb__mark { color: #2e9b43; }
.qb__opt.ok .qb__mark i { border-color: #2e9b43; background: radial-gradient(circle, #2e9b43 45%, transparent 50%); }
.qb__ok { width: 32px; height: 32px; border-radius: 50%; border: 1px solid #d9d3e8; background: #fff; color: #b3abc6; cursor: pointer; display: grid; place-items: center; flex: none; transition: all .15s; }
.qb__ok:hover { border-color: #2e9b43; color: #2e9b43; }
.qb__ok.on { background: linear-gradient(135deg, #34b04f, #1f7a34); border-color: transparent; color: #fff; box-shadow: 0 6px 12px -6px rgba(46, 155, 67, .8); }
.qb__x { width: 32px; height: 32px; border-radius: 50%; border: 0; background: none; color: #8a84a0; cursor: pointer; flex: none; }
.qb__x:hover { background: #f3f1f8; color: #d93025; }
.qb__addopt { display: flex; align-items: center; gap: 10px; border: 0; background: none; padding: 8px 8px; font: inherit; font-size: 14px; color: #7a7290; cursor: pointer; text-align: left; border-radius: 10px; }
.qb__addopt:hover { background: #f6f4fb; color: var(--qc); }
.qb__hint { display: flex; gap: 6px; align-items: center; font-size: 12px; color: #6b6480; margin-top: 2px; }
.qb__hint .anticon { color: #2e9b43; }

.qb__text { padding-left: 40px; display: flex; flex-direction: column; gap: 10px; }
.qb__fake { border-bottom: 1px dotted #b6aecb; color: #9a93ad; font-size: 13.5px; padding: 8px 0; max-width: 360px; }
.qb__fake.long { max-width: none; }
.qb__acc, .qb__fb { display: flex; flex-direction: column; gap: 6px; background: #f7fbf8; border: 1px solid #d5ecdb; border-radius: 12px; padding: 10px 12px; }
.qb__acc > span, .qb__fb > span { font-size: 12.5px; font-weight: 700; color: #1f7a34; display: inline-flex; gap: 6px; align-items: center; }
.qb__acc small { font-weight: 500; color: #5f7a66; }
.qb__acc textarea, .qb__fb textarea { border: 1px solid #d5ecdb; border-radius: 8px; background: #fff; font: inherit; font-size: 13.5px; padding: 8px 10px; outline: 0; resize: vertical; }
.qb__fb { margin-left: 40px; background: #f5f9fe; border-color: #d3e5f6; }
.qb__fb > span { color: #0f5a99; }
.qb__fb textarea { border-color: #d3e5f6; }
.qb__warn { color: #b35f00 !important; font-weight: 600; }

.qb__scale { padding-left: 40px; display: flex; flex-direction: column; gap: 10px; }
.qb__srange { display: flex; align-items: center; gap: 10px; font-size: 13px; color: #6b6480; }
.qb__slabels { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; max-width: 520px; }
.qb__slabels input { border: 0; border-bottom: 1px solid #e2dcef; background: none; font: inherit; font-size: 13.5px; padding: 6px 2px; outline: 0; }
.qb__slabels input:focus { border-bottom: 2px solid var(--qc); }
.qb__sprev { display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: #6b6480; }
.qb__sprev span { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.qb__sprev i { width: 16px; height: 16px; border-radius: 50%; border: 2px solid #b6aecb; }

.qb__issue { margin: 0; padding-left: 40px; font-size: 12.5px; font-weight: 600; color: #d93025; }
.qb__foot { display: flex; align-items: center; gap: 2px; padding-top: 10px; margin-top: 2px; border-top: 1px solid #efebf7; flex-wrap: wrap; }
.qb__pts { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px 3px 4px; border-radius: 99px; background: #f3effc; }
.qb__pts :deep(.ant-input-number) { width: 56px; border-radius: 99px; }
.qb__pts :deep(input) { text-align: center; font-weight: 800; color: var(--qc); }
.qb__pts small { font-size: 12.5px; font-weight: 700; color: #6b5a9a; }
.qb__sp { flex: 1; }
.qb__ib { width: 36px; height: 36px; border-radius: 50%; border: 0; background: none; color: #625b78; cursor: pointer; display: grid; place-items: center; font-size: 15px; }
.qb__ib:hover:not(:disabled) { background: #f3f1f8; color: var(--qc); }
.qb__ib:disabled { opacity: .35; cursor: default; }
.qb__ib.on { color: var(--qc); background: #f3effc; }
.qb__ib.danger:hover { color: #d93025; background: #fdecea; }
.qb__vr { width: 1px; height: 26px; background: #e6e1f2; margin: 0 8px; }
.qb__req { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #4b4560; cursor: pointer; }
.qb__ptsbadge { position: absolute; top: 16px; right: 18px; font-size: 11.5px; font-weight: 800; color: #6b5a9a; background: #f3effc; padding: 3px 9px; border-radius: 99px; }
.qb__card:not(.on) .qb__head { padding-right: 150px; }
.qb__card:not(.on) .qb__typetag { position: absolute; right: 70px; top: 8px; }

.qb__err { margin: 0; padding: 10px 14px; border-radius: 12px; background: #fdecea; color: #b3261e; font-size: 13px; font-weight: 600; }
.qb__bar { position: sticky; bottom: -4px; z-index: 2; display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 16px; background: rgba(255, 255, 255, .92);
    backdrop-filter: blur(8px); border: 1px solid #e3ddf3; box-shadow: 0 -8px 24px -18px rgba(60, 40, 120, .6); }
.qb__add { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 99px; border: 0; cursor: pointer; font: inherit; font-size: 14px; font-weight: 700;
    color: #fff; background: linear-gradient(135deg, #7c4ddb, #5b3bb3); box-shadow: 0 8px 16px -10px rgba(124, 77, 219, .9); }
.qb__add.alt { background: #f3effc; color: #5b3bb3; box-shadow: none; }
.qb__add.bank { background: linear-gradient(135deg, #12a4a0, #0e7f78); box-shadow: 0 8px 16px -10px rgba(18, 164, 160, .9); }
.qb__numans { display: flex; flex-wrap: wrap; gap: 14px; }
.qb__numans label, .qb__mf { display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; font-weight: 700; color: #1f7a34; }
.qb__numans label span { display: inline-flex; gap: 6px; align-items: center; }
.qb__mf { color: #4b4560; }
.qb__drop { display: flex; align-items: center; gap: 10px; padding: 14px; border: 2px dashed #c9bdf0; border-radius: 12px; color: #6b5a9a; font-size: 13px; background: #faf8ff; }
.qb__drop .anticon { font-size: 20px; color: #7c4ddb; }
.qb__sum { margin-left: auto; font-size: 13px; color: #6b6480; }
.qb__sum b { color: #2d1f55; }

.qb-list-move, .qb-list-enter-active, .qb-list-leave-active { transition: all .25s ease; }
.qb-list-enter-from, .qb-list-leave-to { opacity: 0; transform: translateY(8px); }
.qb-list-leave-active { position: absolute; width: 100%; }
@media (max-width: 700px) {
    .qb__head { flex-wrap: wrap; }
    .qb__type { width: 100%; }
    .qb__opts, .qb__text, .qb__scale, .qb__desc, .qb__issue { padding-left: 0; }
    .qb__fb { margin-left: 0; }
    .qb__card:not(.on) .qb__head { padding-right: 0; }
    .qb__card:not(.on) .qb__typetag { position: static; }
}
</style>
