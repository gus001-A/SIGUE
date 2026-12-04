<script setup>
/**
 * Classroom de la clase, como Google Classroom:
 *  - Novedades: avisos y material (diapositivas, PDF, videos, enlaces) con comentarios de la clase.
 *  - Trabajo de clase: tareas, proyectos y actividades (archivos, rúbrica, comentarios).
 */
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    NotificationOutlined, FolderOpenOutlined, AppstoreOutlined, CalendarOutlined, PlusOutlined, DeleteOutlined, LinkOutlined,
    SendOutlined, YoutubeOutlined, TeamOutlined, TableOutlined, FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined,
    SmileOutlined, RightOutlined, BookOutlined, BellOutlined, DatabaseOutlined,
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import ClaseShell from '@/Components/Clase/ClaseShell.vue';
import ClassroomTab from '@/Components/Clase/ClassroomTab.vue';
import SeguimientoTab from '@/Components/Clase/SeguimientoTab.vue';
import ClaseConfig from '@/Components/Clase/ClaseConfig.vue';
import StreamWork from '@/Components/Classroom/StreamWork.vue';
import PostCard from '@/Components/Classroom/PostCard.vue';
import PostComposer from '@/Components/Classroom/PostComposer.vue';
import TaskModal from '@/Components/Classroom/TaskModal.vue';
import { confirmDelete } from '@/lib/notify';

const props = defineProps({
    course: Object, section: String, students: Array, periods: Array, periodId: [Number, null], assignments: Array, options: Object,
    posts: { type: Array, default: () => [] },
    gradebook: { type: Object, default: () => ({ columns: [], cells: {} }) },
    topics: { type: Array, default: () => [] },
    seguimiento: { type: Object, default: () => ({ today: {}, attendance: {}, summary: {}, conducts: [] }) },
});

const KEY = `sg-classroom-tab-${props.course.id}`;
// "Trabajo de clase" ahora vive dentro de Novedades
const VISTAS = ['novedades', 'calificaciones', 'configuracion'];
const normal = (v) => (v === 'trabajo' ? 'novedades' : v);
const deUrl = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('vista') : null;
const guardada = (() => { try { return normal(sessionStorage.getItem(KEY) || 'novedades'); } catch (e) { return 'novedades'; } })();
const view = ref(VISTAS.includes(normal(deUrl)) ? normal(deUrl) : (VISTAS.includes(guardada) ? guardada : 'novedades'));
/** Baja hasta el trabajo de clase dentro de Novedades. */
const irATrabajo = () => document.getElementById('tablon')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
const setView = (v) => {
    if (v === 'trabajo') { v = 'novedades'; setTimeout(irATrabajo, 80); }
    view.value = v;
    try { sessionStorage.setItem(KEY, v); } catch (e) { /* sin almacenamiento */ }
    // La pestaña queda en la dirección para que al recargar o compartir se abra la misma
    try { const u = new URL(window.location.href); u.searchParams.set('vista', v); window.history.replaceState(window.history.state, '', u); } catch (e) { /* sin historial */ }
};

// Próximas entregas (columna lateral, como en Google Classroom)
const upcoming = computed(() => props.assignments.filter((a) => a.is_published && a.due_at && !a.overdue)
    .sort((a, b) => a.due_at.localeCompare(b.due_at)).slice(0, 5));
const materials = computed(() => props.posts.filter((p) => p.type === 'material'));
const publicadas = computed(() => props.assignments.filter((a) => a.is_published).length);
// Tablón: avisos, material y trabajo de clase juntos, lo más reciente primero (fijados arriba)
const stream = computed(() => [
    ...props.posts.map((p) => ({ k: 'p' + p.id, kind: 'post', ts: p.ts ?? 0, pinned: p.pinned, data: p })),
    ...props.assignments.map((a) => ({ k: 'a' + a.id, kind: 'work', ts: a.created_ts ?? 0, pinned: false, data: a })),
].sort((x, y) => (y.pinned - x.pinned) || (y.ts - x.ts)));
const crear = ref(null);
// Detalle del trabajo al darle clic en el tablón
const task = ref({ open: false, item: null });
const calificar = (a) => router.visit(route('docente.actividad', a.id));
const TIPO = { tarea: { i: FileTextOutlined, c: '#1d7fc9' }, proyecto: { i: ProjectOutlined, c: '#7c4ddb' }, actividad: { i: ExperimentOutlined, c: '#2e9b43' }, examen: { i: FormOutlined, c: '#6d44cf' } };
const tipo = (a) => TIPO[a.type] ?? TIPO.tarea;
/** "Hoy" · "Mañana" · "En 3 días" */
const faltan = (a) => {
    const d = dayjs(a.due_at).startOf('day').diff(dayjs().startOf('day'), 'day');
    return d <= 0 ? 'Hoy' : d === 1 ? 'Mañana' : `En ${d} días`;
};
const TABS = [
    { k: 'novedades', l: 'Novedades', i: NotificationOutlined, c: '#f39200' },
    { k: 'trabajo', l: 'Trabajo de clase', i: AppstoreOutlined, c: '#7c4ddb' },
    { k: 'calificaciones', l: 'Calificaciones', i: TableOutlined, c: '#2e9b43' },
];

// ---------- Publicar aviso o material ----------
const open = ref(false);
const editing = ref(null);
const blank = (type = 'aviso') => ({ type, title: '', body: '', links: [], files: [], remove_files: [] });
const form = useForm(blank());
const err = (k) => ({ 'validate-status': form.errors[k] ? 'error' : undefined, help: form.errors[k] });
const linkErr = computed(() => Object.entries(form.errors).find(([k]) => k.startsWith('links'))?.[1]);
const fileErr = computed(() => form.errors.files || Object.entries(form.errors).find(([k]) => k.startsWith('files.'))?.[1]);

const alInicio = () => setTimeout(() => document.querySelector('.gc')?.scrollTo({ top: 0, behavior: 'smooth' }), 30);
function compose(type = 'aviso') { editing.value = null; Object.assign(form, blank(type)); form.clearErrors(); open.value = true; alInicio(); }
function editPost(p) {
    editing.value = p;
    Object.assign(form, { ...blank(p.type), title: p.title ?? '', body: p.body ?? '', links: p.links.map((l) => ({ url: l.url, title: l.title })) });
    form.clearErrors();
    open.value = true;
    alInicio();
}
function submit() {
    form.transform((d) => ({ ...d, links: d.links.filter((l) => l.url.trim()) }));
    const o = { forceFormData: true, preserveScroll: true, onSuccess: () => (open.value = false) };
    editing.value ? form.post(route('docente.publicaciones.update', editing.value.id), o) : form.post(route('docente.publicaciones.store', props.course.id), o);
}
const pin = (p) => router.post(route('docente.publicaciones.fijar', p.id), {}, { preserveScroll: true });
const removePost = (p) => confirmDelete({ title: '¿Eliminar la publicación?', content: p.title || p.body?.slice(0, 80), onOk: () => router.delete(route('docente.publicaciones.destroy', p.id), { preserveScroll: true }) });
</script>

<template>
    <ClaseShell :course="course" :section="section" :count="students.length" :view="view" :badges="{ novedades: publicadas }" @view="setView">
        <div class="gc">
            <!-- Banner de la clase -->

            <!-- ===== Novedades ===== -->
            <div v-if="view === 'novedades'" class="gc__stream">
                <aside class="gc__side">
                    <div class="gc__box pe">
                        <header class="pe__h"><span class="pe__hic"><CalendarOutlined /></span><b>Próximas entregas</b><em v-if="upcoming.length">{{ upcoming.length }}</em></header>
                        <div v-if="!upcoming.length" class="pe__vacio"><SmileOutlined /><b>¡Todo al día!</b><small>No hay entregas próximas.</small></div>
                        <button v-for="a in upcoming" :key="a.id" type="button" class="pe__it" :style="{ '--k': tipo(a).c }" @click="router.visit(route('docente.actividad', a.id))">
                            <span class="pe__fecha"><b>{{ dayjs(a.due_at).format('D') }}</b><small>{{ dayjs(a.due_at).format('MMM') }}</small></span>
                            <span class="pe__t">
                                <b>{{ a.title }}</b>
                                <small><component :is="tipo(a).i" /> {{ faltan(a) }} · {{ dayjs(a.due_at).format('HH:mm') }}</small>
                            </span>
                            <RightOutlined class="pe__go" />
                        </button>
                        <button type="button" class="pe__all" @click="irATrabajo">Ver todo el trabajo de clase <RightOutlined /></button>
                    </div>
                    <!-- Agregar trabajo de clase (tarea, proyecto, actividad, examen, material o tema) -->
                    <ClassroomTab ref="crear" only-create :class-id="course.id" :assignments="assignments" :materials="materials" :periods="periods" :options="options"
                        :students-total="students.length" :topics="topics" @material="compose('material')" />
                    <div class="gc__box">
                        <header class="pe__h"><span class="pe__hic res"><TeamOutlined /></span><b>Resumen</b></header>
                        <div class="rs">
                            <span style="--k: #7c4ddb"><BookOutlined /><b>{{ publicadas }}</b><small>Trabajos</small></span>
                            <span style="--k: #f39200"><FolderOpenOutlined /><b>{{ materials.length }}</b><small>Material</small></span>
                            <span style="--k: #1d7fc9"><BellOutlined /><b>{{ posts.length - materials.length }}</b><small>Avisos</small></span>
                        </div>
                    </div>
                </aside>

                <!-- Nuevo aviso o material: ocupa solo el espacio del tablón -->
                <PostComposer v-if="open" :form="form" :editing="editing" :class-id="course.id" @submit="submit" @cancel="open = false" />
                <div v-else class="gc__feed">
                    <div class="gc__composer">
                        <span class="gc__me"><NotificationOutlined /></span>
                        <button type="button" class="gc__ask" @click="compose('aviso')">Anuncia algo a tu clase…</button>
                        <a-button @click="compose('material')"><FolderOpenOutlined style="color: #f39200" /> Material</a-button>
                    </div>

                    <!-- Tablón: el trabajo de clase aparece como en Google Classroom, junto con avisos y material -->
                    <div id="tablon" class="gc__tl">
                        <a-empty v-if="!stream.length" description="Aquí aparecerán tus avisos, el material y el trabajo de clase." class="gc__empty" />
                        <template v-for="it in stream" :key="it.k">
                            <StreamWork v-if="it.kind === 'work'" :item="it.data" :teacher="course.teacher" mode="teacher"
                                @open="(a) => (task = { open: true, item: a })" @grade="calificar" @edit="(a) => crear?.edit(a)" @remove="(a) => crear?.remove(a)" />
                            <PostCard v-else :post="it.data" @edit="editPost" @remove="removePost" @pin="pin" />
                        </template>
                    </div>
                </div>
            </div>

            <!-- ===== Configuración de la clase ===== -->
            <ClaseConfig v-else-if="view === 'configuracion'" :course="course" :topics="topics" :periods="periods" />

            <!-- ===== Calificaciones ===== -->
            <SeguimientoTab v-else :course="course" :students="students" :gradebook="gradebook" :class-id="course.id" :periods="periods"
                :period-id="periodId" :seguimiento="seguimiento" />
        </div>

        <TaskModal v-model:open="task.open" :item="task.item" :teacher="course.teacher" :periods="periods"
            @grade="calificar" @edit="(a) => crear?.edit(a)" @remove="(a) => crear?.remove(a)" />
    </ClaseShell>
</template>

<style scoped>
.gc { flex: 1 1 auto; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; padding: 0 2px 10px; }
.gc__banner { flex: none; position: relative; overflow: hidden; display: flex; align-items: flex-end; min-height: 128px; padding: 20px 24px; border-radius: 20px; color: #fff;
    background: linear-gradient(120deg, #0b3f6e 0%, #1d7fc9 55%, #14a39a 100%); box-shadow: 0 18px 36px -26px rgba(11, 63, 110, .9); }
.gc__deco { position: absolute; border-radius: 50%; pointer-events: none; }
.gc__deco.a { right: -50px; top: -80px; width: 240px; height: 240px; background: rgba(255, 255, 255, .12); }
.gc__deco.b { right: 170px; bottom: -70px; width: 130px; height: 130px; border: 16px solid rgba(255, 255, 255, .08); }
.gc__bt { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 10px; }
.gc__banner h2 { margin: 0; font-size: 30px; font-weight: 800; color: #fff; letter-spacing: -.02em; line-height: 1; }
.gc__bchips { display: flex; flex-wrap: wrap; gap: 6px; }
.gc__bchips span { display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 700; padding: 5px 12px; border-radius: 99px; background: rgba(255, 255, 255, .18); }
.gc__tabs { flex: none; display: flex; gap: 8px; padding: 6px; background: #fff; border: 1px solid #e1e8f0; border-radius: 16px; box-shadow: 0 8px 20px -18px rgba(10, 31, 68, .6); }
.gc__tabs button { --t: #1d7fc9; flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 10px; border: 0; background: none; padding: 10px 14px; border-radius: 12px;
    font-family: inherit; font-size: 14.5px; font-weight: 700; color: #5d7085; cursor: pointer; transition: background .15s, color .15s; }
.gc__tabs button:hover { background: color-mix(in srgb, var(--t) 7%, #fff); color: color-mix(in srgb, var(--t) 70%, #0b2f55); }
.gc__tab-ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; color: var(--t); background: color-mix(in srgb, var(--t) 12%, #fff); transition: all .15s; }
.gc__tabs button.on { background: color-mix(in srgb, var(--t) 10%, #fff); color: color-mix(in srgb, var(--t) 75%, #0b2f55); box-shadow: inset 0 -3px 0 var(--t); }
.gc__tabs button.on .gc__tab-ic { background: linear-gradient(135deg, var(--t), color-mix(in srgb, var(--t) 65%, #0b2f55)); color: #fff; box-shadow: 0 8px 14px -8px var(--t); }
.gc__tabs em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: var(--t); padding: 1px 8px; border-radius: 99px; }

.gc__stream { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 16px; align-items: start; }
.gc__side { display: flex; flex-direction: column; gap: 12px; position: sticky; top: 0; }
.gc__box { background: #fff; border: 1px solid #e1e8f0; border-radius: 18px; padding: 14px; display: flex; flex-direction: column; gap: 8px; box-shadow: 0 10px 22px -20px rgba(10, 31, 68, .6); }
.pe__h { display: flex; align-items: center; gap: 10px; margin-bottom: 2px; }
.pe__h b { flex: 1; font-size: 14.5px; font-weight: 800; color: #0a1f44; }
.pe__h em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: #f39200; padding: 1px 8px; border-radius: 99px; }
.pe__hic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #f39200, #e8533b); flex: none; }
.pe__hic.res { background: linear-gradient(135deg, #1d7fc9, #14a39a); }
.pe__vacio { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 14px 8px; border-radius: 14px; background: #f0faf3; text-align: center; }
.pe__vacio .anticon { font-size: 24px; color: #2e9b43; margin-bottom: 4px; }
.pe__vacio b { font-size: 13.5px; color: #1f7a34; }
.pe__vacio small { font-size: 12px; color: #5d7085; }
.pe__it { --k: #1d7fc9; display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 14px; border: 1px solid transparent; background: #f8fafc; cursor: pointer; text-align: left; font-family: inherit;
    transition: border-color .15s, background .15s; }
.pe__it:hover { border-color: color-mix(in srgb, var(--k) 40%, #fff); background: color-mix(in srgb, var(--k) 6%, #fff); }
.pe__fecha { width: 44px; height: 46px; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; flex: none; color: #fff;
    background: linear-gradient(160deg, var(--k), color-mix(in srgb, var(--k) 60%, #0b2f55)); line-height: 1; }
.pe__fecha b { font-size: 18px; font-weight: 800; }
.pe__fecha small { font-size: 10px; font-weight: 800; text-transform: uppercase; opacity: .9; margin-top: 2px; }
.pe__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.pe__t b { font-size: 13px; font-weight: 700; color: #0a1f44; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pe__t small { font-size: 11.5px; font-weight: 700; color: var(--k); display: inline-flex; gap: 4px; align-items: center; }
.pe__go { font-size: 10px; color: #94a3b8; }
.pe__all { margin-top: 2px; border: 0; background: none; font-family: inherit; font-size: 12.5px; font-weight: 800; color: #1d7fc9; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; justify-content: center; padding: 6px; border-radius: 10px; }
.pe__all:hover { background: #eaf4fc; }
.rs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
.rs span { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 10px 4px; border-radius: 14px; background: color-mix(in srgb, var(--k) 8%, #fff); }
.rs span .anticon { color: var(--k); font-size: 15px; }
.rs b { font-size: 19px; font-weight: 800; color: #0a1f44; line-height: 1.1; }
.rs small { font-size: 10.5px; font-weight: 700; color: #5d7085; text-transform: uppercase; }
.gc__box > b { font-size: 13px; color: #0a1f44; display: inline-flex; gap: 6px; align-items: center; }
.gc__box > b .anticon { color: #1d7fc9; }
.gc__none { margin: 0; font-size: 12.5px; color: #5d7085; }
.gc__due { display: flex; flex-direction: column; color: inherit; line-height: 1.3; }
.gc__due small { font-size: 11px; color: #94a3b8; }
.gc__due span { font-size: 13px; color: #0a1f44; font-weight: 600; }
.gc__due:hover span { color: #1d7fc9; text-decoration: underline; }
.gc__all { align-self: flex-end; font-size: 12.5px; font-weight: 700; }
.gc__kv { display: flex; justify-content: space-between; font-size: 12.5px; color: #5d7085; }
.gc__kv em { font-style: normal; font-weight: 800; color: #0a1f44; }
.gc__feed { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
.gc__composer { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #e1e8f0; border-radius: 16px; padding: 12px 14px; box-shadow: 0 6px 16px -14px rgba(10, 31, 68, .4); }
.gc__me { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #1d7fc9, #14a39a); flex: none; }
.gc__ask { flex: 1; text-align: left; border: 0; background: #f4f7fb; border-radius: 99px; padding: 10px 16px; color: #5d7085; cursor: pointer; font-family: inherit; font-size: 14px; }
.gc__ask:hover { background: #eaf2fb; color: #1d7fc9; }
.gc__empty { background: #fff; border: 1.5px dashed #e1e8f0; border-radius: 16px; padding: 30px; }
.gc__work { background: #fff; border: 1px solid #e1e8f0; border-radius: 16px; padding: 16px 18px 20px; scroll-margin-top: 10px; }
.gc__sec { margin: 4px 0 0; display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 800; color: #0b2f55; }
.gc__sec .anticon { color: #7c4ddb; }
.gc__work .gc__sec { margin: 0 0 10px; }
.gc__sec em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: #7c4ddb; padding: 1px 8px; border-radius: 99px; }
.gc__type { margin-bottom: 14px; }
.gc__links { display: flex; flex-direction: column; gap: 6px; }
.gc__lbtns { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.gc__bank { color: #0f5a99; border-color: #9cc3e6; }
.gc__lrow { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr) 36px; gap: 6px; }
@media (max-width: 700px) { .gc__tabs { gap: 4px; } .gc__tabs button { flex-direction: column; gap: 4px; padding: 8px 4px; font-size: 12px; } .gc__banner h2 { font-size: 24px; } }
@media (max-width: 900px) { .gc__stream { grid-template-columns: 1fr; } .gc__side { position: static; } .gc__lrow { grid-template-columns: 1fr 36px; } .gc__lrow > :nth-child(2) { grid-column: 1; } }
.gc__tl { display: flex; flex-direction: column; gap: 12px; scroll-margin-top: 10px; }
</style>
