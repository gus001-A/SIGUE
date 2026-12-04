<script setup>
import { rutaSinBase } from '@/utils/urlApp';
/** App del alumno · Avisos: notificaciones agrupadas por fecha; al tocar se marca como leída y abre lo relacionado. */
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { BellOutlined, CheckOutlined } from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple } from '@/lib/ripple';

const props = defineProps({ student: Object, children: Array, isGuardian: Boolean, items: { type: Array, default: () => [] } });
// Sirve para la app del alumno y la del docente (la navegación la decide el layout).
const list = ref(props.items.map((n) => ({ ...n })));
const groups = computed(() => {
    const m = new Map();
    for (const n of list.value) { const k = n.group || 'Anteriores'; if (!m.has(k)) m.set(k, []); m.get(k).push(n); }
    return [...m.entries()];
});
const unread = computed(() => list.value.filter((n) => !n.read).length);

/** Las ligas del portal web se abren en su pantalla equivalente de la app. */
function appUrl(url) {
    if (!url) return null;
    try {
        const u = new URL(url, location.origin);
        if (u.origin !== location.origin) return url;
        let m;
        const p = rutaSinBase(u.pathname);
        if ((m = p.match(/^\/portal\/tareas\/(\d+)/))) return route('app.tarea', m[1]);
        if (p.startsWith('/portal/tareas')) return route('app.pendientes');
        if (p.startsWith('/portal/clases')) return route('app.clases') + u.search;
        if (p.startsWith('/portal/horario')) return route('app.horario');
        if ((m = p.match(/^\/portal\/examenes\/(\d+)/))) return route('app.examen', m[1]);
        if ((m = p.match(/^\/portal\/calificaciones\/(\d+)/))) return route('app.calificacion', m[1]);
        if (p.startsWith('/portal/calificaciones')) return route('app.calificaciones');
        if (p.startsWith('/mensajes')) return route('app.mensajes') + u.search;
        if ((m = p.match(/^\/docente\/actividades\/(\d+)/))) return route('app.docente.actividad', m[1]);
        if ((m = p.match(/^\/docente\/clases\/(\d+)/))) return route('app.docente.clase', m[1]);
        if (p === '/docente' || p === '/docente/') return route('app.docente.inicio');
        return u.pathname + u.search;
    } catch { return url; }
}
async function open(n) {
    if (!n.read) { n.read = true; axios.post(route('notificaciones.leer', n.id), {}, { headers: { Accept: 'application/json' } }).catch(() => {}); }
    const to = appUrl(n.url);
    if (to) router.visit(to);
}
const readAll = () => router.post(route('notificaciones.leer-todas'), {}, { preserveScroll: true, onSuccess: () => list.value.forEach((n) => (n.read = true)) });
</script>

<template>
    <MobileLayout title="Avisos">
        <template #actions>
            <button v-if="unread" v-ripple type="button" class="ib" title="Marcar todo como leído" @click="readAll"><CheckOutlined /></button>
        </template>
        <div v-if="!list.length" class="empty"><BellOutlined /><b>No tienes avisos</b><span>Aquí verás tareas nuevas, calificaciones y comentarios.</span></div>
        <section v-for="[g, items] in groups" :key="g">
            <h3>{{ g }}</h3>
            <button v-for="n in items" :key="n.id" v-ripple type="button" class="nt" :class="{ unread: !n.read }" @click="open(n)">
                <span class="nt__ic" :style="{ '--c': n.color || '#1d7fc9' }"><BellOutlined /></span>
                <span class="nt__t"><b>{{ n.title }}</b><small v-if="n.message">{{ n.message }}</small><em>{{ n.date }}</em></span>
                <i v-if="!n.read" class="nt__dot" />
            </button>
        </section>
    </MobileLayout>
</template>

<style scoped>
.ib { width: 42px; height: 42px; border-radius: 14px; border: 0; background: var(--m-surface); box-shadow: var(--m-shadow); font-size: 17px; color: var(--m-primary); cursor: pointer; margin-right: 4px; }
.empty { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; margin: 24px 16px; padding: 44px 26px; color: var(--m-on-var);
    background: var(--m-surface); border-radius: 24px; box-shadow: var(--m-shadow); }
.empty .anticon { font-size: 28px; color: #e8533b; width: 64px; height: 64px; border-radius: 20px; display: grid; place-items: center; background: #fde7e2; margin-bottom: 4px; }
.empty b { font-size: 17px; font-weight: 800; color: var(--m-on); }
.empty span { font-size: 13.5px; line-height: 1.5; }
section { margin: 0 16px; }
h3 { margin: 18px 4px 8px; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--m-on-var); }
.nt { position: relative; width: 100%; display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; margin-bottom: 8px; border: 0; border-radius: 18px; background: var(--m-surface);
    box-shadow: var(--m-shadow); text-align: left; font-family: inherit; cursor: pointer; color: var(--m-on); overflow: hidden; }
.nt.unread { background: linear-gradient(90deg, #eef6ff, #fff 70%); }
.nt.unread::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--m-primary); }
.nt__ic { width: 40px; height: 40px; border-radius: 13px; display: grid; place-items: center; flex: none; color: #fff; font-size: 16px;
    background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 70%, #fff)); box-shadow: 0 6px 12px -8px var(--c); }
.nt__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.nt__t b { font-size: 14px; font-weight: 600; }
.nt.unread .nt__t b { font-weight: 800; }
.nt__t small { font-size: 13px; color: var(--m-on-var); line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.nt__t em { font-style: normal; font-size: 11.5px; font-weight: 600; color: #8a97a8; margin-top: 2px; }
.nt__dot { width: 9px; height: 9px; border-radius: 50%; background: #e8533b; margin-top: 6px; flex: none; box-shadow: 0 0 0 3px #fde7e2; }
</style>
