<script setup>
/**
 * Registro de anotaciones de un alumno (o general para todo el grupo):
 * observación, tipo de registro, conducta, participación (estrellas), puntos extra e historial.
 */
import { computed, reactive, ref, watch } from 'vue';
import axios from 'axios';
import {
    FileTextOutlined, CloseOutlined, CalendarOutlined, SolutionOutlined, SmileOutlined, TeamOutlined, TrophyOutlined, WarningOutlined,
    StarFilled, UnorderedListOutlined, DeleteOutlined, ClearOutlined, CheckOutlined, EyeOutlined, MinusOutlined, PlusOutlined, ReadOutlined,
} from '@ant-design/icons-vue';
import { message, confirmDelete } from '@/lib/notify';

const props = defineProps({
    open: Boolean,
    classId: { type: Number, required: true },
    course: { type: Object, default: () => ({}) },
    student: { type: Object, default: null },   // null = anotación general
    conducts: { type: Array, default: () => [] },
    extraPoints: { type: Boolean, default: true },   // la clase da puntos extra
});
const emit = defineEmits(['update:open', 'saved']);

const TYPES = [
    { k: 'academico', l: 'Académico', i: ReadOutlined, c: '#7c4ddb' },
    { k: 'conducta', l: 'Conducta', i: SmileOutlined, c: '#1d7fc9' },
    { k: 'participacion', l: 'Participación', i: TeamOutlined, c: '#14a39a' },
    { k: 'reconocimiento', l: 'Reconocimiento', i: TrophyOutlined, c: '#f39200' },
    { k: 'incidencia', l: 'Incidencia', i: WarningOutlined, c: '#e3262b' },
];
const typeOf = (k) => TYPES.find((t) => t.k === k) ?? TYPES[0];
const CONDUCT_C = { excelente: '#2e9b43', buena: '#1d7fc9', regular: '#f39200', necesita_mejorar: '#e3262b' };
const general = computed(() => !props.student);

const blank = () => ({ body: '', type: 'academico', conduct: null, stars: 0, extra: 0, visible: true });
const form = reactive(blank());
const saving = ref(false);
const errors = ref({});
const history = ref([]);
const loading = ref(false);
const showAll = ref(false);
const today = new Intl.DateTimeFormat('es-MX', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

async function load() {
    loading.value = true;
    try {
        const { data } = await axios.get(route('docente.anotaciones.index', props.classId), { params: { student: props.student?.id } });
        history.value = data.items;
    } catch (e) { history.value = []; } finally { loading.value = false; }
}
watch(() => props.open, (v) => { if (v) { Object.assign(form, blank()); errors.value = {}; showAll.value = false; load(); } });

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const { data } = await axios.post(route('docente.anotaciones.store', props.classId), {
            student_id: props.student?.id ?? null, type: form.type, body: form.body.trim() || null,
            conduct: general.value ? null : form.conduct, participation: general.value || !form.stars ? null : form.stars * 2,
            extra_points: general.value || !props.extraPoints || !form.extra ? null : form.extra, visible_to_family: form.visible,
        }, { headers: { Accept: 'application/json' } });
        message.success(general.value ? 'Anotación general guardada.' : 'Anotación guardada.');
        emit('saved', { student: props.student, ...data });
        emit('update:open', false);
    } catch (e) {
        errors.value = e.response?.data?.errors ?? {};
        message.error(e.response?.data?.message || 'No se pudo guardar la anotación.');
    } finally { saving.value = false; }
}
const remove = (n) => confirmDelete({
    title: '¿Eliminar la anotación?', content: textOf(n),
    onOk: async () => {
        const { data } = await axios.delete(route('docente.anotaciones.destroy', n.id), { headers: { Accept: 'application/json' } });
        history.value = history.value.filter((x) => x.id !== n.id);
        emit('saved', { student: props.student, removed: n.id, summary: data.summary });
    },
});
/** Texto de una anotación: la observación o, si no tiene, lo que se registró. */
const textOf = (n) => n.body || [n.conduct_label && `Conducta: ${n.conduct_label}`, n.participation != null && `Participación: ${n.participation}`,
    n.extra_points && `${n.extra_points > 0 ? '+' : ''}${n.extra_points} punto(s) extra`].filter(Boolean).join(' · ');
const shown = computed(() => (showAll.value ? history.value : history.value.slice(0, 3)));
const initials = (n = '') => n.replace(/,/g, ' ').split(/\s+/).filter(Boolean).slice(0, 2).map((x) => x[0]).join('');
</script>

<template>
    <a-modal :open="open" :footer="null" :closable="false" :width="760" centered wrap-class-name="nm-wrap" @update:open="emit('update:open', $event)">
        <div class="nm">
            <header class="nm__h">
                <span class="nm__hic"><FileTextOutlined /></span>
                <h2>{{ general ? 'Anotación general' : 'Registro de anotaciones' }}</h2>
                <button type="button" class="nm__x" aria-label="Cerrar" @click="emit('update:open', false)"><CloseOutlined /></button>
            </header>

            <section class="nm__who">
                <span class="nm__av"><img v-if="student?.photo_url" :src="student.photo_url" alt="" /><template v-else-if="student">{{ initials(student.list_name) }}</template><TeamOutlined v-else /></span>
                <div class="nm__wt">
                    <b>{{ student ? student.list_name : 'Todo el grupo' }}</b>
                    <small>{{ course.subject }} – Grupo {{ course.group }}</small>
                </div>
                <div class="nm__date"><small>Fecha del registro</small><span><CalendarOutlined /> {{ today }}</span></div>
                <span class="nm__deco"><ReadOutlined /><StarFilled /></span>
            </section>

            <div class="nm__grid" :class="{ one: general }">
                <div class="nm__obs">
                    <label class="nm__lbl"><SolutionOutlined /> Anotación / Observación</label>
                    <a-textarea v-model:value="form.body" :maxlength="250" :auto-size="{ minRows: 4, maxRows: 6 }"
                        :placeholder="general ? 'Ej. Mañana traer el material para el experimento.' : 'Ej. Participa activamente y entregó su actividad en tiempo y forma.'" />
                    <div class="nm__count"><span v-if="errors.body" class="nm__err">{{ errors.body[0] }}</span><span>{{ form.body.length }} / 250</span></div>
                </div>
                <div v-if="!general" class="nm__side">
                    <div class="nm__row">
                        <span class="nm__rl"><SmileOutlined /> Conducta</span>
                        <a-select v-model:value="form.conduct" :options="conducts" allow-clear placeholder="Sin cambio" class="nm__cond"
                            :style="form.conduct ? { '--k': CONDUCT_C[form.conduct] } : null" :class="{ on: form.conduct }" />
                    </div>
                    <div class="nm__row">
                        <span class="nm__rl"><TeamOutlined /> Participación</span>
                        <span class="nm__stars">
                            <button v-for="n in 5" :key="n" type="button" :class="{ on: n <= form.stars }" :title="`${n * 2} de 10`" @click="form.stars = form.stars === n ? 0 : n"><StarFilled /></button>
                        </span>
                    </div>
                    <div v-if="extraPoints" class="nm__row">
                        <span class="nm__rl"><TrophyOutlined /> Puntos extra</span>
                        <span class="nm__step">
                            <button type="button" :disabled="form.extra <= -5" @click="form.extra--"><MinusOutlined /></button>
                            <b>{{ form.extra > 0 ? '+' : '' }}{{ form.extra }}</b>
                            <button type="button" :disabled="form.extra >= 5" @click="form.extra++"><PlusOutlined /></button>
                        </span>
                    </div>
                </div>
            </div>

            <div class="nm__types">
                <label class="nm__lbl"><UnorderedListOutlined /> Tipo de registro</label>
                <div class="nm__chips">
                    <button v-for="t in TYPES" :key="t.k" type="button" :class="{ on: form.type === t.k }" :style="{ '--k': t.c }" @click="form.type = t.k">
                        <component :is="t.i" /> {{ t.l }} <CheckOutlined v-if="form.type === t.k" class="nm__ck" />
                    </button>
                </div>
                <a-checkbox v-model:checked="form.visible" class="nm__vis"><EyeOutlined /> Visible para {{ general ? 'los alumnos y sus familias' : 'el alumno y su familia' }}</a-checkbox>
            </div>

            <section class="nm__hist">
                <header>
                    <b><UnorderedListOutlined /> Historial de anotaciones</b>
                    <a v-if="history.length > 3" @click="showAll = !showAll">{{ showAll ? 'Ver menos' : `Ver historial completo (${history.length})` }}</a>
                </header>
                <p v-if="loading" class="nm__empty">Cargando…</p>
                <p v-else-if="!history.length" class="nm__empty">Aún no hay anotaciones{{ general ? ' generales' : '' }}.</p>
                <div v-for="n in shown" :key="n.id" class="nm__hi">
                    <span class="nm__hd">{{ n.date_label }}</span>
                    <i class="nm__dot" :style="{ background: typeOf(n.type).c }" />
                    <span class="nm__ht">{{ textOf(n) }}<small v-if="n.general"> · General</small></span>
                    <span class="nm__tag" :style="{ '--k': typeOf(n.type).c }"><component :is="typeOf(n.type).i" /> {{ n.type_label }}</span>
                    <button type="button" class="nm__del" title="Eliminar" @click="remove(n)"><DeleteOutlined /></button>
                </div>
            </section>

            <footer class="nm__f">
                <a-button size="large" class="nm__clear" @click="Object.assign(form, blank()); errors = {}"><ClearOutlined /> Limpiar formulario</a-button>
                <span class="nm__sp" />
                <a-button size="large" class="nm__cancel" @click="emit('update:open', false)">Cancelar</a-button>
                <a-button type="primary" size="large" class="nm__save" :loading="saving" @click="save"><FileTextOutlined /> Guardar anotación</a-button>
            </footer>
        </div>
    </a-modal>
</template>

<style scoped>
.nm { display: flex; flex-direction: column; gap: 16px; }
.nm__h { display: flex; align-items: center; gap: 12px; margin: -4px 0 0; }
.nm__hic { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; color: #1d7fc9; background: #eaf4fc; font-size: 20px; }
.nm__h h2 { flex: 1; margin: 0; font-size: 22px; font-weight: 800; color: #0b2f55; }
.nm__x { width: 38px; height: 38px; border-radius: 50%; border: 0; background: none; font-size: 16px; color: #475569; cursor: pointer; }
.nm__x:hover { background: #f1f5f9; }
.nm__who { position: relative; overflow: hidden; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border-radius: 18px; background: linear-gradient(110deg, #f3f8fe, #eef4ff 60%, #f6f1ff); border: 1px solid #e3ecf7; }
.nm__av { width: 54px; height: 54px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; color: #fff; font-size: 18px; font-weight: 800; background: linear-gradient(135deg, #7c9cf5, #5b7fe8); flex: none; }
.nm__av img { width: 100%; height: 100%; object-fit: cover; }
.nm__wt { display: flex; flex-direction: column; min-width: 0; padding-right: 18px; border-right: 1px solid #d9e3ef; }
.nm__wt b { font-size: 17px; font-weight: 800; color: #0b2f55; }
.nm__wt small { font-size: 13px; color: #5d7085; }
.nm__date { display: flex; flex-direction: column; gap: 2px; }
.nm__date small { font-size: 12.5px; color: #334155; font-weight: 600; }
.nm__date span { font-size: 13px; color: #475569; display: inline-flex; gap: 6px; align-items: center; }
.nm__deco { position: absolute; right: 18px; bottom: 6px; font-size: 46px; color: #f39200; opacity: .85; display: flex; gap: 2px; }
.nm__deco .anticon:last-child { font-size: 22px; color: #e0457b; align-self: flex-start; }
.nm__grid { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 16px; }
.nm__grid.one { grid-template-columns: 1fr; }
.nm__lbl { display: flex; align-items: center; gap: 8px; font-size: 14.5px; font-weight: 800; color: #0b2f55; margin-bottom: 8px; }
.nm__lbl .anticon { color: #1d7fc9; }
.nm__obs :deep(textarea) { border-radius: 14px; padding: 10px 14px; font-size: 14px; }
.nm__count { display: flex; justify-content: flex-end; gap: 10px; font-size: 11.5px; color: #94a3b8; margin-top: 4px; }
.nm__err { color: #e3262b; margin-right: auto; }
.nm__side { display: flex; flex-direction: column; gap: 8px; }
.nm__row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 10px; border: 1px solid #e8eef5; border-radius: 14px; }
.nm__rl { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 700; color: #0b2f55; }
.nm__rl .anticon { color: #7c4ddb; }
.nm__cond { width: 160px; }
.nm__cond.on :deep(.ant-select-selector) { background: color-mix(in srgb, var(--k) 12%, #fff) !important; border-color: color-mix(in srgb, var(--k) 35%, #fff) !important; }
.nm__cond.on :deep(.ant-select-selection-item) { color: color-mix(in srgb, var(--k) 80%, #0b2f55); font-weight: 700; }
.nm__stars { display: flex; gap: 2px; }
.nm__stars button { border: 0; background: none; padding: 0 1px; font-size: 22px; color: #d5dce6; cursor: pointer; transition: transform .1s; }
.nm__stars button:hover { transform: scale(1.12); }
.nm__stars button.on { color: #f5b301; }
.nm__step { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #dfe6ee; border-radius: 12px; padding: 3px; }
.nm__step button { width: 28px; height: 28px; border-radius: 9px; border: 0; background: #f1f5f9; cursor: pointer; color: #334155; }
.nm__step button:disabled { opacity: .4; cursor: default; }
.nm__step b { min-width: 30px; text-align: center; font-size: 15px; color: #0b2f55; }
.nm__chips { display: flex; flex-wrap: wrap; gap: 8px; }
.nm__chips button { --k: #1d7fc9; display: inline-flex; align-items: center; gap: 7px; height: 40px; padding: 0 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff;
    font-family: inherit; font-size: 13.5px; font-weight: 600; color: #334155; cursor: pointer; transition: all .15s; }
.nm__chips button .anticon:first-child { color: var(--k); }
.nm__chips button:hover { border-color: color-mix(in srgb, var(--k) 45%, #fff); }
.nm__chips button.on { border-color: var(--k); background: color-mix(in srgb, var(--k) 9%, #fff); color: color-mix(in srgb, var(--k) 75%, #0b2f55); box-shadow: 0 0 0 2px color-mix(in srgb, var(--k) 18%, #fff); }
.nm__ck { color: var(--k); }
.nm__vis { margin-top: 10px; font-size: 12.5px; color: #475569; }
.nm__hist { border: 1px solid #e3ecf7; border-radius: 16px; padding: 12px 14px; background: #fbfdff; display: flex; flex-direction: column; gap: 8px; }
.nm__hist header { display: flex; align-items: center; justify-content: space-between; }
.nm__hist header b { display: inline-flex; gap: 8px; align-items: center; font-size: 14.5px; color: #0b2f55; }
.nm__hist header b .anticon { color: #7c4ddb; }
.nm__hist header a { font-size: 13px; font-weight: 600; text-decoration: underline; }
.nm__empty { margin: 4px 0; font-size: 13px; color: #94a3b8; }
.nm__hi { display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: #fff; border: 1px solid #eef2f7; border-radius: 12px; }
.nm__hd { flex: none; min-width: 58px; text-align: center; font-size: 12px; font-weight: 700; color: #334155; border: 1px solid #e2e8f0; border-radius: 8px; padding: 2px 6px; }
.nm__dot { width: 8px; height: 8px; border-radius: 50%; flex: none; }
.nm__ht { flex: 1; min-width: 0; font-size: 13px; color: #1e293b; }
.nm__ht small { color: #94a3b8; }
.nm__tag { --k: #7c4ddb; flex: none; display: inline-flex; gap: 5px; align-items: center; font-size: 11.5px; font-weight: 700; color: color-mix(in srgb, var(--k) 80%, #0b2f55); background: color-mix(in srgb, var(--k) 12%, #fff); padding: 3px 10px; border-radius: 99px; }
.nm__del { border: 0; background: none; color: #cbd5e1; cursor: pointer; }
.nm__del:hover { color: #e3262b; }
.nm__f { display: flex; align-items: center; gap: 10px; }
.nm__sp { flex: 1; }
.nm__clear, .nm__cancel { border-radius: 12px !important; font-weight: 600; }
.nm__cancel { border-color: #1d4ed8 !important; color: #1d4ed8 !important; }
.nm__save { border-radius: 12px !important; font-weight: 700; background: linear-gradient(135deg, #1d4ed8, #1d7fc9) !important; border: 0 !important; }
@media (max-width: 760px) { .nm__grid { grid-template-columns: 1fr; } .nm__deco, .nm__date { display: none; } .nm__wt { border: 0; } .nm__f { flex-wrap: wrap; } }
</style>
<style>
.nm-wrap .ant-modal-content { border-radius: 26px; padding: 22px 24px; box-shadow: 0 40px 80px -30px rgba(11, 31, 68, .5); }
</style>
