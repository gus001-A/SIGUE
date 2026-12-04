<script setup>
/**
 * Layout de la app del alumno con aspecto de app nativa (Material 3, como Flutter / Google Classroom):
 *  - Barra superior (top app bar) que se tiñe al hacer scroll, con regresar o logo y avatar.
 *  - Contenido con transición de entrada.
 *  - Barra de navegación inferior (NavigationBar) con indicador en píldora y contador de avisos.
 *  - En pantallas grandes se muestra dentro de un marco tipo teléfono.
 * Slots: default, actions (iconos de la barra), bottom (reemplaza la navegación), fab, sheet.
 */
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeftOutlined, ReadOutlined, CheckSquareOutlined, CalendarOutlined, BellOutlined, DesktopOutlined, HomeOutlined, SwapOutlined, CheckOutlined, UserOutlined, RightOutlined, TrophyOutlined, MessageOutlined } from '@ant-design/icons-vue';
import { ripple as vRipple, initials } from '@/lib/ripple';

const props = defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    back: { type: String, default: null },       // URL a la que regresa la flecha
    tint: { type: String, default: null },        // color de la barra (p. ej. el de la clase)
});
const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const unread = computed(() => page.props.counters?.notifications ?? 0);
const unreadMsgs = computed(() => page.props.counters?.messages ?? 0);
/** App del docente (rutas app.docente.*) o del alumno. */
const teacher = computed(() => !!route().current('app.docente.*') || (!!route().current('app.mensajes') && !!page.props.teacherApp));
const NAV = computed(() => (teacher.value
    ? [
        { route: 'app.docente.inicio', label: 'Hoy', icon: HomeOutlined, color: '#1d7fc9' },
        { route: 'app.docente.clases', label: 'Clases', icon: ReadOutlined, color: '#7c4ddb', also: ['app.docente.clase', 'app.docente.lista', 'app.docente.actividad', 'app.docente.evaluacion'] },
        { route: 'app.docente.avisos', label: 'Avisos', icon: BellOutlined, color: '#e8533b', badge: true },
        { route: 'app.mensajes', label: 'Mensajes', icon: MessageOutlined, color: '#12a4a0', msgs: true },
    ]
    : [
        { route: 'app.clases', label: 'Clases', icon: ReadOutlined, color: '#1d7fc9', also: ['app.tarea'] },
        { route: 'app.pendientes', label: 'Pendientes', icon: CheckSquareOutlined, color: '#f39200' },
        { route: 'app.calificaciones', label: 'Notas', icon: TrophyOutlined, color: '#7c4ddb', also: ['app.calificacion'] },
        { route: 'app.horario', label: 'Horario', icon: CalendarOutlined, color: '#2e9b43' },
        { route: 'app.avisos', label: 'Avisos', icon: BellOutlined, color: '#e8533b', badge: true },
    ]));
const isOn = (n) => route().current(n.route) || (n.also ?? []).some((r) => route().current(r));

const scrolled = ref(false);
const onScroll = (e) => (scrolled.value = e.target.scrollTop > 4);
const goBack = () => router.visit(props.back);

// ---- Tutor: ve la app de su hijo/a y puede cambiar entre sus hijos ----
const guardian = computed(() => !teacher.value && !!page.props.isGuardian);
const kid = computed(() => page.props.student ?? null);
const kids = computed(() => page.props.children ?? []);
const kidSheet = ref(false);
function pickKid(id) {
    kidSheet.value = false;
    if (id === kid.value?.id) return;
    // En una clase o tarea concreta se regresa a "Clases" (la del otro hijo es distinta)
    const stay = route().current('app.pendientes') || route().current('app.horario') || route().current('app.avisos') || route().current('app.perfil') || route().current('app.calificaciones') || route().current('app.mensajes');
    router.get(stay ? window.location.pathname : route('app.clases'), { alumno: id });
}
</script>

<template>
    <Head :title="title || 'SIGUE'" />
    <div class="mx">
        <div class="mx__side">
            <img :src="urlApp('/images/pwa/icon-192.png')" alt="" />
            <b>SIGUE · App {{ teacher ? 'del docente' : guardian ? 'para tutores' : 'del alumno' }}</b>
            <span>Instálala en tu celular desde el menú del navegador: “Agregar a la pantalla de inicio”.</span>
            <Link :href="route(teacher ? 'docente.inicio' : 'portal.inicio')" class="mx__web"><DesktopOutlined /> Ir a la versión web</Link>
        </div>
        <div class="ma">
            <header class="mbar" :class="{ scrolled, tinted: !!tint }" :style="tint ? { '--tint': tint } : null">
                <button v-if="back" v-ripple type="button" class="mbar__ib" aria-label="Regresar" @click="goBack"><ArrowLeftOutlined /></button>
                <img v-else :src="urlApp('/images/pwa/icon-192.png')" alt="" class="mbar__logo" />
                <div class="mbar__t">
                    <b>{{ title }}</b>
                    <small v-if="subtitle">{{ subtitle }}</small>
                </div>
                <slot name="actions" />
                <Link v-if="!back && !teacher && !route().current('app.mensajes')" v-ripple :href="route('app.mensajes')" class="mbar__msg" aria-label="Mensajes">
                    <MessageOutlined /><i v-if="unreadMsgs" class="mnav__badge">{{ unreadMsgs > 99 ? '99+' : unreadMsgs }}</i>
                </Link>
                <button v-if="!back && guardian" v-ripple type="button" class="mbar__av kid" :aria-label="`Viendo a ${kid?.first_name}`" @click="kidSheet = true">
                    <img v-if="kid?.photo_url" :src="kid.photo_url" alt="" /><template v-else>{{ initials(kid?.full_name) }}</template>
                </button>
                <Link v-else-if="!back" v-ripple :href="route(teacher ? 'app.docente.yo' : 'app.perfil')" class="mbar__av" aria-label="Mi perfil">
                    <img v-if="user.photo_url" :src="user.photo_url" alt="" /><template v-else>{{ initials(user.name) }}</template>
                </Link>
            </header>
            <!-- Tutor: a quién está viendo -->
            <button v-if="guardian && kid" v-ripple type="button" class="kidbar" @click="kidSheet = true">
                <UserOutlined /><span>Viendo a <b>{{ kid.first_name }}</b><template v-if="kid.group"> · {{ kid.group }}</template></span>
                <em v-if="kids.length > 1"><SwapOutlined /> Cambiar</em>
            </button>

            <main class="mbody" @scroll.passive="onScroll">
                <div class="mbody__in"><slot /></div>
            </main>

            <slot name="fab" />
            <slot name="sheet" />

            <!-- Hoja para elegir hijo/a (tutores) -->
            <template v-if="guardian">
                <div v-if="kidSheet" class="ks__scrim" @click="kidSheet = false" />
                <section v-if="kidSheet" class="ks">
                    <i class="ks__grab" />
                    <h3>¿A quién quieres ver?</h3>
                    <button v-for="c in kids" :key="c.id" v-ripple type="button" class="ks__i" :class="{ on: c.id === kid?.id }" @click="pickKid(c.id)">
                        <span class="ks__av"><img v-if="c.photo_url" :src="c.photo_url" alt="" /><template v-else>{{ initials(c.name) }}</template></span>
                        <span class="ks__t"><b>{{ c.name }}</b><small>{{ c.group || 'Sin grupo' }}</small></span>
                        <CheckOutlined v-if="c.id === kid?.id" class="ks__ck" />
                    </button>
                    <Link v-ripple :href="route('app.perfil')" class="ks__i link"><UserOutlined /><span class="ks__t"><b>Resumen, calificaciones y más</b></span><RightOutlined /></Link>
                    <p class="ks__note">Como tutor ves la información de tu hijo/a. Las tareas las entrega el alumno desde su propia cuenta.</p>
                </section>
            </template>

            <slot name="bottom">
                <nav class="mnav">
                    <Link v-for="n in NAV" :key="n.route" :href="route(n.route)" class="mnav__i" :class="{ on: isOn(n) }" :style="{ '--nc': n.color }">
                        <span v-ripple class="mnav__pill"><component :is="n.icon" /><i v-if="n.badge && unread" class="mnav__badge">{{ unread > 99 ? '99+' : unread }}</i><i v-if="n.msgs && unreadMsgs" class="mnav__badge">{{ unreadMsgs > 99 ? '99+' : unreadMsgs }}</i></span>
                        <span class="mnav__l">{{ n.label }}</span>
                    </Link>
                </nav>
            </slot>
        </div>
    </div>
</template>

<style>
/* Paleta SIGUE para la app (azul institucional + acentos de color) */
.mx { --m-primary: #1d7fc9; --m-primary-d: #0b3f6e; --m-on-primary: #fff; --m-primary-c: #dcecfb; --m-on-primary-c: #0b3f6e; --m-sec-c: #dcecfb; --m-surface: #fff;
    --m-surface-1: #f3f6fb; --m-surface-2: #eaf0f8; --m-surface-3: #dfe7f2; --m-on: #0f1f33; --m-on-var: #5b6b80; --m-outline: #8a97a8; --m-outline-var: #d5dde8;
    --m-error: #d93636; --m-success: #1f8a4c; --m-warn: #f39200; --m-accent: #f39200;
    --m-shadow: 0 1px 2px rgba(15, 31, 51, .06), 0 8px 24px -14px rgba(15, 31, 51, .28);
    --m-shadow-lg: 0 18px 40px -22px rgba(11, 63, 110, .55);
    --m-hero: linear-gradient(135deg, #0b3f6e 0%, #1d7fc9 55%, #19a7b8 100%);
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif; letter-spacing: -.005em; }
.mx a, .mx a:hover { text-decoration: none; }
.mx button { font-family: inherit; }
.m-ripple { position: relative; overflow: hidden; -webkit-tap-highlight-color: transparent; }
.m-ripple__wave { position: absolute; border-radius: 50%; background: currentColor; opacity: .14; transform: scale(0); animation: m-ripple .55s cubic-bezier(.2, 0, 0, 1) forwards; pointer-events: none; }
@keyframes m-ripple { to { transform: scale(1); opacity: 0; } }
@keyframes m-in { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
@keyframes m-up { from { transform: translateY(100%); } to { transform: none; } }
</style>

<style scoped>
.mx { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; gap: 56px; color: var(--m-on);
    background: radial-gradient(1200px 600px at 10% 0%, #dcecfb 0%, transparent 60%), radial-gradient(900px 500px at 100% 100%, #fde9cc 0%, transparent 55%), #eef3f9; }
.mx__side { display: none; }
.ma { position: relative; width: 100%; height: 100%; display: flex; flex-direction: column; background: var(--m-surface-1); overflow: hidden; }

.mbar { flex: none; display: flex; align-items: center; gap: 4px; height: 64px; padding: 0 10px 0 4px; padding-top: env(safe-area-inset-top); background: var(--m-surface-1);
    transition: background .2s, box-shadow .2s; z-index: 5; }
.mbar.scrolled { background: rgba(255, 255, 255, .92); backdrop-filter: blur(10px); box-shadow: 0 1px 0 var(--m-outline-var), 0 8px 18px -16px rgba(15, 31, 51, .5); }
.mbar.tinted { background: var(--tint); color: #fff; }
.mbar.tinted.scrolled { box-shadow: 0 6px 16px -8px rgba(0, 0, 0, .35); backdrop-filter: none; }
.mbar__msg { position: relative; width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center; font-size: 19px; color: #12a4a0; background: #e2f6f5; margin-right: 6px; flex: none; }
.mbar__msg .mnav__badge { top: -4px; right: -4px; left: auto; }
.mbar__ib { width: 42px; height: 42px; margin-left: 6px; border-radius: 14px; border: 0; background: none; display: grid; place-items: center; font-size: 18px; color: inherit; cursor: pointer; flex: none; }
.mbar:not(.tinted) .mbar__ib { background: var(--m-surface); box-shadow: var(--m-shadow); }
.mbar.tinted .mbar__ib { background: rgba(255, 255, 255, .2); }
.mbar__logo { width: 36px; height: 36px; margin: 0 8px 0 12px; border-radius: 11px; flex: none; box-shadow: 0 4px 10px -4px rgba(11, 63, 110, .45); }
.mbar__t { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.2; padding-left: 6px; }
.mbar__t b { font-size: 20px; font-weight: 800; letter-spacing: -.02em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mbar__t small { font-size: 12.5px; font-weight: 500; opacity: .8; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mbar__av { width: 38px; height: 38px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: linear-gradient(135deg, #7c4ddb, #e0457b); color: #fff;
    font-size: 13px; font-weight: 700; margin: 0 4px; flex: none; box-shadow: 0 0 0 2px #fff, 0 6px 14px -6px rgba(124, 77, 219, .7); }
.mbar__av img { width: 100%; height: 100%; object-fit: cover; }
.mbar__av.kid { border: 0; padding: 0; cursor: pointer; box-shadow: 0 0 0 2px var(--m-surface-1), 0 0 0 4px #f39200; background: #f39200; font-family: inherit; }
.kidbar { flex: none; display: flex; align-items: center; gap: 10px; margin: 0 14px 8px; padding: 10px 14px; border: 0; border-radius: 16px; background: linear-gradient(90deg, #fff4e0, #ffe8c2); color: #6b3d00;
    font-family: inherit; font-size: 13px; cursor: pointer; text-align: left; z-index: 4; box-shadow: var(--m-shadow); }
.kidbar > span:not(.anticon) { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.kidbar b { font-weight: 700; }
.kidbar em { font-style: normal; font-weight: 700; color: #b35f00; display: inline-flex; gap: 5px; align-items: center; }
.ks__scrim { position: absolute; inset: 0; z-index: 20; background: rgba(15, 31, 51, .4); }
.ks { position: absolute; left: 0; right: 0; bottom: 0; z-index: 21; background: var(--m-surface); border-radius: 28px 28px 0 0; padding: 10px 0 calc(16px + env(safe-area-inset-bottom));
    box-shadow: 0 -10px 30px rgba(15, 31, 51, .2); max-height: 80%; overflow-y: auto; animation: m-up .25s cubic-bezier(.2, 0, 0, 1); }
.ks__grab { display: block; width: 40px; height: 5px; border-radius: 3px; background: var(--m-outline-var); margin: 4px auto 14px; }
.ks h3 { margin: 0 20px 10px; font-size: 18px; font-weight: 800; }
.ks__i { width: 100%; display: flex; align-items: center; gap: 14px; padding: 10px 20px; border: 0; background: none; font-family: inherit; text-align: left; cursor: pointer; color: var(--m-on); }
.ks__i.on { background: var(--m-primary-c); }
.ks__i.link { border-top: 1px solid var(--m-outline-var); margin-top: 6px; padding-top: 14px; }
.ks__i.link > .anticon { font-size: 18px; color: var(--m-primary); }
.ks__av { width: 44px; height: 44px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: linear-gradient(135deg, #f39200, #e8533b); color: #fff; font-weight: 700; flex: none; }
.ks__av img { width: 100%; height: 100%; object-fit: cover; }
.ks__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.ks__t b { font-size: 15px; font-weight: 700; }
.ks__t small { font-size: 12.5px; color: var(--m-on-var); }
.ks__ck { color: var(--m-primary); }
.ks__note { margin: 10px 20px 0; font-size: 12.5px; color: var(--m-on-var); line-height: 1.5; }

.mbody { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
.mbody::-webkit-scrollbar { display: none; }
.mbody__in { animation: m-in .28s cubic-bezier(.2, 0, 0, 1); min-height: 100%; }

/* Navegación inferior: cada sección con su color */
.mnav { flex: none; display: flex; height: 76px; padding: 6px 6px env(safe-area-inset-bottom); background: var(--m-surface); z-index: 5;
    border-radius: 24px 24px 0 0; box-shadow: 0 -1px 0 var(--m-outline-var), 0 -10px 30px -18px rgba(15, 31, 51, .35); }
.mnav__i { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; color: #8a97a8; -webkit-tap-highlight-color: transparent; user-select: none; }
.mnav__pill { position: relative; width: 56px; height: 32px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; transition: background .2s, color .2s, transform .2s; overflow: visible !important; }
.mnav__i.on .mnav__pill { background: color-mix(in srgb, var(--nc) 14%, #fff); color: var(--nc); transform: translateY(-1px); }
.mnav__l { font-size: 11.5px; font-weight: 600; letter-spacing: .1px; }
.mnav__i.on .mnav__l { color: var(--nc); font-weight: 800; }
.mnav__badge { position: absolute; top: -3px; left: 34px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; background: #e8533b; color: #fff; font-size: 10.5px;
    font-style: normal; font-weight: 700; display: grid; place-items: center; line-height: 1; box-shadow: 0 0 0 2px #fff; }

/* Escritorio: la app en un marco tipo teléfono */
@media (min-width: 720px) {
    .ma { width: 412px; height: min(880px, calc(100dvh - 40px)); border-radius: 36px; box-shadow: 0 40px 90px -30px rgba(11, 31, 68, .55), 0 0 0 10px #0f1f33, 0 0 0 11px #34465c; }
    .mx__side { display: flex; flex-direction: column; gap: 12px; max-width: 280px; color: #3c4a5c; }
    .mx__side img { width: 60px; height: 60px; border-radius: 18px; box-shadow: var(--m-shadow-lg); }
    .mx__side b { font-size: 24px; font-weight: 800; letter-spacing: -.02em; color: #0f1f33; line-height: 1.2; }
    .mx__side span { font-size: 14px; line-height: 1.6; }
    .mx__web { align-self: flex-start; margin-top: 6px; display: inline-flex; gap: 8px; align-items: center; padding: 11px 20px; border-radius: 14px; background: var(--m-hero); color: #fff; font-weight: 700;
        box-shadow: var(--m-shadow-lg); }
}
@media (min-width: 720px) and (max-width: 900px) { .mx__side { display: none; } }
</style>
