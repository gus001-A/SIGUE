<script setup>
/**
 * Barra de navegación del sitio público (landing y pantallas de acceso).
 * Opciones centradas con subrayado animado; en la landing resalta la sección visible.
 */
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { LoginOutlined, MenuOutlined, CloseOutlined, HomeOutlined } from '@ant-design/icons-vue';
import { urlApp } from '@/utils/urlApp';

/** enInicio: estamos en la landing (los enlaces son anclas de la misma página). */
const props = defineProps({ enInicio: { type: Boolean, default: false } });

const href = (id) => (props.enInicio ? `#${id}` : `${route('home')}#${id}`);
const menu = ref(false);
const conSombra = ref(false);
const activo = ref(null);

const alScroll = () => (conSombra.value = window.scrollY > 8);
let observador;
onMounted(() => {
    alScroll();
    window.addEventListener('scroll', alScroll, { passive: true });
    if (!props.enInicio || !('IntersectionObserver' in window)) return;
    // Sección visible → opción resaltada
    observador = new IntersectionObserver((entradas) => {
        entradas.forEach((e) => { if (e.isIntersecting) activo.value = e.target.id; });
    }, { rootMargin: '-45% 0px -50% 0px' });
    ENLACES.forEach((e) => { const el = document.getElementById(e.id); if (el) observador.observe(el); });
    const portada = document.getElementById('inicio-portada');
    if (portada) observador.observe(portada);
});
onBeforeUnmount(() => { window.removeEventListener('scroll', alScroll); observador?.disconnect(); });
</script>

<script>
import { AppstoreOutlined, TeamOutlined, MobileOutlined, NodeIndexOutlined } from '@ant-design/icons-vue';

/** Secciones de la landing (también las usa su pie de página). */
export const ENLACES = [
    { id: 'funciones', label: 'Funciones', icon: AppstoreOutlined, color: '#1d7fc9' },
    { id: 'perfiles', label: 'Perfiles', icon: TeamOutlined, color: '#7c4ddb' },
    { id: 'app-movil', label: 'App móvil', icon: MobileOutlined, color: '#14a39a' },
    { id: 'como-funciona', label: 'Cómo funciona', icon: NodeIndexOutlined, color: '#f39200' },
];
</script>

<template>
    <header class="sn" :class="{ 'con-sombra': conSombra, abierto: menu }">
        <span class="sn-franja" aria-hidden="true"></span>
        <div class="sn-in">
            <component :is="enInicio ? 'a' : Link" :href="enInicio ? '#inicio' : route('home')" class="sn-logo" aria-label="SIGUE, ir al inicio">
                <img :src="urlApp('/images/logo-sigue.png')" alt="SIGUE" />
            </component>

            <nav class="sn-nav" aria-label="Secciones">
                <a v-for="(e, i) in ENLACES" :key="e.id" :href="href(e.id)" class="sn-link"
                    :class="{ on: activo === e.id }" :style="{ '--c': e.color, '--i': i }" @click="menu = false">
                    <component :is="e.icon" class="sn-link__ic" />
                    <span>{{ e.label }}</span>
                </a>
            </nav>

            <div class="sn-acc">
                <Link v-if="enInicio" :href="route('login')" class="sn-btn"><LoginOutlined /> <span class="sn-btn__txt">Ingresar a la plataforma</span></Link>
                <Link v-else :href="route('home')" class="sn-btn sn-btn--ghost"><HomeOutlined /> <span class="sn-btn__txt">Conoce SIGUE</span></Link>
                <button type="button" class="sn-menu" :aria-expanded="menu" aria-label="Menú" @click="menu = !menu">
                    <CloseOutlined v-if="menu" /><MenuOutlined v-else />
                </button>
            </div>
        </div>
    </header>
</template>

<style scoped>
.sn {
    --navy: #0b2f55; --texto: #43546b; --linea: #e3e9f1;
    position: sticky; top: 0; z-index: 40; background: rgba(255, 255, 255, .9); backdrop-filter: saturate(170%) blur(10px);
    border-bottom: 1px solid transparent; transition: border-color .25s, box-shadow .25s, background .25s;
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; animation: sn-baja .55s cubic-bezier(.16, 1, .3, 1);
}
@keyframes sn-baja { from { transform: translateY(-100%); opacity: 0; } to { transform: none; opacity: 1; } }
.sn.con-sombra { background: rgba(255, 255, 255, .97); border-bottom-color: var(--linea); box-shadow: 0 10px 30px -22px rgba(11, 47, 85, .45); }
.sn-franja { display: block; height: 4px; background: linear-gradient(90deg, #e53935, #f39200, #f6c21b, #2e9b43, #14a39a, #1d7fc9, #7c4ddb, #e53935); background-size: 200% 100%; animation: sn-franja 12s linear infinite; }
@keyframes sn-franja { to { background-position: -200% 0; } }
.sn-in { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 20px; max-width: 1200px; height: 74px; margin: 0 auto; padding: 0 24px; }
.sn-logo { justify-self: start; display: block; transition: transform .2s; }
.sn-logo:hover { transform: scale(1.03); }
.sn-logo img { display: block; height: 48px; width: auto; }

/* Opciones centradas */
.sn-nav { display: flex; align-items: center; gap: 4px; justify-self: center; }
.sn-link {
    position: relative; display: inline-flex; align-items: center; gap: 7px; padding: 10px 14px; border-radius: 10px;
    font-size: 14.5px; font-weight: 600; color: var(--texto); text-decoration: none;
    opacity: 0; animation: sn-op .5s cubic-bezier(.16, 1, .3, 1) forwards; animation-delay: calc(.15s + var(--i) * .07s);
    transition: color .2s, background .2s;
}
@keyframes sn-op { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: none; } }
.sn-link__ic { font-size: 15px; color: var(--c); opacity: .75; transition: transform .25s cubic-bezier(.34, 1.56, .64, 1), opacity .2s; }
.sn-link::after {
    content: ''; position: absolute; left: 14px; right: 14px; bottom: 4px; height: 2.5px; border-radius: 3px; background: var(--c);
    transform: scaleX(0); transform-origin: left; transition: transform .3s cubic-bezier(.16, 1, .3, 1);
}
.sn-link:hover { color: var(--navy); background: color-mix(in srgb, var(--c) 8%, transparent); }
.sn-link:hover .sn-link__ic { transform: translateY(-2px) rotate(-8deg) scale(1.12); opacity: 1; }
.sn-link:hover::after, .sn-link.on::after { transform: scaleX(1); }
.sn-link.on { color: var(--navy); }
.sn-link.on .sn-link__ic { opacity: 1; }

/* Acciones */
.sn-acc { justify-self: end; display: flex; align-items: center; gap: 8px; }
.sn-btn {
    position: relative; display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 18px; border-radius: 10px; overflow: hidden;
    font-size: 14px; font-weight: 700; color: #fff; text-decoration: none; white-space: nowrap;
    background: linear-gradient(135deg, #1d7fc9, #0f5a99 60%, #0b2f55); box-shadow: 0 10px 22px -12px rgba(15, 90, 153, .8);
    transition: transform .2s, box-shadow .2s;
}
.sn-btn::before { content: ''; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .35) 50%, transparent 70%); transform: translateX(-120%); transition: transform .6s; }
.sn-btn:hover { color: #fff; transform: translateY(-1px); box-shadow: 0 14px 26px -12px rgba(15, 90, 153, .9); }
.sn-btn:hover::before { transform: translateX(120%); }
.sn-btn--ghost { color: var(--navy); background: #fff; border: 1px solid var(--linea); box-shadow: none; }
.sn-btn--ghost:hover { color: var(--navy); background: #f4f7fb; box-shadow: none; }
.sn-menu { display: none; width: 42px; height: 42px; border-radius: 10px; border: 1px solid var(--linea); background: #fff; color: var(--navy); font-size: 18px; cursor: pointer; }
.sn a:focus-visible, .sn button:focus-visible { outline: 3px solid rgba(29, 127, 201, .35); outline-offset: 2px; }

@media (max-width: 1080px) { .sn-btn__txt { display: none; } .sn-btn { width: 42px; padding: 0; justify-content: center; } }
@media (max-width: 900px) {
    .sn-in { grid-template-columns: 1fr auto; height: 66px; }
    .sn-menu { display: grid; place-items: center; }
    .sn-nav {
        position: absolute; top: 70px; left: 0; right: 0; justify-self: stretch; flex-direction: column; align-items: stretch; gap: 2px; padding: 10px 16px 16px;
        background: #fff; border-bottom: 1px solid var(--linea); box-shadow: 0 18px 30px -20px rgba(11, 47, 85, .35);
        visibility: hidden; opacity: 0; transform: translateY(-8px); transition: opacity .2s, transform .25s, visibility .25s;
    }
    .sn.abierto .sn-nav { visibility: visible; opacity: 1; transform: none; }
    .sn-link { padding: 13px 12px; animation: none; opacity: 1; }
    .sn-link::after { left: 12px; right: auto; width: 26px; bottom: 6px; }
    .sn-logo img { height: 40px; }
}
@media (prefers-reduced-motion: reduce) {
    .sn, .sn-link, .sn-franja { animation: none; opacity: 1; }
}
</style>
