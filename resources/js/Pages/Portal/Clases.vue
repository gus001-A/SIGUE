<script setup>
/**
 * Mis clases (alumno o tutor), como Google Classroom:
 *  - Panel: tarjetas de las clases con sus tareas por entregar (fecha de entrega en cada tarjeta).
 *  - Clase, todo en una pantalla: Novedades, Trabajo de clase, Calificaciones, Asistencia, Anotaciones y Personas.
 */
import { computed, ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import {
    SolutionOutlined, FolderOutlined, UserOutlined, RightOutlined, ArrowLeftOutlined, NotificationOutlined, AppstoreOutlined, TeamOutlined,
    CalendarOutlined, SmileOutlined, ClockCircleOutlined, TrophyOutlined, CheckSquareOutlined, ReadOutlined, FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, BookOutlined, MessageOutlined,
} from '@ant-design/icons-vue';
import { oscuro } from '@/lib/colorClase';
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalHeader from '@/Components/PortalHeader.vue';
import PostCard from '@/Components/Classroom/PostCard.vue';
import StreamWork from '@/Components/Classroom/StreamWork.vue';
import ClaseAlumnoTabs from '@/Components/Classroom/ClaseAlumnoTabs.vue';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean,
    classes: Array, current: [Object, null], posts: Array, items: Array, canSubmit: Boolean,
    dueSoon: { type: Array, default: () => [] }, people: { type: [Object, null], default: null },
    grades: { type: Object, default: () => ({ periods: [], current: null }) },
    attendance: { type: Object, default: () => ({ counts: {}, rows: [], rate: null }) },
    notes: { type: Array, default: () => [] },
});

// Colores de las tarjetas (como los temas de Google Classroom)
const THEMES = [
    ['#1e8e3e', '#137333'], ['#1967d2', '#174ea6'], ['#e37400', '#b06000'], ['#9334e6', '#7627bb'],
    ['#d93025', '#a50e0e'], ['#12b5cb', '#098591'], ['#e52592', '#b80672'], ['#5f6368', '#3c4043'],
];
/** Colores de la clase: el que eligió el docente o uno de la lista. */
const themeOf = (id) => {
    const c = props.classes.find((x) => x.id === id) ?? (props.current?.id === id ? props.current : null);
    if (c?.color) return [c.color, oscuro(c.color)];
    return THEMES[Math.max(0, props.classes.findIndex((x) => x.id === id)) % THEMES.length] ?? THEMES[1];
};
const go = (id) => router.get(route('portal.clases'), { clase: id });
const openTask = (a) => router.visit(route('portal.tarea', a.id));

// "Trabajo de clase" ahora vive dentro de Novedades
const VISTAS = ['tablon', 'calificaciones', 'asistencia', 'anotaciones', 'personas'];
const deUrl = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('vista') : null;
const tab = ref(deUrl === 'trabajo' ? 'tablon' : VISTAS.includes(deUrl) ? deUrl : 'tablon');
const irATrabajo = () => document.getElementById('trabajo-de-clase')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
if (deUrl === 'trabajo' && typeof window !== 'undefined') setTimeout(irATrabajo, 400);
const TABS = [
    { k: 'tablon', l: 'Novedades', i: NotificationOutlined, c: '#f39200' },
    { k: 'calificaciones', l: 'Calificaciones', i: TrophyOutlined, c: '#2e9b43' },
    { k: 'asistencia', l: 'Asistencia', i: CheckSquareOutlined, c: '#1d7fc9' },
    { k: 'anotaciones', l: 'Anotaciones', i: FileTextOutlined, c: '#e0457b' },
    { k: 'personas', l: 'Personas', i: TeamOutlined, c: '#14a39a' },
];
const TIPO = { tarea: { i: FileTextOutlined, c: '#1d7fc9' }, proyecto: { i: ProjectOutlined, c: '#7c4ddb' }, actividad: { i: ExperimentOutlined, c: '#2e9b43' }, examen: { i: FormOutlined, c: '#6d44cf' } };
const tipo = (a) => TIPO[a.type] ?? TIPO.tarea;
/** "17/11/2026 23:59" → partes de la fecha */
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const partes = (s = '') => { const [d, m, y, h] = s.split(/[\/ ]/); return { d: Number(d), mes: MESES[Number(m) - 1] ?? '', hora: h ?? '', fecha: new Date(Number(y), Number(m) - 1, Number(d)) }; };
const faltan = (s) => {
    const hoy = new Date(); hoy.setHours(0, 0, 0, 0);
    const n = Math.round((partes(s).fecha - hoy) / 86400000);
    return n <= 0 ? 'Hoy' : n === 1 ? 'Mañana' : `En ${n} días`;
};
const ini = (n = '') => (n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
const AVC = ['#1d7fc9', '#7c4ddb', '#f39200', '#14a39a', '#e0457b', '#2e9b43', '#e8533b', '#3f51b5'];
const pendientes = computed(() => props.items.filter((a) => !a.submission?.submitted_at && a.submission?.score == null).length);
const vencidas = computed(() => props.items.filter((a) => !a.submission?.submitted_at && a.submission?.score == null && a.overdue).length);
const upcoming = computed(() => props.items.filter((a) => !a.submission?.submitted_at && a.submission?.score == null && a.due_at && !a.overdue).slice(0, 3));
const topics = computed(() => [...new Map(props.items.filter((a) => a.topic_id).sort((x, y) => (x.topic_pos ?? 0) - (y.topic_pos ?? 0))
    .map((a) => [a.topic_id, { value: a.topic_id, label: a.topic }])).values()]);
// Tablón: avisos, material y trabajo de clase juntos, lo más reciente primero (fijados arriba)
const stream = computed(() => [
    ...props.posts.map((p) => ({ k: 'p' + p.id, kind: 'post', ts: p.ts ?? 0, pinned: !!p.pinned, data: p })),
    ...props.items.map((a) => ({ k: 'a' + a.id, kind: 'work', ts: a.created_ts ?? 0, pinned: false, data: a })),
].sort((x, y) => (y.pinned - x.pinned) || (y.ts - x.ts)));
/** Clic en el docente: abre Mensajes con él ya elegido como destinatario. */
const mensaje = (userId) => router.visit(route('mensajes.index', { para: userId }));
</script>

<template>
    <AppLayout title="Mis clases">
        <!-- ================= Panel de clases ================= -->
        <div v-if="!current" class="hm">
            <PortalHeader :student="student" :children="children" :is-guardian="isGuardian" title="Mis clases" />

            <section class="hm__card">
                <div class="hm__ch"><h2>Clases</h2></div>
                <a-empty v-if="!classes.length" description="Aún no estás inscrito en un grupo con materias." />
                <div class="hm__grid">
                    <article v-for="c in classes" :key="c.id" class="cc" @click="go(c.id)">
                        <header class="cc__h" :style="{ background: `linear-gradient(135deg, ${themeOf(c.id)[0]}, ${themeOf(c.id)[1]})` }">
                            <b :title="c.subject">{{ c.subject }}</b>
                            <span>{{ c.group }}<template v-if="c.level"> · {{ c.level }}</template></span>
                            <small v-if="c.teacher_user_id" class="cc__doc" title="Enviar mensaje" @click.stop="mensaje(c.teacher_user_id)">{{ c.teacher }} <MessageOutlined /></small>
                            <small v-else>{{ c.teacher || 'Sin docente' }}</small>
                            <i class="cc__deco" />
                        </header>
                        <span class="cc__av" :class="{ link: c.teacher_user_id }" :style="{ background: themeOf(c.id)[1] }" :title="c.teacher_user_id ? `Enviar mensaje a ${c.teacher}` : null"
                            @click.stop="c.teacher_user_id && mensaje(c.teacher_user_id)">{{ c.teacher_initials || 'D' }}</span>
                        <div class="cc__body">
                            <template v-if="c.upcoming.length">
                                <a v-for="u in c.upcoming" :key="u.id" class="cc__up" :class="{ late: u.overdue }" @click.stop="openTask(u)">
                                    <small>{{ u.due }}</small><span>{{ u.title }}</span>
                                </a>
                                <small v-if="c.pending > c.upcoming.length" class="cc__more">y {{ c.pending - c.upcoming.length }} más por entregar</small>
                            </template>
                            <small v-else class="cc__none">Sin trabajo pendiente</small>
                        </div>
                        <footer class="cc__f">
                            <a-tooltip title="Ver tu trabajo"><button type="button" @click.stop="router.visit(route('portal.tareas'))"><SolutionOutlined /></button></a-tooltip>
                            <a-tooltip title="Abrir la clase"><button type="button" @click.stop="go(c.id)"><FolderOutlined /></button></a-tooltip>
                        </footer>
                    </article>
                </div>
            </section>
        </div>

        <!-- ================= Una clase ================= -->
        <div v-else class="cls" :style="{ '--c': themeOf(current.id)[0], '--c2': themeOf(current.id)[1] }">
            <!-- Encabezado de la clase (mismo estilo que el del docente, con el color de la clase) -->
            <section class="ch">
                <span class="ch__ic"><ReadOutlined /></span>
                <div class="ch__txt">
                    <small>Mi clase</small>
                    <h1>{{ current.subject }} <span>Grupo {{ current.group }}</span></h1>
                    <div class="ch__meta">
                        <a v-if="current.teacher_user_id" class="ch__doc" title="Enviar mensaje" @click="mensaje(current.teacher_user_id)"><UserOutlined /> {{ current.teacher }} <MessageOutlined /></a>
                        <span v-else><UserOutlined /> {{ current.teacher || 'Sin docente' }}</span>
                        <span v-if="current.level"><BookOutlined /> {{ current.level }}</span>
                        <span v-if="pendientes" class="pend"><CalendarOutlined /> {{ pendientes }} por entregar</span>
                    </div>
                </div>
                <div class="ch__acts">
                    <Link :href="route('portal.clases')" class="ch__btn azul">
                        <span class="ch__btn-ic"><ArrowLeftOutlined /></span><span class="ch__btn-t"><b>Mis clases</b><small>Ver todas</small></span>
                    </Link>
                    <Link :href="route('portal.tareas')" class="ch__btn morado">
                        <span class="ch__btn-ic"><SolutionOutlined /></span><span class="ch__btn-t"><b>Tu trabajo</b><small>Tareas y exámenes</small></span>
                    </Link>
                </div>
            </section>

            <nav class="ctabs">
                <button v-for="t in TABS" :key="t.k" type="button" :class="{ on: tab === t.k }" :style="{ '--t': t.c }" @click="tab = t.k">
                    <span class="ctabs__ic"><component :is="t.i" /></span><span>{{ t.l }}</span>
                    <em v-if="t.k === 'tablon' && pendientes">{{ pendientes }}</em>
                    <em v-if="t.k === 'anotaciones' && notes.length">{{ notes.length }}</em>
                </button>
            </nav>

            <div class="cls__body">
                <!-- Tablón -->
                <template v-if="tab === 'tablon'">
                    <div class="cls__stream">
                        <aside class="pe">
                            <header class="pe__h"><span class="pe__hic"><CalendarOutlined /></span><b>Próximas entregas</b><em v-if="upcoming.length">{{ upcoming.length }}</em></header>
                            <div v-if="!upcoming.length && vencidas" class="pe__vacio late"><ClockCircleOutlined /><b>{{ vencidas }} vencida{{ vencidas === 1 ? '' : 's' }} sin entregar</b><small>Revisa el trabajo de clase.</small></div>
                            <div v-else-if="!upcoming.length" class="pe__vacio"><SmileOutlined /><b>¡Todo al día!</b><small>No tienes que entregar nada pronto.</small></div>
                            <button v-for="a in upcoming" :key="a.id" type="button" class="pe__it" :style="{ '--k': tipo(a).c }" @click="openTask(a)">
                                <span class="pe__fecha"><b>{{ partes(a.due_at).d }}</b><small>{{ partes(a.due_at).mes }}</small></span>
                                <span class="pe__t"><b>{{ a.title }}</b><small><component :is="tipo(a).i" /> {{ faltan(a.due_at) }} · {{ partes(a.due_at).hora }}</small></span>
                                <RightOutlined class="pe__go" />
                            </button>
                            <Link :href="route('portal.tareas')" class="pe__all">Ver tu trabajo <RightOutlined /></Link>
                        </aside>
                        <div class="cls__feed">
                            <!-- Tablón como Google Classroom: trabajo de clase, avisos y material juntos -->
                            <div id="trabajo-de-clase" class="cls__tl">
                                <a-empty v-if="!stream.length" description="Tu docente aún no ha publicado avisos, material ni trabajo de clase." class="cls__empty" />
                                <template v-for="it in stream" :key="it.k">
                                    <StreamWork v-if="it.kind === 'work'" :item="it.data" :teacher="current.teacher" mode="student" @open="openTask" />
                                    <PostCard v-else :post="it.data" :can-comment="canSubmit" />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>


                <ClaseAlumnoTabs v-else-if="['calificaciones', 'asistencia', 'anotaciones'].includes(tab)" :view="tab" :class-id="current.id"
                    :grades="grades" :attendance="attendance" :notes="notes" :extra-points="current.extra_points !== false" />

                <!-- Personas -->
                <div v-else class="cls__people">
                    <section class="pd">
                        <span class="pd__av"><img v-if="people?.teacher_photo" :src="people.teacher_photo" alt="" /><template v-else>{{ ini(people?.teacher) }}</template></span>
                        <div class="pd__t"><small>Tu docente</small><b>{{ people?.teacher || 'Sin docente asignado' }}</b><span>{{ current.subject }} · Grupo {{ current.group }}</span></div>
                        <a-button v-if="people?.teacher_user_id" type="primary" size="large" class="pd__msg" @click="mensaje(people.teacher_user_id)"><MessageOutlined /> Enviar mensaje</a-button>
                    </section>
                    <h3 class="pc__h"><TeamOutlined /> Compañeros <em>{{ people?.classmates?.length ?? 0 }}</em></h3>
                    <div class="pc">
                        <div v-for="(s, i) in people?.classmates ?? []" :key="s.id" class="pc__it" :class="{ yo: s.id === student?.id }">
                            <span class="pc__av" :style="{ background: AVC[i % AVC.length] }">{{ ini(s.name) }}<img v-if="s.photo_url" :src="s.photo_url" alt="" @error="$event.target.remove()" /></span>
                            <span class="pc__n" :title="s.name">{{ s.name }}</span><em v-if="s.id === student?.id" class="pc__yo">Tú</em>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* ---- Panel ---- */
.hm { display: flex; flex-direction: column; gap: 20px; overflow-y: auto; flex: 1 1 auto; min-height: 0; padding-bottom: 20px; }
.hm__card { background: #fff; border-radius: 24px; padding: 20px 24px 24px; border: 1px solid #edf0f3; }
.hm__ch { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.hm__ch h2 { margin: 0; flex: 1; font-size: 22px; font-weight: 400; color: #202124; }
.hm__link { font-size: 14px; font-weight: 500; color: #1967d2; }
.hm__ib { width: 36px; height: 36px; border-radius: 50%; border: 0; background: none; cursor: pointer; color: #5f6368; }
.hm__ib:hover { background: #f1f3f4; }
.hm__none { margin: 6px 0 0; text-align: center; color: #3c4043; font-size: 15px; }
.hm__due { display: flex; flex-direction: column; }
.hm__di { display: flex; align-items: center; gap: 14px; padding: 10px 8px; border-radius: 10px; color: inherit; }
.hm__di:hover { background: #f8f9fa; }
.hm__dic { width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; background: #e8f0fe; color: #1967d2; flex: none; }
.hm__dt { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.hm__dt b { font-weight: 500; color: #202124; }
.hm__dt small { color: #5f6368; }
.hm__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; margin-top: 12px; }
.cc { position: relative; display: flex; flex-direction: column; border: 1px solid #dadce0; border-radius: 10px; overflow: hidden; background: #fff; cursor: pointer; min-height: 290px;
    transition: box-shadow .15s; }
.cc:hover { box-shadow: 0 1px 3px rgba(60, 64, 67, .3), 0 4px 8px 3px rgba(60, 64, 67, .15); }
.cc__h { position: relative; overflow: hidden; height: 100px; padding: 16px 16px 12px; color: #fff; display: flex; flex-direction: column; }
.cc__h b { font-size: 22px; font-weight: 400; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 40px; }
.cc__h b:hover { text-decoration: underline; }
.cc__h span { font-size: 13.5px; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 80px; }
.cc__h small { font-size: 12.5px; margin-top: auto; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 80px; }
.cc__deco { position: absolute; right: -30px; top: -40px; width: 140px; height: 140px; border-radius: 50%; background: rgba(255, 255, 255, .14); }
.cc__av { position: absolute; right: 16px; top: 60px; width: 76px; height: 76px; border-radius: 50%; display: grid; place-items: center; color: #fff; font-size: 26px; font-weight: 500;
    border: 3px solid #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .2); }
.cc__body { flex: 1; padding: 46px 16px 12px; display: flex; flex-direction: column; gap: 4px; }
.cc__lbl { font-size: 12px; color: #5f6368; }
.cc__up { display: flex; flex-direction: column; padding: 4px 0; color: #3c4043; min-width: 0; }
.cc__up small { font-size: 12px; color: #5f6368; }
.cc__up span { font-size: 13.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cc__up.late small { color: #d93025; font-weight: 500; }
.cc__up:hover span { color: #1967d2; text-decoration: underline; }
.cc__more { font-size: 12px; color: #5f6368; margin-top: 2px; }
.cc__none { font-size: 12.5px; color: #80868b; }
.cc__pend { font-size: 13px; color: #d93025; font-weight: 500; }
.cc__f { display: flex; justify-content: flex-end; gap: 6px; padding: 8px 10px; border-top: 1px solid #dadce0; }
.cc__f button { width: 44px; height: 44px; border-radius: 50%; border: 0; background: none; cursor: pointer; color: #5f6368; font-size: 18px; }
.cc__f button:hover { background: #f1f3f4; }

/* ---- Clase ---- */
.cls { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; gap: 12px; overflow-y: auto; padding-bottom: 16px; }
.ch { flex: none; display: flex; align-items: center; gap: 14px; padding: 12px 14px 12px 18px; border-radius: 18px; position: relative; overflow: hidden;
    background: linear-gradient(115deg, #fff 0%, #fff 50%, color-mix(in srgb, var(--c) 12%, #fff) 100%); border: 1px solid color-mix(in srgb, var(--c) 20%, #e2e8f0);
    box-shadow: 0 12px 26px -22px rgba(11, 47, 85, .55); }
.ch::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 5px; background: var(--c); }
.ch__ic { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; color: #fff; font-size: 20px; flex: none; background: linear-gradient(135deg, var(--c), var(--c2)); box-shadow: 0 10px 20px -10px var(--c); }
.ch__txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.ch__txt small { font-size: 10.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--c); }
.ch__txt h1 { margin: 0; font-size: 19px; font-weight: 800; color: #0b2f55; line-height: 1.2; display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
.ch__txt h1 span { font-size: 13px; font-weight: 800; color: var(--c2); background: color-mix(in srgb, var(--c) 12%, #fff); padding: 2px 10px; border-radius: 99px; }
.ch__meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 12px; color: #64748b; margin-top: 2px; }
.ch__meta span { display: inline-flex; align-items: center; gap: 5px; }
.ch__meta .pend { color: #b35f00; font-weight: 700; }
.ch__acts { display: flex; gap: 8px; flex-wrap: wrap; }
.ch__btn { --b: #1d7fc9; display: inline-flex; align-items: center; gap: 10px; height: 46px; padding: 0 16px 0 7px; border-radius: 14px; border: 1px solid color-mix(in srgb, var(--b) 22%, #fff);
    background: color-mix(in srgb, var(--b) 7%, #fff); transition: transform .15s, box-shadow .15s; }
.ch__btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px -14px var(--b); }
.ch__btn.morado { --b: #7c4ddb; }
.ch__btn-ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 15px; flex: none; background: linear-gradient(135deg, var(--b), color-mix(in srgb, var(--b) 65%, #0b2f55)); }
.ch__btn-t { display: flex; flex-direction: column; line-height: 1.15; }
.ch__btn-t b { font-size: 13.5px; font-weight: 800; color: color-mix(in srgb, var(--b) 65%, #0b2f55); }
.ch__btn-t small { font-size: 11px; color: #64748b; font-weight: 600; }
.ctabs { flex: none; display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; padding: 6px; background: #fff; border: 1px solid #e1e8f0; border-radius: 16px; box-shadow: 0 8px 20px -18px rgba(10, 31, 68, .6); }
.ctabs button { --t: #1d7fc9; flex: 1 0 auto; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 10px; border: 0; background: none; padding: 10px 14px; border-radius: 12px;
    font-family: inherit; font-size: 14.5px; font-weight: 700; color: #5d7085; cursor: pointer; transition: background .15s, color .15s; }
.ctabs button:hover { background: color-mix(in srgb, var(--t) 7%, #fff); }
.ctabs__ic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; color: var(--t); background: color-mix(in srgb, var(--t) 12%, #fff); }
.ctabs button.on { background: color-mix(in srgb, var(--t) 10%, #fff); color: color-mix(in srgb, var(--t) 75%, #0b2f55); box-shadow: inset 0 -3px 0 var(--t); }
.ctabs button.on .ctabs__ic { background: linear-gradient(135deg, var(--t), color-mix(in srgb, var(--t) 65%, #0b2f55)); color: #fff; }
.ctabs em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: var(--t); padding: 1px 8px; border-radius: 99px; }
.pe { background: #fff; border: 1px solid #e1e8f0; border-radius: 18px; padding: 14px; display: flex; flex-direction: column; gap: 8px; box-shadow: 0 10px 22px -20px rgba(10, 31, 68, .6); }
.pe__h { display: flex; align-items: center; gap: 10px; }
.pe__h b { flex: 1; font-size: 14.5px; font-weight: 800; color: #0a1f44; }
.pe__h em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: #f39200; padding: 1px 8px; border-radius: 99px; }
.pe__hic { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #f39200, #e8533b); flex: none; }
.pe__vacio { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 14px 8px; border-radius: 14px; background: #f0faf3; text-align: center; }
.pe__vacio .anticon { font-size: 24px; color: #2e9b43; margin-bottom: 4px; }
.pe__vacio.late { background: #fff4e5; }
.pe__vacio.late .anticon { color: #e37400; }
.pe__vacio.late b { color: #a85400 !important; }
.pe__vacio b { font-size: 13.5px; color: #1f7a34; }
.pe__vacio small { font-size: 12px; color: #5d7085; }
.pe__it { --k: #1d7fc9; display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 14px; border: 1px solid transparent; background: #f8fafc; cursor: pointer; text-align: left; font-family: inherit; }
.pe__it:hover { border-color: color-mix(in srgb, var(--k) 40%, #fff); background: color-mix(in srgb, var(--k) 6%, #fff); }
.pe__fecha { width: 44px; height: 46px; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; flex: none; color: #fff; line-height: 1;
    background: linear-gradient(160deg, var(--k), color-mix(in srgb, var(--k) 60%, #0b2f55)); }
.pe__fecha b { font-size: 18px; font-weight: 800; }
.pe__fecha small { font-size: 10px; font-weight: 800; text-transform: uppercase; margin-top: 2px; }
.pe__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.pe__t b { font-size: 13px; font-weight: 700; color: #0a1f44; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pe__t small { font-size: 11.5px; font-weight: 700; color: var(--k); display: inline-flex; gap: 4px; align-items: center; }
.pe__go { font-size: 10px; color: #94a3b8; }
.pe__all { border: 0; background: none; font-family: inherit; font-size: 12.5px; font-weight: 800; color: #1d7fc9; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; justify-content: center; padding: 6px; border-radius: 10px; }
.pe__all:hover { background: #eaf4fc; }
@media (max-width: 900px) { .ch { flex-wrap: wrap; } .ch__acts { width: 100%; } .ch__btn { flex: 1 1 140px; } }
@media (max-width: 700px) { .ctabs button { flex-direction: column; gap: 4px; padding: 8px 4px; font-size: 12px; } }
.cls__tabs { flex: none; display: flex; align-items: center; gap: 6px; padding: 0 16px; border-bottom: 1px solid #dadce0; height: 60px; }
.cls__back { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; color: #5f6368; }
.cls__back:hover { background: #f1f3f4; }
.cls__crumb { display: flex; flex-direction: column; line-height: 1.2; margin-right: 18px; min-width: 0; }
.cls__crumb b { font-size: 15px; font-weight: 500; color: #202124; }
.cls__crumb small { font-size: 12px; color: #5f6368; }
.cls__tabs button { height: 60px; border: 0; background: none; padding: 0 22px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 500; color: #3c4043; border-bottom: 4px solid transparent; }
.cls__tabs button:hover { background: #f8f9fa; }
.cls__tabs button.on { color: #1967d2; border-bottom-color: #1967d2; }
.cls__body { flex: none; background: #fff; border: 1px solid #e1e8f0; border-radius: 18px; padding: 20px; }
.cls__banner { position: relative; overflow: hidden; height: 120px; border-radius: 10px; padding: 18px 24px; color: #fff; display: flex; flex-direction: column; justify-content: flex-start; }
.cls__banner h1 { margin: 0; font-size: 26px; font-weight: 400; color: #fff; }
.cls__banner p { margin: 4px 0 0; font-size: 15px; font-weight: 400; }
.cls__info { position: absolute; right: 22px; bottom: 22px; font-size: 22px; }
.cls__deco { position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .12); }
.cls__deco.a { width: 320px; height: 320px; right: -60px; top: -120px; }
.cls__deco.b { width: 180px; height: 180px; right: 220px; bottom: -110px; }
.cls__stream { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 20px; align-items: start; }
.cls__due { border: 1px solid #dadce0; border-radius: 10px; padding: 16px; display: flex; flex-direction: column; gap: 8px; }
.cls__due > b { font-size: 16px; font-weight: 500; color: #202124; }
.cls__due p { margin: 0; font-size: 13px; color: #3c4043; }
.cls__due a { display: flex; flex-direction: column; color: inherit; }
.cls__due a small { font-size: 12px; color: #5f6368; }
.cls__due a span { font-size: 13px; color: #3c4043; }
.cls__due a:hover span { color: #1967d2; text-decoration: underline; }
.cls__all { align-self: flex-end; font-size: 14px; font-weight: 500; color: #1967d2 !important; }
.cls__feed { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
.cls__tl { display: flex; flex-direction: column; gap: 12px; scroll-margin-top: 10px; }
.cls__empty { border: 1px dashed #dadce0; border-radius: 10px; padding: 30px; }
.cls__work { max-width: 1100px; margin: 0 auto; }
.cls__yw { border-radius: 99px !important; color: #1967d2 !important; border-color: #747775 !important; font-weight: 500; height: 40px; }
.cls__people { max-width: 980px; margin: 0 auto; display: flex; flex-direction: column; gap: 14px; }
.pd { display: flex; align-items: center; gap: 16px; padding: 16px 18px; border-radius: 18px; color: #fff; background: linear-gradient(120deg, var(--c), var(--c2)); box-shadow: 0 14px 30px -22px var(--c); }
.pd__av { width: 64px; height: 64px; border-radius: 50%; display: grid; place-items: center; overflow: hidden; flex: none; font-size: 22px; font-weight: 800; background: rgba(255, 255, 255, .22); box-shadow: 0 0 0 3px rgba(255, 255, 255, .35); }
.pd__av img { width: 100%; height: 100%; object-fit: cover; }
.pd__t { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.pd__t small { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
.pd__t b { font-size: 19px; font-weight: 800; }
.pd__t span { font-size: 13px; opacity: .9; }
.pc__h { margin: 4px 0 0; font-size: 16px; font-weight: 800; color: #0b2f55; display: flex; gap: 8px; align-items: center; }
.pc__h em { font-style: normal; font-size: 11.5px; color: #fff; background: var(--c); padding: 1px 9px; border-radius: 99px; }
.pc { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; }
.pc__it { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 14px; border: 1px solid #e6edf5; background: #fff; }
.pc__it.yo { border-color: var(--c); background: color-mix(in srgb, var(--c) 7%, #fff); }
.pc__av { position: relative; width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; overflow: hidden; flex: none; color: #fff; font-size: 13px; font-weight: 800; }
.pc__av img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.pc__n { flex: 1; min-width: 0; font-size: 12.5px; font-weight: 600; line-height: 1.3; color: #1f2d3d; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; word-break: break-word; }
.pc__yo { flex: none; font-style: normal; font-size: 10.5px; font-weight: 800; color: #fff; background: var(--c); padding: 1px 7px; border-radius: 99px; }
.cls__people h2 { margin: 18px 0 8px; padding-bottom: 12px; font-size: 28px; font-weight: 400; color: #1967d2; border-bottom: 1px solid #1967d2; display: flex; align-items: baseline; justify-content: space-between; }
.cls__people h2 small { font-size: 14px; color: #1967d2; }
.pp { display: flex; align-items: center; gap: 16px; padding: 12px 16px; border-bottom: 1px solid #e8eaed; font-size: 14px; color: #3c4043; }
.pp__av { width: 32px; height: 32px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; color: #fff; background: #8ab4f8; flex: none; }
.pp__av img { width: 100%; height: 100%; object-fit: cover; }
@media (max-width: 860px) {
    .cls__stream { grid-template-columns: 1fr; }
    .cls__banner { height: 150px; } .cls__banner h1 { font-size: 26px; } .cls__banner p { font-size: 16px; }
    .cls__crumb { display: none; } .cls__tabs button { padding: 0 12px; }
    .cls__body { padding: 14px; }
}
.cc__doc { cursor: pointer; display: inline-flex; gap: 5px; align-items: center; position: relative; z-index: 1; }
.cc__doc:hover { text-decoration: underline; }
.cc__av.link { cursor: pointer; transition: transform .15s; }
.cc__av.link:hover { transform: scale(1.08); }
.ch__doc { display: inline-flex; gap: 6px; align-items: center; color: inherit; cursor: pointer; }
.ch__doc:hover { text-decoration: underline; color: inherit; }
.pd__msg { margin-left: auto; border-radius: 12px !important; font-weight: 700; }
.cls__work.tw { scroll-margin-top: 10px; max-width: none; margin: 0; background: #fff; border: 1px solid #e1e8f0; border-radius: 16px; padding: 14px 16px; }
.cls__sec { margin: 4px 0 6px; display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 800; color: #0b2f55; }
.cls__sec .anticon { color: #7c4ddb; }
.cls__sec em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: #e3262b; padding: 1px 9px; border-radius: 99px; }
</style>
