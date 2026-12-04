<script setup>
/**
 * Configuración de la clase (pestaña al nivel de Novedades y Calificaciones):
 * color de la clase, si se dan puntos extra, temas del trabajo de clase y reportes.
 */
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    BgColorsOutlined, CheckOutlined, UndoOutlined, TrophyFilled, UnorderedListOutlined, PlusOutlined, EditOutlined, ArrowUpOutlined,
    ArrowDownOutlined, DeleteOutlined, FilePdfOutlined, SaveOutlined, RightOutlined,
} from '@ant-design/icons-vue';
import { COLORES_CLASE } from '@/lib/colorClase';
import SgModal from '@/Components/SgModal.vue';
import { confirmDelete } from '@/lib/notify';

const props = defineProps({ course: { type: Object, required: true }, topics: { type: Array, default: () => [] }, periods: { type: Array, default: () => [] } });

const propio = ref(props.course.color || '#1d7fc9');
const color = (c) => router.post(route('docente.clase.color', props.course.id), { color: c }, { preserveScroll: true });
const savingExtra = ref(false);
function setExtra(v) {
    savingExtra.value = true;
    router.post(route('docente.clase.ajustes', props.course.id), { extra_points: v }, { preserveScroll: true, onFinish: () => (savingExtra.value = false) });
}
// Puntos extra por periodo
const savingPer = ref(null);
const perOn = (id) => !(props.course.extra_points_off ?? []).includes(id);
function setPer(id, v) {
    savingPer.value = id;
    router.post(route('docente.clase.ajustes', props.course.id), { extra_points: v, period_id: id }, { preserveScroll: true, onFinish: () => (savingPer.value = null) });
}

const dlg = ref({ open: false, id: null, name: '', saving: false, error: '' });
const nuevo = () => (dlg.value = { open: true, id: null, name: '', saving: false, error: '' });
const renombrar = (t) => (dlg.value = { open: true, id: t.value, name: t.label, saving: false, error: '' });
function guardar() {
    const t = dlg.value;
    if (!t.name.trim()) { t.error = 'Escribe el nombre del tema.'; return; }
    t.saving = true;
    const o = { preserveScroll: true, onSuccess: () => (t.open = false), onError: (e) => (t.error = e.name), onFinish: () => (t.saving = false) };
    t.id ? router.put(route('docente.temas.update', t.id), { name: t.name }, o) : router.post(route('docente.temas.store', props.course.id), { name: t.name }, o);
}
const mover = (t, move) => router.put(route('docente.temas.update', t.value), { name: t.label, move }, { preserveScroll: true });
const borrar = (t) => confirmDelete({ title: '¿Borrar el tema?', content: `${t.label}. Sus tareas no se borran: pasan a "Sin tema".`, okText: 'Borrar tema',
    onOk: () => router.delete(route('docente.temas.destroy', t.value), { preserveScroll: true }) });
</script>

<template>
    <div class="cf">
        <section class="cf__c">
            <header><span class="cf__ic" style="--k: #f39200"><BgColorsOutlined /></span><div><b>Color de la clase</b><small>Lo ven tú y tus alumnos en la web y en la app.</small></div></header>
            <div class="cf__pal">
                <button v-for="c in COLORES_CLASE" :key="c" type="button" :style="{ background: c }" :title="c" @click="color(c)"><CheckOutlined v-if="course.color === c" /></button>
            </div>
            <div class="cf__row">
                <label class="cf__own"><input v-model="propio" type="color" /><span>Otro color</span></label>
                <a-button type="primary" size="small" @click="color(propio)">Usar</a-button>
                <a v-if="course.color" class="cf__reset" @click="color(null)"><UndoOutlined /> Volver al color original</a>
            </div>
        </section>

        <section class="cf__c">
            <header><span class="cf__ic" style="--k: #f2a900"><TrophyFilled /></span><div><b>Puntos extra</b><small>Actívalos para toda la clase y, si quieres, apágalos en algún periodo. Donde estén apagados, la columna y el campo se ocultan para ti y tus alumnos.</small></div>
                <a-switch :checked="course.extra_points" :loading="savingExtra" checked-children="Sí" un-checked-children="No" @change="setExtra" /></header>
            <div v-if="periods.length" class="cf__per" :class="{ off: !course.extra_points }">
                <small class="cf__perh">Por periodo</small>
                <div v-for="p in periods" :key="p.value" class="cf__pr">
                    <span class="cf__dot" :class="{ on: course.extra_points && perOn(p.value) }" />
                    <b>{{ p.label }}</b>
                    <em>{{ !course.extra_points ? 'Desactivados en la clase' : perOn(p.value) ? 'Con puntos extra' : 'Sin puntos extra' }}</em>
                    <a-switch size="small" :checked="perOn(p.value)" :disabled="!course.extra_points" :loading="savingPer === p.value" @change="(v) => setPer(p.value, v)" />
                </div>
            </div>
        </section>

        <section class="cf__c">
            <header><span class="cf__ic" style="--k: #7c4ddb"><UnorderedListOutlined /></span><div><b>Temas</b><small>Agrupan el trabajo de clase (por ejemplo: Verbos en participio).</small></div>
                <a-button @click="nuevo"><PlusOutlined /> Agregar tema</a-button></header>
            <p v-if="!topics.length" class="cf__empty">Aún no hay temas.</p>
            <div v-for="(t, i) in topics" :key="t.value" class="cf__t">
                <span class="cf__n">{{ i + 1 }}</span><b>{{ t.label }}</b>
                <a-tooltip title="Subir"><button type="button" :disabled="i === 0" @click="mover(t, 'up')"><ArrowUpOutlined /></button></a-tooltip>
                <a-tooltip title="Bajar"><button type="button" :disabled="i === topics.length - 1" @click="mover(t, 'down')"><ArrowDownOutlined /></button></a-tooltip>
                <a-tooltip title="Cambiar nombre"><button type="button" @click="renombrar(t)"><EditOutlined /></button></a-tooltip>
                <a-tooltip title="Borrar"><button type="button" class="del" @click="borrar(t)"><DeleteOutlined /></button></a-tooltip>
            </div>
        </section>


        <SgModal v-model:open="dlg.open" :title="dlg.id ? 'Cambiar nombre del tema' : 'Agregar tema'" subtitle="Agrupa el trabajo de la clase" :icon="UnorderedListOutlined"
            color="linear-gradient(135deg, #1967d2, #14a39a)" width="min(560px, 96vw)" :ok-text="dlg.id ? 'Guardar' : 'Agregar'" :ok-icon="SaveOutlined" :loading="dlg.saving" @ok="guardar">
            <div class="gf" :class="{ 'is-err': dlg.error }"><span>Tema</span><input v-model="dlg.name" maxlength="120" placeholder="Verbos en participio" @keyup.enter="guardar" /></div>
            <p v-if="dlg.error" class="gf-help">{{ dlg.error }}</p>
        </SgModal>
    </div>
</template>

<style scoped>
.cf { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; align-items: start; }
.cf__c { background: #fff; border: 1px solid #e3e9f2; border-radius: 18px; padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; box-shadow: 0 10px 24px -22px rgba(11, 47, 85, .5); }
.cf__c header { display: flex; align-items: center; gap: 12px; }
.cf__c header > div { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.cf__c header b { font-size: 15.5px; color: #0b2f55; }
.cf__c header small { font-size: 12.5px; color: #64748b; line-height: 1.4; }
.cf__ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 18px; flex: none; background: linear-gradient(135deg, var(--k), color-mix(in srgb, var(--k) 65%, #0b2f55)); }
.cf__pal { display: grid; grid-template-columns: repeat(9, 1fr); gap: 8px; }
.cf__pal button { aspect-ratio: 1; border-radius: 10px; border: 0; cursor: pointer; color: #fff; font-size: 14px; display: grid; place-items: center; box-shadow: inset 0 0 0 2px rgba(255, 255, 255, .35); transition: transform .12s; }
.cf__pal button:hover { transform: scale(1.1); }
.cf__row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.cf__own { display: inline-flex; align-items: center; gap: 8px; padding: 4px 10px 4px 4px; border-radius: 10px; background: #f4f7fb; cursor: pointer; font-size: 13px; font-weight: 600; }
.cf__own input { width: 28px; height: 28px; border: 0; padding: 0; background: none; cursor: pointer; }
.cf__reset { font-size: 12.5px; font-weight: 600; display: inline-flex; gap: 6px; align-items: center; }
.cf__per { display: flex; flex-direction: column; gap: 6px; }
.cf__per.off { opacity: .55; }
.cf__perh { font-size: 11.5px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .04em; }
.cf__pr { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 12px; border: 1px solid #eef2f7; }
.cf__pr b { font-size: 13.5px; color: #1e293b; }
.cf__pr em { flex: 1; font-style: normal; font-size: 12px; color: #64748b; text-align: right; }
.cf__dot { width: 9px; height: 9px; border-radius: 50%; background: #cbd5e1; flex: none; }
.cf__dot.on { background: #f2a900; box-shadow: 0 0 0 3px #fdf3d0; }
.cf__empty { margin: 0; font-size: 13px; color: #94a3b8; }
.cf__t { display: flex; align-items: center; gap: 6px; padding: 8px 10px; border-radius: 12px; border: 1px solid #eef2f7; }
.cf__n { width: 24px; height: 24px; border-radius: 8px; background: #f1ecfd; color: #6d44cf; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
.cf__t b { flex: 1; font-size: 13.5px; color: #1e293b; }
.cf__t button { width: 30px; height: 30px; border-radius: 8px; border: 0; background: none; color: #475569; cursor: pointer; }
.cf__t button:hover:not(:disabled) { background: #f1f5f9; }
.cf__t button:disabled { opacity: .35; cursor: default; }
.cf__t button.del:hover { color: #e3262b; }
@media (max-width: 1000px) { .cf { grid-template-columns: 1fr; } }
</style>
