<script setup>
/**
 * App del alumno · Clases (como la app de Google Classroom):
 *  - Inicio: tarjetas de las clases con sus tareas por entregar.
 *  - Una clase: Novedades (tablón), Trabajo de clase (por temas) y Personas, con navegación inferior propia.
 */
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    MessageOutlined, SolutionOutlined, TeamOutlined, FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, PaperClipOutlined,
    LinkOutlined, PlayCircleFilled, CheckCircleFilled, PushpinFilled, NotificationOutlined, ReadOutlined, DownOutlined, UpOutlined, CalendarOutlined,
} from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple, classColor, dueLabel, initials } from '@/lib/ripple';

const props = defineProps({
    student: Object, children: Array, isGuardian: Boolean, canSubmit: Boolean,
    classes: { type: Array, default: () => [] }, dueSoon: { type: Array, default: () => [] },
    current: { type: Object, default: null }, posts: { type: Array, default: () => [] }, items: { type: Array, default: () => [] },
    people: { type: Object, default: null },
});
const color = (id) => classColor(props.classes, id);
const h = new Date().getHours();
const hello = h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches';
const dl = new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());
const dateLabel = dl.charAt(0).toUpperCase() + dl.slice(1);
const totalPending = computed(() => props.classes.reduce((t, c) => t + (c.pending ?? 0), 0));
const openClass = (id) => router.visit(route('app.clases', { clase: id }));
const openTask = (id) => router.visit(route('app.tarea', id));
const ICON = { tarea: FileTextOutlined, proyecto: ProjectOutlined, actividad: ExperimentOutlined, examen: FormOutlined };

// ---- Una clase ----
const tab = ref('novedades');
const TABS = [
    { k: 'novedades', l: 'Novedades', icon: MessageOutlined },
    { k: 'trabajo', l: 'Trabajo de clase', icon: SolutionOutlined },
    { k: 'personas', l: 'Personas', icon: TeamOutlined },
];
const st = (a) => {
    const s = a.submission;
    if (s?.score != null) return { t: `Calificada · ${Number(s.score)}/${a.max_score}`, c: '#146c2e' };
    if (s?.submitted_at) return { t: 'Entregada', c: '#146c2e' };
    if (a.overdue) return { t: 'Falta entregar', c: '#b3261e' };
    return { t: a.due_at ? dueLabel(a.due_at) : 'Sin fecha de entrega', c: '#444746' };
};
const upcoming = computed(() => props.items.filter((a) => !a.submission?.submitted_at && a.submission?.score == null && !a.overdue && a.due_at).slice(0, 3));
const groups = computed(() => {
    const map = new Map();
    for (const a of props.items) {
        const k = a.topic_id ?? 0;
        if (!map.has(k)) map.set(k, { id: k, name: a.topic ?? 'Sin tema', pos: a.topic_id ? (a.topic_pos ?? 0) : -1, items: [] });
        map.get(k).items.push(a);
    }
    return [...map.values()].sort((x, y) => x.pos - y.pos);
});
const closed = ref({});
const openPost = ref({});
</script>

<template>
    <!-- ================= Inicio: mis clases ================= -->
    <MobileLayout v-if="!current" title="Clases">
        <div class="hm">
            <section class="hero">
                <span class="hero__date"><CalendarOutlined /> {{ dateLabel }}</span>
                <h1>{{ hello }}, {{ isGuardian ? $page.props.auth.user.first_name : student.first_name }}</h1>
                <div class="hero__chips">
                    <span v-if="isGuardian">Clases de <b>{{ student.first_name }}</b></span>
                    <span><b>{{ classes.length }}</b> clases</span>
                    <span :class="{ warn: totalPending }"><b>{{ totalPending }}</b> por entregar</span>
                </div>
            </section>
            <p v-if="!classes.length" class="empty">Aún no estás inscrito en un grupo con materias.</p>
            <article v-for="c in classes" :key="c.id" class="cc">
                <div v-ripple class="cc__h" :style="{ '--c': color(c.id) }" @click="openClass(c.id)">
                    <b>{{ c.subject }}</b>
                    <span>{{ c.group }}<template v-if="c.level"> · {{ c.level }}</template></span>
                    <small>{{ c.teacher || 'Sin docente' }}</small>
                    <i class="cc__d1" /><i class="cc__d2" />
                </div>
                <div class="cc__tasks">
                    <button v-for="u in c.upcoming" :key="u.id" v-ripple type="button" class="cc__t" :class="{ late: u.overdue }" @click="openTask(u.id)">
                        <span class="cc__ti"><component :is="ICON[u.type] ?? FileTextOutlined" /></span>
                        <span class="cc__tt"><small>{{ u.due }}</small><b>{{ u.title }}</b></span>
                    </button>
                    <button v-if="c.pending > c.upcoming.length" v-ripple type="button" class="cc__more" @click="openClass(c.id)">y {{ c.pending - c.upcoming.length }} más por entregar</button>
                    <p v-if="!c.upcoming.length" class="cc__ok"><CheckCircleFilled /> Sin trabajo pendiente</p>
                </div>
            </article>
        </div>
    </MobileLayout>

    <!-- ================= Una clase ================= -->
    <MobileLayout v-else :title="current.subject" :subtitle="current.group" :back="route('app.clases')" :tint="color(current.id)">
        <!-- Novedades -->
        <div v-if="tab === 'novedades'" class="pad">
            <div class="bn" :style="{ '--c': color(current.id) }">
                <b>{{ current.subject }}</b>
                <span>{{ current.group }}<template v-if="current.level"> · {{ current.level }}</template></span>
                <small>{{ current.teacher }}</small>
                <i class="cc__d1" /><i class="cc__d2" />
            </div>

            <div v-if="upcoming.length" class="up">
                <b>Próximas entregas</b>
                <button v-for="a in upcoming" :key="a.id" v-ripple type="button" class="up__i" @click="openTask(a.id)">
                    <small>{{ dueLabel(a.due_at) }}</small><span>{{ a.title }}</span>
                </button>
            </div>

            <p v-if="!posts.length" class="empty"><NotificationOutlined /> Tu docente aún no ha publicado avisos ni material.</p>
            <article v-for="p in posts" :key="p.id" class="pc">
                <header class="pc__h">
                    <span class="av" :style="{ background: color(current.id) }">{{ p.initials }}</span>
                    <span class="pc__w"><b>{{ p.author }}</b><small>{{ p.at }}</small></span>
                    <PushpinFilled v-if="p.pinned" class="pc__pin" />
                </header>
                <h4 v-if="p.title" class="pc__t"><ReadOutlined v-if="p.type === 'material'" /> {{ p.title }}</h4>
                <p v-if="p.body" class="pc__b" :class="{ clamp: !openPost[p.id] && p.body.length > 220 }" @click="openPost[p.id] = true">{{ p.body }}</p>
                <div v-if="p.files?.length || p.links?.length" class="pc__att">
                    <a v-for="f in p.files" :key="f.url" v-ripple :href="f.url" target="_blank" rel="noopener" class="chip"><PaperClipOutlined /> {{ f.name }}</a>
                    <a v-for="l in p.links" :key="l.url" v-ripple :href="l.url" target="_blank" rel="noopener" class="chip">
                        <PlayCircleFilled v-if="l.youtube" style="color: #c5221f" /><LinkOutlined v-else /> {{ l.title }}
                    </a>
                </div>
                <footer v-if="p.comments?.length" class="pc__f"><TeamOutlined /> {{ p.comments.length }} comentario{{ p.comments.length === 1 ? '' : 's' }} de la clase</footer>
            </article>
        </div>

        <!-- Trabajo de clase -->
        <div v-else-if="tab === 'trabajo'" class="pad0">
            <p v-if="!items.length" class="empty"><SolutionOutlined /> Tu docente aún no ha asignado trabajo.</p>
            <section v-for="g in groups" :key="g.id" class="tp">
                <button v-ripple type="button" class="tp__h" :style="{ color: color(current.id) }" @click="closed[g.id] = !closed[g.id]">
                    <span>{{ g.name }}</span><component :is="closed[g.id] ? DownOutlined : UpOutlined" />
                </button>
                <template v-if="!closed[g.id]">
                    <button v-for="a in g.items" :key="a.id" v-ripple type="button" class="li" @click="openTask(a.id)">
                        <span class="li__ic" :style="{ background: color(current.id) }"><component :is="ICON[a.type] ?? FileTextOutlined" /></span>
                        <span class="li__t"><b>{{ a.title }}</b><small :style="{ color: st(a).c }">{{ st(a).t }}</small></span>
                    </button>
                </template>
            </section>
        </div>

        <!-- Personas -->
        <div v-else class="pad0">
            <section class="pp">
                <h3 :style="{ color: color(current.id), borderColor: color(current.id) }">Profesores</h3>
                <div class="pp__r"><span class="av lg" :style="{ background: color(current.id) }">{{ initials(people?.teacher || 'D') }}</span><b>{{ people?.teacher || 'Sin docente' }}</b>
                    <button v-if="people?.teacher_user_id" type="button" class="pp__msg" :style="{ color: color(current.id) }" @click="router.visit(route('app.mensajes', { para: people.teacher_user_id }))">Mensaje</button></div>
            </section>
            <section class="pp">
                <h3 :style="{ color: color(current.id), borderColor: color(current.id) }">Compañeros de clase <small>{{ people?.classmates?.length ?? 0 }} alumnos</small></h3>
                <div v-for="s in people?.classmates ?? []" :key="s.id" class="pp__r">
                    <span class="av lg"><img v-if="s.photo_url" :src="s.photo_url" alt="" /><template v-else>{{ initials(s.name) }}</template></span>
                    <b>{{ s.name }}</b>
                </div>
            </section>
        </div>

        <template #bottom>
            <nav class="cnav">
                <button v-for="t in TABS" :key="t.k" type="button" class="cnav__i" :class="{ on: tab === t.k }" @click="tab = t.k">
                    <span v-ripple class="cnav__pill"><component :is="t.icon" /></span>
                    <span class="cnav__l">{{ t.l }}</span>
                </button>
            </nav>
        </template>
    </MobileLayout>
</template>

<style scoped>
.hero { position: relative; overflow: hidden; border-radius: 26px; padding: 18px 18px 16px; color: #fff; background: var(--m-hero); box-shadow: var(--m-shadow-lg); }
.hero::before { content: ''; position: absolute; width: 220px; height: 220px; border-radius: 50%; right: -70px; top: -110px; background: radial-gradient(circle, rgba(255, 255, 255, .22), rgba(255, 255, 255, 0) 70%); }
.hero::after { content: ''; position: absolute; width: 120px; height: 120px; border-radius: 50%; right: 40px; bottom: -70px; background: rgba(243, 146, 0, .35); filter: blur(6px); }
.hero__date { position: relative; z-index: 1; display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 600; padding: 4px 11px; border-radius: 99px; background: rgba(255, 255, 255, .18); backdrop-filter: blur(4px); }
.hero h1 { position: relative; z-index: 1; margin: 12px 0 14px; font-size: 25px; font-weight: 800; letter-spacing: -.02em; color: #fff; line-height: 1.2; }
.hero__chips { display: flex; flex-wrap: wrap; gap: 6px; position: relative; z-index: 1; }
.hero__chips span { background: rgba(255, 255, 255, .95); color: #0b3f6e; border-radius: 99px; padding: 5px 12px; font-size: 12.5px; font-weight: 500; }
.hero__chips span.warn { background: #f39200; color: #fff; }
.hero__chips b { font-weight: 800; }
.hm { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 16px; }
.pad { padding: 12px 16px 28px; display: flex; flex-direction: column; gap: 14px; }
.pad0 { padding: 4px 0 28px; }
.empty { margin: 30px 16px; padding: 26px 18px; text-align: center; color: var(--m-on-var); font-size: 14px; display: flex; flex-direction: column; align-items: center; gap: 10px;
    background: var(--m-surface); border-radius: 22px; box-shadow: var(--m-shadow); }
.empty .anticon { font-size: 26px; color: var(--m-primary); width: 56px; height: 56px; border-radius: 18px; display: grid; place-items: center; background: var(--m-primary-c); }

.cc { background: var(--m-surface); border-radius: 22px; overflow: hidden; box-shadow: var(--m-shadow); }
.cc__h, .bn { position: relative; overflow: hidden; color: #fff; padding: 16px 16px 14px; display: flex; flex-direction: column; min-height: 116px; cursor: pointer;
    background: linear-gradient(135deg, var(--c) 0%, color-mix(in srgb, var(--c) 70%, #0b1f3a) 100%); }
.cc__h b, .bn b { position: relative; z-index: 1; font-size: 21px; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; margin-right: 30px; }
.cc__h span, .bn span { position: relative; z-index: 1; font-size: 13.5px; font-weight: 500; opacity: .95; margin-top: 2px; }
.cc__h small, .bn small { position: relative; z-index: 1; margin-top: auto; padding-top: 12px; font-size: 12.5px; font-weight: 600; opacity: .95; display: inline-flex; align-items: center; gap: 6px; }
.cc__h small::before, .bn small::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #fff; opacity: .8; }
.cc__d1, .cc__d2 { position: absolute; border-radius: 50%; pointer-events: none; }
.cc__d1 { width: 170px; height: 170px; right: -55px; top: -80px; background: rgba(255, 255, 255, .16); }
.cc__d2 { width: 90px; height: 90px; right: 64px; bottom: -58px; background: rgba(255, 255, 255, .1); border: 2px solid rgba(255, 255, 255, .18); }
.cc__tasks { display: flex; flex-direction: column; padding: 6px 0; }
.cc__t { display: flex; align-items: center; gap: 12px; padding: 9px 16px; border: 0; background: none; text-align: left; font-family: inherit; cursor: pointer; color: var(--m-on); }
.cc__ti { width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; background: var(--m-primary-c); color: var(--m-primary); flex: none; }
.cc__tt { min-width: 0; display: flex; flex-direction: column; }
.cc__tt small { font-size: 11.5px; font-weight: 600; color: var(--m-on-var); text-transform: uppercase; letter-spacing: .03em; }
.cc__tt b { font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cc__t.late small { color: var(--m-error); }
.cc__t.late .cc__ti { background: #fde4e4; color: var(--m-error); }
.cc__more { border: 0; background: none; text-align: left; padding: 6px 16px 10px 64px; font-family: inherit; font-size: 13px; color: var(--m-primary); font-weight: 700; cursor: pointer; }
.cc__ok { margin: 0; padding: 12px 16px; font-size: 13px; font-weight: 600; color: var(--m-success); display: flex; gap: 8px; align-items: center; }

.bn { border-radius: 22px; cursor: default; min-height: 132px; box-shadow: var(--m-shadow-lg); }
.up { background: var(--m-surface); border-radius: 20px; padding: 14px 16px 8px; display: flex; flex-direction: column; box-shadow: var(--m-shadow); border-left: 4px solid var(--m-accent); }
.up > b { font-size: 14px; font-weight: 800; margin-bottom: 4px; color: #b35f00; }
.up__i { display: flex; flex-direction: column; align-items: flex-start; border: 0; background: none; padding: 8px 8px; margin: 0 -8px; border-radius: 12px; font-family: inherit; cursor: pointer; text-align: left; }
.up__i small { font-size: 11.5px; font-weight: 600; color: var(--m-on-var); }
.up__i span { font-size: 14px; font-weight: 600; color: var(--m-on); }

.pc { background: var(--m-surface); border-radius: 20px; padding: 14px 16px; display: flex; flex-direction: column; gap: 10px; box-shadow: var(--m-shadow); }
.pc__h { display: flex; align-items: center; gap: 12px; }
.av { width: 40px; height: 40px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; color: #fff; font-size: 13.5px; font-weight: 700; flex: none;
    background: linear-gradient(135deg, #7c4ddb, #1d7fc9); }
.av img { width: 100%; height: 100%; object-fit: cover; }
.av.lg { width: 42px; height: 42px; }
.pc__w { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.pc__w b { font-size: 14px; font-weight: 700; }
.pc__w small { font-size: 12px; color: var(--m-on-var); }
.pc__pin { color: #f39200; }
.pc__t { margin: 0; font-size: 16px; font-weight: 800; letter-spacing: -.01em; display: flex; gap: 8px; align-items: center; }
.pc__b { margin: 0; font-size: 14px; line-height: 1.6; color: #2a3a4f; white-space: pre-wrap; }
.pc__b.clamp { display: -webkit-box; -webkit-line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden; }
.pc__att { display: flex; flex-wrap: wrap; gap: 8px; }
.chip { display: inline-flex; gap: 8px; align-items: center; max-width: 100%; height: 34px; padding: 0 12px; border-radius: 10px; font-size: 13px; background: var(--m-surface-2);
    font-weight: 600; color: var(--m-primary-d); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pc__f { border-top: 1px solid var(--m-outline-var); margin: 0 -16px; padding: 10px 16px 0; font-size: 12.5px; font-weight: 600; color: var(--m-on-var); display: flex; gap: 8px; align-items: center; }

.tp { margin: 12px 16px 0; background: var(--m-surface); border-radius: 20px; box-shadow: var(--m-shadow); overflow: hidden; }
.tp__h { width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 16px 16px 10px; border: 0; background: none; font-family: inherit; font-size: 17px;
    font-weight: 800; letter-spacing: -.01em; cursor: pointer; text-align: left; }
.tp__h .anticon { font-size: 13px; }
.li { width: 100%; display: flex; align-items: center; gap: 14px; padding: 10px 16px; border: 0; border-top: 1px solid #eef2f7; background: none; text-align: left; font-family: inherit; cursor: pointer; color: var(--m-on); }
.li__ic { width: 40px; height: 40px; border-radius: 13px; display: grid; place-items: center; color: #fff; font-size: 17px; flex: none; box-shadow: 0 6px 12px -8px rgba(0, 0, 0, .5); }
.li__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.li__t b { font-size: 14.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.li__t small { font-size: 12.5px; font-weight: 600; }

.pp { margin: 12px 16px 0; padding: 4px 0 10px; background: var(--m-surface); border-radius: 20px; box-shadow: var(--m-shadow); }
.pp h3 { margin: 10px 16px 6px; padding-bottom: 10px; border-bottom: 2px solid; font-size: 17px; font-weight: 800; display: flex; align-items: baseline; justify-content: space-between; }
.pp h3 small { font-size: 12.5px; font-weight: 600; color: var(--m-on-var); }
.pp__r { display: flex; align-items: center; gap: 14px; padding: 8px 16px; }
.pp__r b { font-size: 14.5px; font-weight: 600; }

.cnav { flex: none; display: flex; height: 76px; padding: 6px 6px env(safe-area-inset-bottom); background: var(--m-surface); border-radius: 24px 24px 0 0;
    box-shadow: 0 -1px 0 var(--m-outline-var), 0 -10px 30px -18px rgba(15, 31, 51, .35); }
.cnav__i { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; border: 0; background: none; font-family: inherit; color: #8a97a8; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.cnav__pill { width: 56px; height: 32px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; transition: background .2s, color .2s; }
.cnav__i.on .cnav__pill { background: var(--m-primary-c); color: var(--m-primary); }
.cnav__l { font-size: 11.5px; font-weight: 600; }
.cnav__i.on .cnav__l { color: var(--m-primary); font-weight: 800; }
.pp__msg { margin-left: auto; border: 1.5px solid currentColor; background: #fff; border-radius: 99px; padding: 5px 14px; font: inherit; font-size: 13px; font-weight: 700; }
</style>
