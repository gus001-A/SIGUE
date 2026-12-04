<script setup>
/**
 * Elegir material del Banco de recursos de SIGUE (por materia y tema) para adjuntarlo a una actividad:
 * en lugar de subir su propio material, el docente busca el que ya existe en el sistema.
 */
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import {
    DatabaseOutlined, SearchOutlined, CheckOutlined, FilePdfOutlined, FileWordOutlined, FileExcelOutlined, FilePptOutlined, PlayCircleOutlined,
    FileImageOutlined, LinkOutlined, FileOutlined, ReadOutlined, TagOutlined, LoadingOutlined, PlusOutlined,
} from '@ant-design/icons-vue';
import SgModal from '@/Components/SgModal.vue';

const props = defineProps({ open: Boolean, classId: Number, max: { type: Number, default: 10 } });
const emit = defineEmits(['update:open', 'add']);

const KIND = {
    pdf: [FilePdfOutlined, '#e3262b'], word: [FileWordOutlined, '#1d7fc9'], excel: [FileExcelOutlined, '#2e9b43'], powerpoint: [FilePptOutlined, '#f39200'],
    video: [PlayCircleOutlined, '#7c4ddb'], imagen: [FileImageOutlined, '#e0457b'], enlace: [LinkOutlined, '#14a39a'], archivo: [FileOutlined, '#64748b'],
};
const f = ref({ materia: undefined, tema: null, buscar: '' });
const topics = ref([]);
const subjects = ref([]);
const items = ref([]);
const total = ref(0);
const loading = ref(false);
const picked = ref(new Map());

async function load() {
    loading.value = true;
    try {
        const params = { clase: props.classId, buscar: f.value.buscar || null, tema: f.value.tema || null, con_materias: subjects.value.length ? null : 1 };
        if (f.value.materia !== undefined) params.materia = f.value.materia || '';
        const { data } = await axios.get(route('banco.recursos', Object.fromEntries(Object.entries(params).filter(([, v]) => v !== null))));
        items.value = data.items;
        if (data.subjects) subjects.value = data.subjects;
        total.value = data.total;
        if (f.value.materia === undefined) { f.value.materia = data.subject ?? ''; loadTopics(); }
    } finally { loading.value = false; }
}
async function loadTopics() {
    topics.value = [];
    if (!f.value.materia) return;
    const { data } = await axios.get(route('banco.temas', { materia: f.value.materia }));
    topics.value = data;
}
watch(() => props.open, (v) => {
    if (!v) return;
    picked.value = new Map();
    f.value = { materia: undefined, tema: null, buscar: '' };
    load();
});
let t;
watch(() => [f.value.tema, f.value.buscar], () => { if (props.open && f.value.materia !== undefined) { clearTimeout(t); t = setTimeout(load, 250); } });
function setMateria(v) { f.value.materia = v ?? ''; f.value.tema = null; loadTopics(); load(); }

const ytId = (u) => (String(u ?? '').match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{11})/) ?? [])[1];
function toggle(r) {
    const m = new Map(picked.value);
    if (m.has(r.id)) m.delete(r.id);
    else if (m.size >= props.max) return;
    else m.set(r.id, r);
    picked.value = m;
}
const count = computed(() => picked.value.size);
function add() {
    const list = [...picked.value.values()];
    emit('add', list.map((r) => ({ url: r.url, title: r.title, id: r.id })));
    axios.post(route('banco.usado'), { resources: list.map((r) => r.id) }).catch(() => {});
    emit('update:open', false);
}
</script>

<template>
    <SgModal :open="open" title="Banco de recursos" subtitle="Material compartido por los docentes de SIGUE, por materia y tema" :icon="DatabaseOutlined"
        color="linear-gradient(135deg, #0f5a99, #14a39a)" width="min(980px, 96vw)" :ok-text="count ? `Adjuntar ${count}` : 'Adjuntar'" :ok-icon="PlusOutlined"
        :ok-disabled="!count" @update:open="emit('update:open', $event)" @ok="add">
        <div class="bp__f">
            <a-select :value="f.materia || undefined" :options="[...new Set([f.materia, ...subjects].filter(Boolean))].map((s) => ({ value: s, label: s }))" show-search allow-clear
                placeholder="Todas las materias" class="bp__m" @change="setMateria">
                <template #suffixIcon><ReadOutlined /></template>
            </a-select>
            <a-select v-model:value="f.tema" :options="topics.map((x) => ({ value: x, label: x }))" allow-clear show-search :disabled="!f.materia" placeholder="Todos los temas" class="bp__m">
                <template #suffixIcon><TagOutlined /></template>
            </a-select>
            <a-input v-model:value="f.buscar" allow-clear placeholder="Buscar…" class="bp__s"><template #prefix><SearchOutlined /></template></a-input>
            <LoadingOutlined v-if="loading" style="color: #1d7fc9" />
        </div>
        <a-empty v-if="!items.length && !loading" :description="f.materia ? 'No hay recursos de esta materia todavía. Puedes subir los tuyos en «Banco de recursos».' : 'El banco aún no tiene recursos.'" />
        <div class="bp__g">
            <button v-for="r in items" :key="r.id" type="button" class="bp__it" :class="{ on: picked.has(r.id) }" :style="{ '--k': KIND[r.kind]?.[1] ?? '#64748b' }" @click="toggle(r)">
                <span class="bp__th"><img v-if="ytId(r.url)" :src="`https://img.youtube.com/vi/${ytId(r.url)}/mqdefault.jpg`" alt="" /><component :is="KIND[r.kind]?.[0] ?? FileOutlined" v-else /></span>
                <span class="bp__tx">
                    <b>{{ r.title }}</b>
                    <small><TagOutlined /> {{ r.topic }} · {{ r.kind_label }}</small>
                    <a :href="r.url" target="_blank" rel="noopener" @click.stop>Ver</a>
                </span>
                <span class="bp__ck"><CheckOutlined /></span>
            </button>
        </div>
        <p v-if="total > items.length" class="bp__more">Se muestran {{ items.length }} de {{ total }}; elige un tema para ver más.</p>
    </SgModal>
</template>

<style scoped>
.bp__f { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
.bp__m { width: 240px; } .bp__s { width: 200px; }
.bp__g { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; max-height: 56vh; overflow-y: auto; padding: 2px; }
.bp__it { position: relative; display: flex; gap: 10px; align-items: center; padding: 8px; border-radius: 12px; border: 1.5px solid #e3eaf3; background: #fff; cursor: pointer; font: inherit; text-align: left; min-width: 0; }
.bp__it:hover { border-color: color-mix(in srgb, var(--k) 45%, #fff); }
.bp__it.on { border-color: var(--k); background: color-mix(in srgb, var(--k) 6%, #fff); }
.bp__th { width: 64px; height: 50px; flex: none; border-radius: 9px; display: grid; place-items: center; font-size: 24px; color: var(--k); background: color-mix(in srgb, var(--k) 10%, #fff); overflow: hidden; }
.bp__th img { width: 100%; height: 100%; object-fit: cover; }
.bp__tx { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
.bp__tx b { font-size: 13px; color: #0b2f55; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bp__tx small { font-size: 11.5px; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bp__tx a { font-size: 11.5px; font-weight: 700; }
.bp__ck { position: absolute; top: 6px; right: 6px; width: 20px; height: 20px; border-radius: 50%; display: grid; place-items: center; font-size: 11px; color: #fff; background: var(--k); opacity: 0; transition: opacity .15s; }
.bp__it.on .bp__ck { opacity: 1; }
.bp__more { text-align: center; font-size: 12px; color: #94a3b8; margin: 10px 0 0; }
</style>
