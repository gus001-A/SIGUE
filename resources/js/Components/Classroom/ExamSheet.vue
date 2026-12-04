<script setup>
/**
 * Hoja del examen (como un formulario de Google Forms):
 *  - mode="answer": el alumno contesta (opción múltiple, casillas, desplegable, V/F, texto, escala).
 *  - mode="review": respuestas ya enviadas con aciertos y errores; con `reveal` muestra la clave y
 *    los comentarios; con `gradable` el docente ajusta los puntos de cada pregunta.
 */
import { computed } from 'vue';
import { CheckOutlined, CloseOutlined, CheckCircleFilled, CloseCircleFilled, ClockCircleOutlined, CommentOutlined, SplitCellsOutlined, CloudUploadOutlined, PaperClipOutlined, LoadingOutlined } from '@ant-design/icons-vue';
import { num } from '@/lib/format';

const props = defineProps({
    questions: { type: Array, default: () => [] },
    answers: { type: Object, default: () => ({}) },
    scores: { type: Object, default: () => ({}) },
    mode: { type: String, default: 'answer' },
    reveal: { type: Boolean, default: false },
    gradable: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    missing: { type: Array, default: () => [] },
    showScores: { type: Boolean, default: true },
    uploading: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['update:answers', 'update:scores', 'upload', 'remove-file']);
const files = (q) => (Array.isArray(val(q)) ? val(q) : []);
function pickFile(q, e) {
    const f = e.target.files?.[0];
    e.target.value = '';
    if (f) emit('upload', { q, file: f });
}
const size = (s) => (!s ? '' : s > 1048576 ? `${(s / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(s / 1024))} KB`);

const CHOICE = ['multiple', 'checkbox', 'dropdown', 'truefalse'];
const answering = computed(() => props.mode === 'answer' && !props.disabled);
const numbered = computed(() => { let n = 0; return props.questions.map((q) => (q.type === 'section' ? null : ++n)); });

const val = (q) => props.answers?.[q.id];
const set = (q, v) => {
    const next = { ...(props.answers ?? {}) };
    if (v === null || v === '' || (Array.isArray(v) && !v.length)) delete next[q.id]; else next[q.id] = v;
    emit('update:answers', next);
};
const picked = (q, o) => [].concat(val(q) ?? []).map(String).includes(String(o.id));
function choose(q, o) {
    if (!answering.value) return;
    if (q.type === 'checkbox') {
        const cur = [].concat(val(q) ?? []).map(String);
        set(q, cur.includes(o.id) ? cur.filter((x) => x !== o.id) : [...cur, o.id]);
    } else set(q, picked(q, o) && !q.required ? null : o.id);
}
const isCorrect = (q, o) => (q.correct ?? []).includes(o.id);

/** Puntos obtenidos (null = por revisar, undefined = no se califica). */
const got = (q) => (Object.prototype.hasOwnProperty.call(props.scores ?? {}, q.id) ? props.scores[q.id] : (q.points > 0 && q.manual && val(q) != null ? null : undefined));
function tone(q) {
    if (props.mode !== 'review' || !props.showScores || !(q.points > 0)) return '';
    const g = got(q);
    if (g === null || g === undefined) return val(q) == null ? 'bad' : 'wait';
    return Number(g) >= Number(q.points) ? 'ok' : Number(g) > 0 ? 'half' : 'bad';
}
const setScore = (q, v) => emit('update:scores', { ...(props.scores ?? {}), [q.id]: v === '' || v === undefined ? null : v });
const range = (q) => Array.from({ length: (q.scale?.max ?? 5) - (q.scale?.min ?? 1) + 1 }, (_, i) => (q.scale?.min ?? 1) + i);
const label = (q) => q.options?.find((o) => String(o.id) === String(val(q)))?.label;
</script>

<template>
    <div class="es" :class="[`is-${mode}`]">
        <template v-for="(q, i) in questions" :key="q.id">
            <!-- Sección -->
            <header v-if="q.type === 'section'" class="es__sec">
                <span><SplitCellsOutlined /> Sección</span>
                <h3>{{ q.title }}</h3>
                <p v-if="q.description">{{ q.description }}</p>
            </header>

            <section v-else class="es__q" :class="[tone(q), { miss: missing.includes(q.id) }]" :data-q="q.id">
                <div class="es__h">
                    <span class="es__n">{{ numbered[i] }}</span>
                    <div class="es__t">
                        <b>{{ q.title }}<i v-if="q.required && mode === 'answer'" class="es__req">*</i></b>
                        <p v-if="q.description">{{ q.description }}</p>
                    </div>
                    <span v-if="mode === 'review' && showScores && q.points > 0 && !gradable" class="es__pts" :class="tone(q)">
                        <template v-if="got(q) === null"><ClockCircleOutlined /> Por revisar</template>
                        <template v-else>{{ num(got(q) ?? 0) }}/{{ num(q.points) }}</template>
                    </span>
                    <span v-else-if="mode === 'review' && q.points > 0 && gradable" class="es__grade" :class="tone(q)" @click.stop>
                        <a-input-number :value="got(q)" :min="0" :max="q.points" :precision="2" size="small" :controls="false" placeholder="—" @change="(v) => setScore(q, v)" />
                        <small>/{{ num(q.points) }}</small>
                    </span>
                    <span v-else-if="q.points > 0" class="es__pts plain">{{ num(q.points) }} pt{{ Number(q.points) === 1 ? '' : 's' }}</span>
                </div>

                <!-- Opciones -->
                <div v-if="CHOICE.includes(q.type) && (q.type !== 'dropdown' || mode === 'review')" class="es__opts">
                    <button v-for="o in q.options" :key="o.id" type="button" class="es__o"
                        :class="{ on: picked(q, o), right: mode === 'review' && reveal && isCorrect(q, o), wrong: mode === 'review' && picked(q, o) && reveal && !isCorrect(q, o) }"
                        :disabled="!answering" @click="choose(q, o)">
                        <span class="es__mk" :class="q.type === 'checkbox' ? 'sq' : 'rd'"><CheckOutlined v-if="q.type === 'checkbox' && picked(q, o)" /></span>
                        <span class="es__ol">{{ o.label }}</span>
                        <template v-if="mode === 'review' && reveal">
                            <CheckCircleFilled v-if="isCorrect(q, o) && picked(q, o)" class="es__ic ok" />
                            <CloseCircleFilled v-else-if="picked(q, o)" class="es__ic bad" />
                            <small v-else-if="isCorrect(q, o)" class="es__ck">Respuesta correcta</small>
                        </template>
                    </button>
                </div>
                <a-select v-else-if="q.type === 'dropdown'" :value="val(q) ?? undefined" :options="q.options.map((o) => ({ value: o.id, label: o.label }))" placeholder="Elige una opción"
                    :disabled="!answering" allow-clear size="large" class="es__dd" @change="(v) => set(q, v ?? null)" />

                <!-- Texto -->
                <template v-else-if="q.type === 'short'">
                    <input v-if="answering" class="es__in" :value="val(q) ?? ''" maxlength="500" placeholder="Tu respuesta" @input="set(q, $event.target.value)" />
                    <p v-else class="es__ans" :class="{ empty: !val(q) }">{{ val(q) || 'Sin respuesta' }}</p>
                    <p v-if="mode === 'review' && reveal && q.accepted?.length" class="es__key"><CheckOutlined /> Respuestas aceptadas: <b>{{ q.accepted.join(' · ') }}</b></p>
                </template>
                <template v-else-if="q.type === 'paragraph'">
                    <a-textarea v-if="answering" :value="val(q) ?? ''" :auto-size="{ minRows: 3, maxRows: 12 }" :maxlength="5000" placeholder="Tu respuesta" class="es__ta" @update:value="(v) => set(q, v)" />
                    <p v-else class="es__ans long" :class="{ empty: !val(q) }">{{ val(q) || 'Sin respuesta' }}</p>
                </template>

                <!-- Respuesta numérica -->
                <template v-else-if="q.type === 'number'">
                    <input v-if="answering" class="es__in num" inputmode="decimal" :value="val(q) ?? ''" maxlength="40" placeholder="Escribe un número" @input="set(q, $event.target.value.trim())" />
                    <p v-else class="es__ans" :class="{ empty: val(q) == null }">{{ val(q) ?? 'Sin respuesta' }}</p>
                    <p v-if="mode === 'review' && reveal && q.answer != null" class="es__key"><CheckOutlined /> Respuesta correcta: <b>{{ q.answer }}</b><template v-if="Number(q.tolerance)"> (± {{ q.tolerance }})</template></p>
                </template>

                <!-- Subir archivo -->
                <div v-else-if="q.type === 'file'" class="es__files">
                    <div v-for="f in files(q)" :key="f.index" class="es__file">
                        <PaperClipOutlined />
                        <a v-if="f.url" :href="f.url" target="_blank" rel="noopener">{{ f.name }}</a><span v-else>{{ f.name }}</span>
                        <small>{{ size(f.size) }}</small>
                        <button v-if="answering" type="button" class="es__fx" title="Quitar" @click="emit('remove-file', { q, index: f.index })"><CloseOutlined /></button>
                    </div>
                    <label v-if="answering && files(q).length < (q.max_files ?? 1)" class="es__up" :class="{ busy: uploading[q.id] }">
                        <input type="file" hidden :disabled="uploading[q.id]" @change="pickFile(q, $event)" />
                        <LoadingOutlined v-if="uploading[q.id]" /><CloudUploadOutlined v-else />
                        <span><b>{{ uploading[q.id] ? 'Subiendo…' : files(q).length ? 'Agregar otro archivo' : 'Subir archivo' }}</b><small>Foto, PDF, Word, Excel… · máx. 20 MB<template v-if="(q.max_files ?? 1) > 1"> · hasta {{ q.max_files }} archivos</template></small></span>
                    </label>
                    <p v-if="!answering && !files(q).length" class="es__ans empty">No subió archivo</p>
                </div>

                <!-- Escala -->
                <div v-else-if="q.type === 'scale'" class="es__scale">
                    <small v-if="q.scale?.min_label">{{ q.scale.min_label }}</small>
                    <button v-for="n in range(q)" :key="n" type="button" class="es__sv" :class="{ on: Number(val(q)) === n && val(q) !== undefined }" :disabled="!answering"
                        @click="set(q, Number(val(q)) === n && val(q) !== undefined && !q.required ? null : n)">
                        <em>{{ n }}</em><i />
                    </button>
                    <small v-if="q.scale?.max_label">{{ q.scale.max_label }}</small>
                </div>

                <p v-if="mode === 'review' && q.type === 'dropdown' && !val(q)" class="es__ans empty">Sin respuesta</p>
                <p v-if="mode === 'review' && reveal && q.feedback" class="es__fb"><CommentOutlined /> {{ q.feedback }}</p>
                <p v-if="missing.includes(q.id)" class="es__miss">Esta pregunta es obligatoria.</p>
            </section>
        </template>
    </div>
</template>

<style scoped>
.es { display: flex; flex-direction: column; gap: 14px; }
.es__sec { padding: 18px 22px; border-radius: 16px; color: #fff; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); box-shadow: 0 14px 28px -20px rgba(124, 77, 219, .9); }
.es__sec span { display: inline-flex; gap: 6px; align-items: center; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
.es__sec h3 { margin: 6px 0 0; font-size: 20px; font-weight: 800; color: #fff; }
.es__sec p { margin: 6px 0 0; font-size: 13.5px; opacity: .92; white-space: pre-wrap; }

.es__q { position: relative; background: #fff; border: 1px solid #e6e1f2; border-radius: 16px; padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;
    box-shadow: 0 8px 22px -20px rgba(40, 30, 90, .6); transition: border-color .2s, box-shadow .2s; }
.es__q::before { content: ''; position: absolute; left: -1px; top: 14px; bottom: 14px; width: 4px; border-radius: 0 4px 4px 0; background: transparent; }
.es__q.ok::before { background: #2e9b43; }
.es__q.half::before, .es__q.wait::before { background: #f39200; }
.es__q.bad::before { background: #e3262b; }
.es__q.miss { border-color: #e3262b; box-shadow: 0 0 0 3px rgba(227, 38, 43, .12); }
.es__h { display: flex; align-items: flex-start; gap: 12px; }
.es__n { flex: none; width: 28px; height: 28px; border-radius: 9px;  font-size: 13px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #7c4ddb, #1d7fc9); display: inline-flex !important; align-items: center; justify-content: center; text-align: center; line-height: 1; }
.es__t { flex: 1; min-width: 0; padding-top: 3px; }
.es__t b { font-size: 15.5px; font-weight: 700; color: #1f1b2e; line-height: 1.45; white-space: pre-wrap; }
.es__t p { margin: 4px 0 0; font-size: 13px; color: #625b78; white-space: pre-wrap; }
.es__req { color: #e3262b; font-style: normal; margin-left: 3px; }
.es__pts { flex: none; display: inline-flex; gap: 5px; align-items: center; font-size: 12.5px; font-weight: 800; padding: 4px 10px; border-radius: 99px; background: #f1f5f9; color: #475569; }
.es__pts.plain { background: #f3effc; color: #6b5a9a; }
.es__pts.ok { background: #e3f5e8; color: #1f7a34; }
.es__pts.half, .es__pts.wait { background: #fff1dc; color: #b35f00; }
.es__pts.bad { background: #fdeaea; color: #c81e24; }
.es__grade { flex: none; display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px 3px 4px; border-radius: 99px; background: #f1f5f9; }
.es__grade.ok { background: #e3f5e8; } .es__grade.half, .es__grade.wait { background: #fff1dc; } .es__grade.bad { background: #fdeaea; }
.es__grade :deep(.ant-input-number) { width: 58px; border-radius: 99px; }
.es__grade :deep(input) { text-align: center; font-weight: 800; }
.es__grade small { font-size: 12px; font-weight: 700; color: #475569; }

.es__opts { display: flex; flex-direction: column; gap: 8px; padding-left: 40px; }
.es__o { display: flex; align-items: center; gap: 12px; width: 100%; padding: 11px 14px; border-radius: 12px; border: 1.5px solid #e6e1f2; background: #fff; text-align: left; font: inherit;
    font-size: 14.5px; color: #2a2638; cursor: pointer; transition: all .15s; }
.es__o:not(:disabled):hover { border-color: #b9a6ee; background: #faf8ff; }
.es__o:disabled { cursor: default; }
.es__o.on { border-color: #7c4ddb; background: #f3effc; font-weight: 600; }
.es__o.right { border-color: #2e9b43; background: #ecf8ef; }
.es__o.wrong { border-color: #e3262b; background: #fdeeee; }
.es__mk { flex: none; width: 20px; height: 20px; display: grid; place-items: center; border: 2px solid #b6aecb; font-size: 12px; color: #fff; transition: all .15s; }
.es__mk.rd { border-radius: 50%; }
.es__mk.sq { border-radius: 6px; }
.es__o.on .es__mk { border-color: #7c4ddb; background: #7c4ddb; }
.es__o.on .es__mk.rd { background: radial-gradient(circle, #fff 30%, #7c4ddb 34%); }
.es__o.right.on .es__mk { border-color: #2e9b43; background: #2e9b43; }
.es__o.right.on .es__mk.rd { background: radial-gradient(circle, #fff 30%, #2e9b43 34%); }
.es__o.wrong .es__mk { border-color: #e3262b; background: #e3262b; }
.es__o.wrong .es__mk.rd { background: radial-gradient(circle, #fff 30%, #e3262b 34%); }
.es__ol { flex: 1; min-width: 0; }
.es__ic { font-size: 18px; flex: none; }
.es__ic.ok { color: #2e9b43; } .es__ic.bad { color: #e3262b; }
.es__ck { flex: none; font-size: 11.5px; font-weight: 800; color: #1f7a34; background: #d9f1e0; padding: 2px 8px; border-radius: 99px; }
.es__dd { margin-left: 40px; max-width: 420px; }
.es__in { margin-left: 40px; max-width: 560px; border: 0; border-bottom: 2px solid #e2dcef; background: #faf9fd; border-radius: 8px 8px 0 0; padding: 10px 12px; font: inherit; font-size: 15px; outline: 0; }
.es__in:focus { border-bottom-color: #7c4ddb; background: #f6f2ff; }
.es__ta { margin-left: 40px; width: calc(100% - 40px) !important; border-radius: 12px !important; font-size: 14.5px; }
.es__ans { margin: 0 0 0 40px; padding: 10px 14px; border-radius: 12px; background: #f6f4fb; color: #1f1b2e; font-size: 14.5px; white-space: pre-wrap; }
.es__ans.long { min-height: 60px; }
.es__ans.empty { color: #9a93ad; font-style: italic; }
.es__key { margin: 0 0 0 40px; font-size: 13px; color: #1f7a34; }
.es__fb { margin: 0 0 0 40px; padding: 10px 14px; border-radius: 12px; background: #eef6fd; color: #0f4b80; font-size: 13.5px; display: flex; gap: 8px; align-items: flex-start; }
.es__miss { margin: 0 0 0 40px; font-size: 12.5px; font-weight: 700; color: #e3262b; }
.es__in.num { max-width: 220px; font-variant-numeric: tabular-nums; }
.es__files { margin-left: 40px; display: flex; flex-direction: column; gap: 8px; }
.es__file { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; background: #f6f4fb; font-size: 14px; }
.es__file .anticon:first-child { color: #7c4ddb; }
.es__file a, .es__file > span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #2d1f55; font-weight: 600; }
.es__file a { text-decoration: underline; }
.es__file small { color: #6b6480; font-size: 12px; flex: none; }
.es__fx { border: 0; background: none; cursor: pointer; color: #6b6480; width: 30px; height: 30px; border-radius: 50%; }
.es__fx:hover { background: #fdeaea; color: #c81e24; }
.es__up { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 2px dashed #c9bdf0; border-radius: 14px; background: #faf8ff; cursor: pointer; color: #5b3bb3; transition: all .15s; }
.es__up:hover { border-color: #7c4ddb; background: #f3effc; }
.es__up.busy { opacity: .7; cursor: wait; }
.es__up > .anticon { font-size: 24px; }
.es__up span { display: flex; flex-direction: column; }
.es__up b { font-size: 14px; }
.es__up small { font-size: 12px; color: #6b6480; }
.es__scale { display: flex; align-items: flex-end; gap: 6px; flex-wrap: wrap; padding-left: 40px; }
.es__scale > small { font-size: 12.5px; color: #625b78; padding-bottom: 6px; max-width: 120px; }
.es__sv { display: flex; flex-direction: column; align-items: center; gap: 6px; border: 0; background: none; padding: 4px 6px; cursor: pointer; font: inherit; }
.es__sv:disabled { cursor: default; }
.es__sv em { font-style: normal; font-size: 13px; color: #4b4560; }
.es__sv i { width: 24px; height: 24px; border-radius: 50%; border: 2px solid #b6aecb; transition: all .15s; }
.es__sv.on i { border-color: #7c4ddb; background: radial-gradient(circle, #7c4ddb 45%, #fff 50%); }
.es__sv:not(:disabled):hover i { border-color: #7c4ddb; }
@media (max-width: 640px) {
    .es__q { padding: 14px; }
    .es__opts, .es__scale { padding-left: 0; }
    .es__dd, .es__in, .es__ans, .es__key, .es__fb, .es__miss, .es__files { margin-left: 0; }
    .es__ta { margin-left: 0; width: 100% !important; }
    .es__in { max-width: none; }
}
</style>
