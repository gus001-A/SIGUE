<script setup>
/**
 * App del docente · Hoy: saludo, clases del día con pase de lista (solo desde la hora de inicio)
 * y trabajos por revisar.
 */
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    ClockCircleOutlined, CheckCircleFilled, EnvironmentOutlined, FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, InboxOutlined, CalendarOutlined, RightOutlined,
} from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple } from '@/lib/ripple';

const props = defineProps({
    teacher: String, classes: Array, today: Array, toGrade: Array, pendingSubmissions: Number, followUps: Array, hasTeacher: Boolean,
    toReview: { type: Array, default: () => [] },
});
const page = usePage();
const h = new Date().getHours();
const hello = h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches';
const dl = new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());
const dateLabel = dl.charAt(0).toUpperCase() + dl.slice(1);
const pendingList = computed(() => props.today.filter((t) => !t.taken && t.state !== 'upcoming').length);
const ICON = { tarea: FileTextOutlined, proyecto: ProjectOutlined, actividad: ExperimentOutlined, examen: FormOutlined };
const lista = (t) => router.visit(route('app.docente.lista', { class: t.class_id, session: t.session }));
</script>

<template>
    <MobileLayout title="Hoy">
        <div class="pg">
            <section class="hero">
                <span class="hero__date"><CalendarOutlined /> {{ dateLabel }}</span>
                <h1>{{ hello }}, {{ page.props.auth.user.first_name }}</h1>
                <div class="hero__chips">
                    <span><b>{{ today.length }}</b> clase(s)</span>
                    <span :class="{ warn: pendingList }"><b>{{ pendingList }}</b> lista(s) por pasar</span>
                    <span><b>{{ pendingSubmissions }}</b> por revisar</span>
                </div>
            </section>

            <h2 class="sec">Clases de hoy</h2>
            <p v-if="!today.length" class="empty"><CalendarOutlined /> No tienes clases hoy.</p>
            <article v-for="t in today" :key="t.class_id + '-' + t.session" class="cl" :class="t.state">
                <div class="cl__time"><b>{{ t.starts_at }}</b><small>{{ t.ends_at }}</small></div>
                <div class="cl__body">
                    <b>{{ t.subject }}</b>
                    <small>{{ t.group }}<template v-if="t.room"> · <EnvironmentOutlined /> {{ t.room }}</template></small>
                    <div class="cl__act">
                        <span v-if="t.state === 'now'" class="tag now">En curso</span>
                        <button v-if="t.taken" v-ripple type="button" class="btn tonal ok" @click="lista(t)"><CheckCircleFilled /> Lista tomada</button>
                        <span v-else-if="t.state === 'upcoming'" class="btn wait"><ClockCircleOutlined /> Lista a las {{ t.starts_at }}</span>
                        <button v-else v-ripple type="button" class="btn fill" :class="{ late: t.state === 'past' }" @click="lista(t)">Pasar lista</button>
                    </div>
                </div>
            </article>

            <h2 class="sec">Por revisar <small v-if="pendingSubmissions">{{ pendingSubmissions }}</small></h2>
            <p v-if="!toReview.length" class="empty"><InboxOutlined /> Todo revisado. ¡Buen trabajo!</p>
            <div v-else class="card">
                <button v-for="r in toReview" :key="r.id" v-ripple type="button" class="li" @click="router.visit(route('app.docente.actividad', r.id))">
                    <span class="li__ic"><component :is="ICON[r.type] ?? FileTextOutlined" /></span>
                    <span class="li__t"><b>{{ r.title }}</b><small>{{ r.subject }} · {{ r.group }}</small></span>
                    <span class="li__n">{{ r.count }}</span><RightOutlined class="li__go" />
                </button>
            </div>
        </div>
    </MobileLayout>
</template>

<style scoped>
.pg { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 12px; }
.hero { position: relative; overflow: hidden; border-radius: 26px; padding: 18px 18px 16px; color: #fff; background: var(--m-hero); box-shadow: var(--m-shadow-lg); }
.hero::before { content: ''; position: absolute; width: 220px; height: 220px; border-radius: 50%; right: -70px; top: -110px; background: radial-gradient(circle, rgba(255, 255, 255, .22), rgba(255, 255, 255, 0) 70%); }
.hero::after { content: ''; position: absolute; width: 120px; height: 120px; border-radius: 50%; right: 40px; bottom: -70px; background: rgba(124, 77, 219, .45); filter: blur(6px); }
.hero__date { position: relative; z-index: 1; display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 600; padding: 4px 11px; border-radius: 99px; background: rgba(255, 255, 255, .18); }
.hero h1 { position: relative; z-index: 1; margin: 12px 0 14px; font-size: 25px; font-weight: 800; letter-spacing: -.02em; color: #fff; line-height: 1.2; }
.hero__chips { display: flex; flex-wrap: wrap; gap: 6px; position: relative; z-index: 1; }
.hero__chips span { background: rgba(255, 255, 255, .95); color: #0b3f6e; border-radius: 99px; padding: 5px 12px; font-size: 12.5px; font-weight: 500; }
.hero__chips span.warn { background: #f39200; color: #fff; }
.hero__chips b { font-weight: 800; }
.sec { margin: 12px 4px 0; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--m-on-var); display: flex; align-items: center; gap: 8px; }
.sec small { font-size: 11px; background: #7c4ddb; color: #fff; padding: 2px 9px; border-radius: 99px; letter-spacing: 0; }
.empty { margin: 0; padding: 22px; text-align: center; color: var(--m-on-var); background: var(--m-surface); border-radius: 20px; box-shadow: var(--m-shadow); font-size: 13.5px; font-weight: 500;
    display: flex; gap: 8px; justify-content: center; align-items: center; }
.empty .anticon { color: var(--m-success); font-size: 18px; }

.cl { position: relative; display: flex; gap: 14px; padding: 14px 16px; border-radius: 20px; background: var(--m-surface); box-shadow: var(--m-shadow); overflow: hidden; }
.cl::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--m-outline-var); }
.cl.now { background: linear-gradient(90deg, #eef6ff, #fff 70%); box-shadow: 0 0 0 2px #1d7fc9, 0 14px 26px -16px rgba(29, 127, 201, .8); }
.cl.now::before { background: #1d7fc9; }
.cl.past::before { background: #f39200; }
.cl.upcoming { opacity: .92; }
.cl__time { width: 46px; flex: none; display: flex; flex-direction: column; line-height: 1.25; padding-top: 2px; }
.cl__time b { font-size: 15px; font-weight: 800; }
.cl__time small { font-size: 11.5px; font-weight: 600; color: var(--m-on-var); }
.cl__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.cl__body > b { font-size: 15.5px; font-weight: 800; }
.cl__body > small { font-size: 12.5px; font-weight: 500; color: var(--m-on-var); }
.cl__act { display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.tag.now { font-size: 11px; font-weight: 800; color: #fff; background: #1d7fc9; padding: 4px 10px; border-radius: 99px; }
.btn { height: 38px; padding: 0 16px; border-radius: 12px; border: 0; font-family: inherit; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
.btn.fill { background: var(--m-hero); color: #fff; box-shadow: 0 10px 18px -12px rgba(29, 127, 201, .95); }
.btn.fill.late { background: linear-gradient(135deg, #f39200, #e8533b); box-shadow: 0 10px 18px -12px rgba(243, 146, 0, .95); }
.btn.tonal.ok { background: #ddf3e5; color: #1f8a4c; }
.btn.wait { background: var(--m-surface-2); color: var(--m-on-var); cursor: default; }

.card { background: var(--m-surface); border-radius: 20px; overflow: hidden; box-shadow: var(--m-shadow); }
.li { width: 100%; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border: 0; border-top: 1px solid #eef2f7; background: none; text-align: left; font-family: inherit; cursor: pointer; color: var(--m-on); }
.li:first-child { border-top: 0; }
.li__ic { width: 40px; height: 40px; border-radius: 13px; display: grid; place-items: center; background: linear-gradient(135deg, #7c4ddb, #a77bf0); color: #fff; flex: none; box-shadow: 0 6px 12px -8px rgba(124, 77, 219, .9); }
.li__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.li__t b { font-size: 14px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.li__t small { font-size: 12px; font-weight: 500; color: var(--m-on-var); }
.li__n { min-width: 26px; height: 26px; padding: 0 8px; border-radius: 13px; background: #f39200; color: #fff; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
.li__go { color: var(--m-on-var); font-size: 11px; }
</style>
