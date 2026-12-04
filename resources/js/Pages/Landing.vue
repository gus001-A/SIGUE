<script setup>
/** Página de presentación de SIGUE para visitantes (la raíz del sitio). Usa capturas reales del sistema. */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { urlApp } from '@/utils/urlApp';
import SitioNavbar, { ENLACES } from '@/Components/SitioNavbar.vue';
import {
    TeamOutlined, CheckSquareOutlined, FormOutlined, TrophyOutlined, FileDoneOutlined, FolderOpenOutlined,
    MessageOutlined, WalletOutlined, ArrowRightOutlined, CheckOutlined, ClockCircleOutlined, BarChartOutlined,
    SafetyCertificateOutlined, MobileOutlined, BellOutlined, CalendarOutlined, BankOutlined, ReadOutlined, HeartOutlined, UserOutlined,
} from '@ant-design/icons-vue';

const anio = new Date().getFullYear();

/** Paleta del logo de SIGUE. */
const C = { rojo: '#e53935', naranja: '#f39200', oro: '#e0a800', verde: '#2e9b43', teal: '#14a39a', azul: '#1d7fc9', morado: '#7c4ddb', rosa: '#e0457b' };

const funciones = [
    { icon: TeamOutlined, color: C.azul, titulo: 'Alumnos y matrícula', texto: 'Expedientes, inscripciones, tutores y documentos de cada alumno. Importa tu lista desde Excel.' },
    { icon: CheckSquareOutlined, color: C.verde, titulo: 'Asistencia', texto: 'Pase de lista por clase con asistencias, retardos, faltas y justificantes, y su seguimiento diario.' },
    { icon: FormOutlined, color: C.naranja, titulo: 'Tareas y actividades', texto: 'El docente asigna, recibe las entregas y las califica en línea, con fechas de entrega a la vista.' },
    { icon: FileDoneOutlined, color: C.morado, titulo: 'Exámenes en línea', texto: 'Evaluaciones que los alumnos responden desde la plataforma o la app, con su calificación.' },
    { icon: TrophyOutlined, color: C.oro, titulo: 'Calificaciones', texto: 'Captura por periodo y promedios que alumnos y familias consultan en cuanto se publican.' },
    { icon: FolderOpenOutlined, color: C.teal, titulo: 'Banco de recursos', texto: 'Materiales de clase compartidos y revisados antes de publicarse para toda la escuela.' },
    { icon: MessageOutlined, color: C.rosa, titulo: 'Mensajes y avisos', texto: 'Comunicación directa entre escuela, docentes y familias, con notificaciones al instante.' },
    { icon: WalletOutlined, color: C.rojo, titulo: 'Finanzas escolares', texto: 'Colegiaturas, adeudos y pagos registrados; cada familia consulta su saldo.' },
];

const perfiles = [
    {
        id: 'direccion', label: 'Dirección', icon: BankOutlined, color: C.azul, img: 'admin',
        titulo: 'El panorama completo de la escuela',
        texto: 'Indicadores en tiempo real por ciclo, grado y grupo para decidir con datos.',
        puntos: ['Alumnos, docentes, grupos y promedios', 'Asistencia del día y de los últimos días', 'Incidencias, inscripciones y finanzas', 'Reportes listos para exportar'],
    },
    {
        id: 'docentes', label: 'Docentes', icon: ReadOutlined, color: C.verde, img: 'docente',
        titulo: 'Su día de trabajo en una sola pantalla',
        texto: 'Clases de hoy, listas por pasar y trabajos por revisar, sin papeleo.',
        puntos: ['Pase de lista en un clic', 'Tareas, entregas y calificaciones', 'Seguimiento de tutorías', 'Banco de recursos compartido'],
    },
    {
        id: 'familias', label: 'Padres y tutores', icon: HeartOutlined, color: C.rosa, img: 'tutor',
        titulo: 'Al tanto de cada hijo, desde cualquier lugar',
        texto: 'Un resumen por hijo con lo importante, y cambio entre hijos en un toque.',
        puntos: ['Asistencia y calificaciones', 'Tareas pendientes y horario', 'Saldo y pagos', 'Mensajes con la escuela'],
    },
    {
        id: 'alumnos', label: 'Alumnos', icon: UserOutlined, color: C.naranja, img: 'alumno',
        titulo: 'Sus clases, tareas y avances',
        texto: 'Cada materia con su docente y su trabajo pendiente, como un salón de clases en línea.',
        puntos: ['Clases y horario del día', 'Entrega de tareas y exámenes', 'Promedio y asistencia', 'Avisos de la escuela'],
    },
];
const perfilSel = ref('direccion');
const perfil = computed(() => perfiles.find((p) => p.id === perfilSel.value));

const beneficios = [
    { icon: ClockCircleOutlined, color: C.azul, titulo: 'Menos trabajo administrativo', texto: 'Listas, calificaciones y avisos sin hojas de cálculo ni papel.' },
    { icon: MessageOutlined, color: C.rosa, titulo: 'Mejor comunicación', texto: 'Familias y docentes en el mismo canal, con avisos al momento.' },
    { icon: BarChartOutlined, color: C.verde, titulo: 'Seguimiento académico', texto: 'Asistencia y desempeño de cada alumno, grupo y grado.' },
    { icon: SafetyCertificateOutlined, color: C.morado, titulo: 'Información protegida', texto: 'Cada perfil ve solo lo que le corresponde, con bitácora de cambios.' },
];

const pasos = [
    { color: C.azul, titulo: 'La escuela se organiza', texto: 'Se registran el ciclo, los grupos, docentes y alumnos.' },
    { color: C.verde, titulo: 'Los docentes trabajan', texto: 'Pasan lista, dejan tareas y capturan calificaciones.' },
    { color: C.naranja, titulo: 'Los alumnos participan', texto: 'Consultan sus clases, entregan tareas y responden exámenes.' },
    { color: C.rosa, titulo: 'Las familias acompañan', texto: 'Siguen asistencia, avances y pagos desde el celular.' },
];

/** Capturas reales del sistema, respetando la carpeta donde está instalado. */
const img = (n) => urlApp(`/images/landing/${n}.webp`);

/* Aparición al hacer scroll: los elementos con [data-rev] entran cuando llegan a la pantalla. */
let obs;
onMounted(() => {
    const els = document.querySelectorAll('.lp [data-rev]');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach((el) => el.classList.add('visto'));
        return;
    }
    obs = new IntersectionObserver((entradas) => entradas.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('visto'); obs.unobserve(e.target); }
    }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach((el) => obs.observe(el));
});
onBeforeUnmount(() => obs?.disconnect());
</script>

<template>
    <Head title="Gestión escolar integral">
        <meta name="description" content="SIGUE integra la gestión académica, la comunicación con las familias y el seguimiento de los alumnos en una sola plataforma." />
    </Head>

    <div class="lp">
        <SitioNavbar en-inicio />

        <main id="inicio">
            <!-- Portada -->
            <section id="inicio-portada" class="lp-hero">
                <span class="lp-hero__luz lp-hero__luz--a" aria-hidden="true"></span>
                <span class="lp-hero__luz lp-hero__luz--b" aria-hidden="true"></span>
                <span class="lp-hero__luz lp-hero__luz--c" aria-hidden="true"></span>
                <div class="lp-wrap lp-hero__in">
                    <div class="lp-hero__txt">
                        <h1>La gestión escolar, <span class="lp-h-azul">simple</span>, <span class="lp-h-verde">completa</span> y <span class="lp-h-naranja">conectada</span>.</h1>
                        <p class="lp-hero__lead">
                            SIGUE reúne la gestión académica, la comunicación con las familias y el seguimiento de cada alumno
                            en una sola plataforma, para la dirección, los docentes, los padres y los alumnos.
                        </p>
                        <div class="lp-hero__ctas">
                            <Link :href="route('login')" class="lp-btn">Ingresar a la plataforma <ArrowRightOutlined /></Link>
                            <a href="#funciones" class="lp-btn lp-btn--ghost">Conoce las funciones</a>
                        </div>
                        <ul class="lp-hero__checks">
                            <li style="--c: #2e9b43"><CheckOutlined /> En la nube, sin instalar nada</li>
                            <li style="--c: #1d7fc9"><CheckOutlined /> App para celular</li>
                            <li style="--c: #f39200"><CheckOutlined /> Un acceso por perfil</li>
                        </ul>
                    </div>

                    <div class="lp-hero__vis" aria-hidden="true">
                        <figure class="lp-frame lp-frame--hero">
                            <div class="lp-frame__bar"><i></i><i></i><i></i><span>sigue · panel ejecutivo</span></div>
                            <img :src="img('admin')" alt="" width="1440" height="900" fetchpriority="high" />
                        </figure>
                        <figure class="lp-phone lp-phone--hero">
                            <img :src="img('app-alumno')" alt="" width="390" height="844" />
                        </figure>
                        <div class="lp-flot lp-flot--a"><span style="--c: #2e9b43"><CheckSquareOutlined /></span><div><b>Lista tomada</b><small>1° A · Español</small></div></div>
                        <div class="lp-flot lp-flot--b"><span style="--c: #e0457b"><BellOutlined /></span><div><b>Nuevo aviso</b><small>Para las familias</small></div></div>
                    </div>
                </div>
            </section>

            <!-- Funciones -->
            <section id="funciones" class="lp-sec">
                <div class="lp-wrap">
                    <div class="lp-sec__head" data-rev>
                        <p class="lp-eyebrow" style="--c: #1d7fc9">Funciones</p>
                        <h2>Todo lo que tu escuela necesita, en un mismo lugar</h2>
                        <p>Herramientas pensadas para el trabajo diario de una escuela: desde la inscripción hasta la boleta.</p>
                    </div>
                    <div class="lp-func">
                        <article v-for="(f, i) in funciones" :key="f.titulo" class="lp-func__item" :style="{ '--c': f.color, '--i': i % 4 }" data-rev>
                            <span class="lp-func__ic"><component :is="f.icon" /></span>
                            <h3>{{ f.titulo }}</h3>
                            <p>{{ f.texto }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Perfiles -->
            <section id="perfiles" class="lp-sec lp-sec--perfiles">
                <div class="lp-wrap">
                    <div class="lp-sec__head" data-rev>
                        <p class="lp-eyebrow" style="--c: #7c4ddb">Perfiles</p>
                        <h2>Una plataforma, cuatro experiencias</h2>
                        <p>Cada integrante de la comunidad escolar entra a un espacio hecho para lo que necesita hacer.</p>
                    </div>

                    <div class="lp-tabs" role="tablist" aria-label="Perfiles" data-rev>
                        <button v-for="p in perfiles" :key="p.id" type="button" role="tab" :aria-selected="perfilSel === p.id"
                            :class="{ on: perfilSel === p.id }" :style="{ '--c': p.color }" @click="perfilSel = p.id">
                            <component :is="p.icon" /> {{ p.label }}
                        </button>
                    </div>

                    <div class="lp-perfil" :style="{ '--c': perfil.color }" data-rev>
                        <Transition name="lp-cambio" mode="out-in">
                            <div :key="perfil.id" class="lp-perfil__txt">
                                <span class="lp-perfil__badge"><component :is="perfil.icon" /> {{ perfil.label }}</span>
                                <h3>{{ perfil.titulo }}</h3>
                                <p>{{ perfil.texto }}</p>
                                <ul>
                                    <li v-for="(x, i) in perfil.puntos" :key="x" :style="{ '--i': i }"><CheckOutlined /> {{ x }}</li>
                                </ul>
                                <Link :href="route('login')" class="lp-link">Entrar a la plataforma <ArrowRightOutlined /></Link>
                            </div>
                        </Transition>
                        <figure class="lp-frame lp-frame--perfil">
                            <div class="lp-frame__bar"><i></i><i></i><i></i><span>{{ perfil.label }}</span></div>
                            <Transition name="lp-fade" mode="out-in">
                                <img :key="perfil.id" :src="img(perfil.img)" :alt="`Pantalla de inicio para ${perfil.label.toLowerCase()} en SIGUE`" width="1440" height="900" loading="lazy" />
                            </Transition>
                        </figure>
                    </div>
                </div>
            </section>

            <!-- App móvil -->
            <section id="app-movil" class="lp-sec lp-sec--app">
                <div class="lp-wrap lp-app">
                    <div class="lp-app__vis" data-rev>
                        <span class="lp-app__aro" aria-hidden="true"></span>
                        <figure class="lp-phone">
                            <img :src="img('app-alumno')" alt="App de SIGUE en el celular de un alumno" width="390" height="844" loading="lazy" />
                        </figure>
                    </div>
                    <div class="lp-app__txt" data-rev>
                        <p class="lp-eyebrow" style="--c: #14a39a">App móvil</p>
                        <h2>La escuela en el bolsillo de cada familia</h2>
                        <p>
                            SIGUE se instala en el celular o la computadora con su propio ícono, directo desde el navegador y sin tiendas
                            de aplicaciones. Alumnos y familias ven sus clases y pendientes como en un salón de clases en línea.
                        </p>
                        <ul class="lp-app__list">
                            <li style="--c: #1d7fc9"><span><CalendarOutlined /></span><div><b>Clases y horario</b>Lo que toca hoy, con docente y aula.</div></li>
                            <li style="--c: #f39200"><span><FormOutlined /></span><div><b>Pendientes</b>Tareas por entregar y fechas límite.</div></li>
                            <li style="--c: #e0457b"><span><BellOutlined /></span><div><b>Avisos</b>Notificaciones de la escuela al momento.</div></li>
                        </ul>
                        <Link :href="route('login')" class="lp-btn lp-btn--teal"><MobileOutlined /> Instálala desde el inicio de sesión</Link>
                    </div>
                </div>
            </section>

            <!-- Beneficios -->
            <section class="lp-sec lp-sec--tinta">
                <div class="lp-wrap">
                    <div class="lp-sec__head" data-rev>
                        <p class="lp-eyebrow" style="--c: #2e9b43">Beneficios</p>
                        <h2>Lo que gana tu escuela</h2>
                    </div>
                    <div class="lp-ben">
                        <div v-for="(b, i) in beneficios" :key="b.titulo" class="lp-ben__item" :style="{ '--c': b.color, '--i': i }" data-rev>
                            <span class="lp-ben__ic"><component :is="b.icon" /></span>
                            <h3>{{ b.titulo }}</h3>
                            <p>{{ b.texto }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cómo funciona -->
            <section id="como-funciona" class="lp-sec">
                <div class="lp-wrap">
                    <div class="lp-sec__head" data-rev>
                        <p class="lp-eyebrow" style="--c: #f39200">Cómo funciona</p>
                        <h2>De la organización al seguimiento, en cuatro pasos</h2>
                    </div>
                    <ol class="lp-pasos" data-rev>
                        <li v-for="(p, i) in pasos" :key="p.titulo" :style="{ '--c': p.color, '--i': i }">
                            <span class="lp-pasos__n">{{ i + 1 }}</span>
                            <h3>{{ p.titulo }}</h3>
                            <p>{{ p.texto }}</p>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Llamado final -->
            <section class="lp-cta">
                <div class="lp-wrap">
                    <div class="lp-cta__in" data-rev>
                        <span class="lp-cta__franja" aria-hidden="true"></span>
                        <div>
                            <h2>Transforma la gestión educativa de tu escuela con <span>SIGUE</span></h2>
                            <p>Organización, seguimiento y aprendizaje en una sola plataforma.</p>
                        </div>
                        <Link :href="route('login')" class="lp-btn lp-btn--claro">Ingresar a la plataforma <ArrowRightOutlined /></Link>
                    </div>
                </div>
            </section>
        </main>

        <footer class="lp-foot">
            <div class="lp-wrap lp-foot__in">
                <img :src="urlApp('/images/logo-sigue.png')" alt="SIGUE" class="lp-foot__logo" />
                <nav aria-label="Pie de página">
                    <a v-for="e in ENLACES" :key="e.id" :href="`#${e.id}`" :style="{ '--c': e.color }">{{ e.label }}</a>
                    <Link :href="route('login')" style="--c: #0f5a99">Iniciar sesión</Link>
                </nav>
                <p>© {{ anio }} SIGUE · Sistema Integral de Gestión Universal Educativa</p>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.lp {
    --navy: #0b2f55; --azul: #1d7fc9; --azul-o: #0f5a99; --teal: #14a39a;
    --tinta: #f4f7fb; --linea: #e3e9f1; --texto: #43546b; --tenue: #6b7c93;
    --ease: cubic-bezier(.16, 1, .3, 1);
    min-height: 100vh; background: #fff; color: var(--navy);
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; -webkit-font-smoothing: antialiased; overflow-x: clip;
}
:global(html:has(.lp)) { scroll-behavior: smooth; scroll-padding-top: 84px; }
.lp :is(h1, h2, h3, p, ul, ol, figure) { margin: 0; }
.lp :is(ul, ol) { list-style: none; padding: 0; }
.lp-wrap { width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 24px; }

/* Aparición al hacer scroll */
.lp [data-rev] { opacity: 0; transform: translateY(26px); transition: opacity .7s var(--ease), transform .7s var(--ease); transition-delay: calc(var(--i, 0) * 90ms); }
.lp [data-rev].visto { opacity: 1; transform: none; }

/* Botones */
.lp-btn {
    position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 50px; padding: 0 24px; border-radius: 12px;
    font-size: 15px; font-weight: 700; color: #fff; text-decoration: none; white-space: nowrap; border: 1px solid transparent;
    background: linear-gradient(135deg, #1d7fc9, #0f5a99 60%, #0b2f55); box-shadow: 0 14px 28px -14px rgba(15, 90, 153, .85);
    transition: transform .2s, box-shadow .2s;
}
.lp-btn::before { content: ''; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .35) 50%, transparent 70%); transform: translateX(-120%); transition: transform .7s; }
.lp-btn:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 18px 32px -14px rgba(15, 90, 153, .9); }
.lp-btn:hover::before { transform: translateX(120%); }
.lp-btn .anticon { transition: transform .2s; }
.lp-btn:hover .anticon-arrow-right { transform: translateX(4px); }
.lp-btn:focus-visible, .lp a:focus-visible, .lp button:focus-visible { outline: 3px solid rgba(29, 127, 201, .35); outline-offset: 2px; }
.lp-btn--ghost { background: #fff; color: var(--navy); border-color: var(--linea); box-shadow: 0 6px 16px -12px rgba(11, 47, 85, .4); }
.lp-btn--ghost:hover { color: var(--navy); border-color: #c9d6e6; box-shadow: 0 10px 20px -12px rgba(11, 47, 85, .45); }
.lp-btn--teal { background: linear-gradient(135deg, #2bc0a0, #14a39a 55%, #0e7f78); box-shadow: 0 14px 28px -14px rgba(20, 163, 154, .9); }
.lp-btn--claro { background: #fff; color: var(--navy); box-shadow: 0 14px 30px -14px rgba(0, 0, 0, .5); }
.lp-btn--claro:hover { color: var(--navy); }
.lp-link { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 14.5px; color: var(--c, var(--azul-o)); text-decoration: none; transition: gap .2s; }
.lp-link:hover { gap: 10px; color: var(--navy); }

/* Portada */
.lp-hero { position: relative; overflow: hidden; padding: 64px 0 96px; background: linear-gradient(180deg, #fff 0%, #f1f6fc 100%); }
.lp-hero::before { content: ''; position: absolute; inset: 0; background-image: linear-gradient(var(--linea) 1px, transparent 1px), linear-gradient(90deg, var(--linea) 1px, transparent 1px); background-size: 44px 44px; mask-image: radial-gradient(ellipse 70% 60% at 70% 40%, #000 20%, transparent 75%); opacity: .5; pointer-events: none; }
.lp-hero__luz { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .35; pointer-events: none; animation: lp-deriva 16s ease-in-out infinite alternate; }
.lp-hero__luz--a { width: 420px; height: 420px; top: -120px; right: 8%; background: #1d7fc9; }
.lp-hero__luz--b { width: 340px; height: 340px; bottom: -140px; right: 30%; background: #14a39a; animation-delay: -5s; }
.lp-hero__luz--c { width: 300px; height: 300px; top: 30%; left: -140px; background: #f6c21b; opacity: .25; animation-delay: -9s; }
@keyframes lp-deriva { to { transform: translate(40px, 30px) scale(1.1); } }
.lp-hero__in { position: relative; display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 56px; align-items: center; }
.lp-hero__txt > * { opacity: 0; animation: lp-sube .8s var(--ease) forwards; }
.lp-hero__txt > :nth-child(2) { animation-delay: .08s; } .lp-hero__txt > :nth-child(3) { animation-delay: .16s; }
.lp-hero__txt > :nth-child(4) { animation-delay: .24s; } .lp-hero__txt > :nth-child(5) { animation-delay: .32s; }
@keyframes lp-sube { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: none; } }
.lp-chip { display: inline-flex; align-items: center; gap: 9px; margin-bottom: 20px !important; padding: 7px 14px 7px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; letter-spacing: .04em; color: var(--azul-o); background: #fff; border: 1px solid #d6e4f3; box-shadow: 0 6px 16px -12px rgba(15, 90, 153, .6); }
.lp-chip__dot { width: 9px; height: 9px; border-radius: 50%; background: conic-gradient(#e53935, #f39200, #f6c21b, #2e9b43, #14a39a, #1d7fc9, #e53935); animation: lp-gira 4s linear infinite; }
@keyframes lp-gira { to { transform: rotate(360deg); } }
.lp-hero h1 { font-size: clamp(2.2rem, 4.2vw, 3.5rem); line-height: 1.08; letter-spacing: -.025em; font-weight: 800; color: var(--navy); }
.lp-hero h1 span { position: relative; white-space: nowrap; }
.lp-hero h1 span::after { content: ''; position: absolute; left: 0; right: 0; bottom: .04em; height: .16em; border-radius: 4px; opacity: .35; transform: scaleX(0); transform-origin: left; animation: lp-subraya .7s var(--ease) forwards; }
.lp-h-azul { color: #1d7fc9; } .lp-h-azul::after { background: #1d7fc9; animation-delay: .6s !important; }
.lp-h-verde { color: #2e9b43; } .lp-h-verde::after { background: #2e9b43; animation-delay: .8s !important; }
.lp-h-naranja { color: #f39200; } .lp-h-naranja::after { background: #f39200; animation-delay: 1s !important; }
@keyframes lp-subraya { to { transform: scaleX(1); } }
.lp-hero__lead { margin-top: 22px !important; font-size: 1.1rem; line-height: 1.65; color: var(--texto); max-width: 540px; }
.lp-hero__ctas { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
.lp-hero__checks { display: flex; flex-wrap: wrap; gap: 8px 20px; margin-top: 28px !important; }
.lp-hero__checks li { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: var(--texto); }
.lp-hero__checks .anticon { display: inline-grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; font-size: 10px; color: #fff; background: var(--c); }
.lp-hero__vis { position: relative; padding-bottom: 40px; opacity: 0; animation: lp-entra 1s var(--ease) .25s forwards; }
@keyframes lp-entra { from { opacity: 0; transform: translateX(40px) scale(.97); } to { opacity: 1; transform: none; } }
.lp-flot { position: absolute; z-index: 3; display: flex; align-items: center; gap: 10px; padding: 10px 14px 10px 10px; border-radius: 14px; background: #fff; border: 1px solid var(--linea); box-shadow: 0 18px 36px -18px rgba(11, 47, 85, .5); animation: lp-flota 6s ease-in-out infinite; }
.lp-flot span { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; color: #fff; font-size: 17px; background: var(--c); }
.lp-flot b { display: block; font-size: 13px; color: var(--navy); }
.lp-flot small { font-size: 11.5px; color: var(--tenue); }
.lp-flot--a { left: -34px; bottom: 56px; }
.lp-flot--b { right: 140px; top: -22px; animation-delay: -3s; }
@keyframes lp-flota { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }

/* Marcos de captura */
.lp-frame { position: relative; overflow: hidden; border-radius: 14px; background: #fff; border: 1px solid var(--linea); box-shadow: 0 1px 2px rgba(11, 47, 85, .06), 0 30px 60px -30px rgba(11, 47, 85, .45); }
.lp-frame__bar { display: flex; align-items: center; gap: 6px; height: 34px; padding: 0 14px; background: #f7f9fc; border-bottom: 1px solid var(--linea); }
.lp-frame__bar i { width: 10px; height: 10px; border-radius: 50%; }
.lp-frame__bar i:nth-child(1) { background: #ff5f57; } .lp-frame__bar i:nth-child(2) { background: #febc2e; } .lp-frame__bar i:nth-child(3) { background: #28c840; }
.lp-frame__bar span { margin-left: 10px; font-size: 11.5px; font-weight: 600; color: var(--tenue); letter-spacing: .02em; }
.lp-frame img { display: block; width: 100%; height: auto; }
.lp-frame--hero { transform: perspective(1800px) rotateY(-7deg) rotateX(2deg); transform-origin: left center; transition: transform .8s var(--ease); }
.lp-hero__vis:hover .lp-frame--hero { transform: perspective(1800px) rotateY(-2deg) rotateX(0deg); }
.lp-phone { position: relative; width: 230px; padding: 9px; border-radius: 38px; background: #0d1b2e; box-shadow: 0 30px 60px -24px rgba(11, 47, 85, .55), inset 0 0 0 1px rgba(255, 255, 255, .08); }
.lp-phone img { display: block; width: 100%; height: auto; border-radius: 30px; }
.lp-phone--hero { position: absolute; z-index: 2; right: -14px; bottom: -6px; width: 168px; padding: 7px; border-radius: 30px; animation: lp-flota 7s ease-in-out infinite; }
.lp-phone--hero img { border-radius: 24px; }

/* Secciones */
.lp-sec { position: relative; padding: 100px 0; }
.lp-sec--tinta { background: var(--tinta); }
.lp-sec__head { max-width: 680px; margin: 0 auto 52px; text-align: center; }
.lp-eyebrow { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 14px !important; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--c); background: color-mix(in srgb, var(--c) 10%, #fff); }
.lp-sec__head h2, .lp-app__txt h2 { font-size: clamp(1.75rem, 3vw, 2.45rem); line-height: 1.15; letter-spacing: -.02em; font-weight: 800; color: var(--navy); }
.lp-sec__head > p:last-child:not(.lp-eyebrow) { margin-top: 14px; font-size: 1.05rem; line-height: 1.6; color: var(--texto); }

/* Funciones */
.lp-func { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
.lp .lp-func__item {
    position: relative; overflow: hidden; padding: 28px 24px 28px; border-radius: 18px; background: #fff; border: 1px solid var(--linea);
    transition: opacity .7s var(--ease), transform .45s var(--ease), box-shadow .3s, border-color .3s; transition-delay: calc(var(--i, 0) * 90ms), 0s, 0s, 0s;
}
.lp-func__item::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--c); transform: scaleX(0); transform-origin: left; transition: transform .4s var(--ease); }
.lp-func__item::after { content: ''; position: absolute; right: -60px; bottom: -60px; width: 140px; height: 140px; border-radius: 50%; background: var(--c); opacity: 0; transition: opacity .35s, transform .5s var(--ease); transform: scale(.6); }
.lp .lp-func__item.visto:hover { transform: translateY(-6px); border-color: color-mix(in srgb, var(--c) 35%, #fff); box-shadow: 0 24px 40px -26px color-mix(in srgb, var(--c) 70%, #000); }
.lp-func__item:hover::before { transform: scaleX(1); }
.lp-func__item:hover::after { opacity: .08; transform: scale(1); }
.lp-func__ic { position: relative; display: inline-grid; place-items: center; width: 50px; height: 50px; margin-bottom: 18px; border-radius: 14px; font-size: 22px; color: #fff; background: linear-gradient(135deg, color-mix(in srgb, var(--c) 75%, #fff), var(--c)); box-shadow: 0 10px 20px -10px var(--c); transition: transform .4s cubic-bezier(.34, 1.56, .64, 1); }
.lp-func__item:hover .lp-func__ic { transform: rotate(-8deg) scale(1.1); }
.lp-func__item h3 { position: relative; font-size: 1.04rem; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
.lp-func__item p { position: relative; font-size: .92rem; line-height: 1.6; color: var(--texto); }

/* Perfiles */
.lp-sec--perfiles { background: linear-gradient(180deg, #f4f7fb, #f6f3fd); }
.lp-tabs { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; margin: 0 auto 44px; }
.lp-tabs button {
    display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 18px; border-radius: 999px; cursor: pointer;
    font: inherit; font-size: 14px; font-weight: 700; color: var(--texto); background: #fff; border: 1.5px solid var(--linea);
    transition: color .2s, background .25s, border-color .2s, transform .2s, box-shadow .25s;
}
.lp-tabs button .anticon { color: var(--c); transition: color .2s, transform .3s cubic-bezier(.34, 1.56, .64, 1); }
.lp-tabs button:hover { transform: translateY(-2px); border-color: var(--c); color: var(--navy); }
.lp-tabs button:hover .anticon { transform: scale(1.15); }
.lp-tabs button.on { color: #fff; background: var(--c); border-color: var(--c); box-shadow: 0 12px 24px -12px var(--c); }
.lp-tabs button.on .anticon { color: #fff; }
.lp-perfil { display: grid; grid-template-columns: minmax(0, 4fr) minmax(0, 7fr); gap: 48px; align-items: center; }
.lp-perfil__badge { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 14px; padding: 5px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); }
.lp-perfil__txt h3 { font-size: 1.6rem; line-height: 1.25; font-weight: 800; letter-spacing: -.015em; color: var(--navy); }
.lp-perfil__txt > p { margin-top: 12px; font-size: 1rem; line-height: 1.6; color: var(--texto); }
.lp-perfil__txt ul { margin: 22px 0 26px; display: grid; gap: 12px; }
.lp-perfil__txt li { display: flex; align-items: center; gap: 10px; font-size: .97rem; font-weight: 600; color: var(--navy); opacity: 0; animation: lp-izq .45s var(--ease) forwards; animation-delay: calc(.1s + var(--i) * .07s); }
@keyframes lp-izq { from { opacity: 0; transform: translateX(-12px); } to { opacity: 1; transform: none; } }
.lp-perfil__txt li .anticon { display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; font-size: 11px; color: #fff; background: var(--c); flex: none; }
.lp-perfil__txt .lp-link { color: var(--c); }
.lp-frame--perfil { border-top: 3px solid var(--c); transition: border-color .3s; box-shadow: 0 30px 60px -30px color-mix(in srgb, var(--c) 60%, #0b2f55); }
.lp-fade-enter-active, .lp-fade-leave-active { transition: opacity .25s, transform .35s var(--ease); }
.lp-fade-enter-from { opacity: 0; transform: scale(1.02); }
.lp-fade-leave-to { opacity: 0; }
.lp-cambio-enter-active, .lp-cambio-leave-active { transition: opacity .25s, transform .3s var(--ease); }
.lp-cambio-enter-from { opacity: 0; transform: translateY(10px); }
.lp-cambio-leave-to { opacity: 0; transform: translateY(-6px); }

/* App */
.lp-sec--app { overflow: hidden; }
.lp-app { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 84px; align-items: center; max-width: 1020px; }
.lp-app__vis { position: relative; display: grid; place-items: center; }
.lp-app__aro { position: absolute; width: 420px; height: 420px; border-radius: 50%; background: conic-gradient(from 0deg, #1d7fc9, #14a39a, #2e9b43, #f6c21b, #f39200, #e53935, #7c4ddb, #1d7fc9); opacity: .16; filter: blur(8px); animation: lp-gira 30s linear infinite; }
.lp-app .lp-phone { width: 270px; animation: lp-flota 7s ease-in-out infinite; }
.lp-app__txt > p:not(.lp-eyebrow) { margin-top: 16px; font-size: 1.03rem; line-height: 1.65; color: var(--texto); }
.lp-app__list { display: grid; gap: 18px; margin: 28px 0 32px !important; }
.lp-app__list li { display: flex; gap: 14px; align-items: flex-start; }
.lp-app__list li > span { display: grid; place-items: center; width: 42px; height: 42px; flex: none; border-radius: 12px; font-size: 18px; color: #fff; background: var(--c); box-shadow: 0 10px 18px -10px var(--c); transition: transform .3s cubic-bezier(.34, 1.56, .64, 1); }
.lp-app__list li:hover > span { transform: scale(1.1) rotate(-6deg); }
.lp-app__list b { display: block; font-size: .98rem; color: var(--navy); margin-bottom: 2px; }
.lp-app__list div { font-size: .93rem; line-height: 1.5; color: var(--texto); }

/* Beneficios */
.lp-ben { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
.lp .lp-ben__item { padding: 28px 24px; border-radius: 18px; background: #fff; border: 1px solid var(--linea); border-bottom: 4px solid var(--c); transition: opacity .7s var(--ease), transform .45s var(--ease), box-shadow .3s; transition-delay: calc(var(--i, 0) * 90ms), 0s, 0s; }
.lp .lp-ben__item.visto:hover { transform: translateY(-6px); box-shadow: 0 24px 40px -28px color-mix(in srgb, var(--c) 70%, #000); }
.lp-ben__ic { display: inline-grid; place-items: center; width: 52px; height: 52px; margin-bottom: 18px; border-radius: 50%; font-size: 23px; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); transition: transform .5s var(--ease); }
.lp-ben__item:hover .lp-ben__ic { transform: rotateY(180deg); }
.lp-ben__item h3 { font-size: 1.03rem; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
.lp-ben__item p { font-size: .93rem; line-height: 1.6; color: var(--texto); }

/* Pasos */
.lp-pasos { position: relative; display: grid; grid-template-columns: repeat(4, 1fr); gap: 28px; }
.lp-pasos::before { content: ''; position: absolute; top: 27px; left: 12%; right: 12%; height: 3px; border-radius: 3px; background: linear-gradient(90deg, #1d7fc9, #2e9b43, #f39200, #e0457b); transform: scaleX(0); transform-origin: left; transition: transform 1.4s var(--ease) .3s; }
.lp-pasos.visto::before { transform: scaleX(1); }
.lp-pasos li { position: relative; text-align: center; padding: 0 8px; }
.lp-pasos__n { position: relative; display: inline-grid; place-items: center; width: 56px; height: 56px; margin-bottom: 18px; border-radius: 50%; font-size: 1.3rem; font-weight: 800; color: #fff; background: var(--c); box-shadow: 0 0 0 6px #fff, 0 12px 24px -10px var(--c); transform: scale(0); transition: transform .5s cubic-bezier(.34, 1.56, .64, 1); transition-delay: calc(.3s + var(--i) * .25s); }
.lp-pasos.visto .lp-pasos__n { transform: scale(1); }
.lp-pasos h3 { font-size: 1.08rem; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
.lp-pasos p { font-size: .94rem; line-height: 1.6; color: var(--texto); }

/* Llamado final */
.lp-cta { padding: 0 0 100px; }
.lp-cta__in {
    position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 32px; padding: 56px 56px; border-radius: 24px; color: #fff;
    background: radial-gradient(ellipse at 100% 0%, rgba(20, 163, 154, .7), transparent 55%), radial-gradient(ellipse at 0% 100%, rgba(124, 77, 219, .55), transparent 50%), linear-gradient(135deg, #1d7fc9, #0b2f55);
    background-size: 160% 160%; animation: lp-fondo 14s ease-in-out infinite alternate;
}
@keyframes lp-fondo { from { background-position: 0% 0%; } to { background-position: 100% 100%; } }
.lp-cta__franja { position: absolute; left: 0; right: 0; top: 0; height: 5px; background: linear-gradient(90deg, #e53935, #f39200, #f6c21b, #2e9b43, #14a39a, #1d7fc9, #7c4ddb); }
.lp-cta h2 { position: relative; font-size: clamp(1.5rem, 2.6vw, 2.1rem); line-height: 1.2; letter-spacing: -.015em; font-weight: 800; max-width: 640px; }
.lp-cta h2 span { color: #ffd84d; }
.lp-cta p { position: relative; margin-top: 10px; font-size: 1.02rem; color: rgba(255, 255, 255, .85); }

/* Pie */
.lp-foot { border-top: 1px solid var(--linea); background: #fff; }
.lp-foot__in { display: flex; align-items: center; gap: 28px; flex-wrap: wrap; padding-top: 28px; padding-bottom: 28px; }
.lp-foot__logo { height: 40px; width: auto; }
.lp-foot nav { display: flex; flex-wrap: wrap; gap: 4px 18px; }
.lp-foot nav a { position: relative; font-size: 14px; font-weight: 600; color: var(--texto); text-decoration: none; transition: color .2s; }
.lp-foot nav a:hover { color: var(--c); }
.lp-foot p { margin-left: auto; font-size: 13px; color: var(--tenue); }

/* Responsivo */
@media (max-width: 1080px) {
    .lp-func { grid-template-columns: repeat(2, 1fr); }
    .lp-ben { grid-template-columns: repeat(2, 1fr); }
    .lp-pasos { grid-template-columns: repeat(2, 1fr); row-gap: 40px; }
    .lp-pasos::before { display: none; }
    .lp-flot--a { left: -10px; }
}
@media (max-width: 900px) {
    .lp-hero { padding: 40px 0 72px; }
    .lp-hero__in, .lp-perfil { grid-template-columns: 1fr; gap: 40px; }
    .lp-frame--hero, .lp-hero__vis:hover .lp-frame--hero { transform: none; }
    .lp-app { grid-template-columns: 1fr; gap: 48px; justify-items: center; }
    .lp-app__txt { max-width: 560px; }
    .lp-sec { padding: 76px 0; }
    .lp-cta__in { flex-direction: column; align-items: flex-start; padding: 44px 32px; }
}
@media (max-width: 600px) {
    .lp-wrap { padding: 0 16px; }
    .lp-func, .lp-ben, .lp-pasos { grid-template-columns: 1fr; }
    .lp-func__item { display: grid; grid-template-columns: 50px 1fr; column-gap: 14px; padding: 20px 18px; }
    .lp-func__ic { grid-row: span 2; margin-bottom: 0; }
    .lp-func__item h3 { margin: 4px 0 4px; }
    .lp-pasos li { display: grid; grid-template-columns: 56px 1fr; column-gap: 16px; text-align: left; }
    .lp-pasos__n { grid-row: span 2; margin: 0; }
    .lp-hero__ctas .lp-btn { width: 100%; }
    .lp-phone--hero { width: 112px; padding: 5px; border-radius: 22px; right: -4px; }
    .lp-phone--hero img { border-radius: 18px; }
    .lp-flot { display: none; }
    .lp-app .lp-phone { width: 230px; }
    .lp-app__aro { width: 320px; height: 320px; }
    .lp-tabs button { flex: 1 1 calc(50% - 8px); justify-content: center; padding: 0 10px; font-size: 13px; }
    .lp-cta__in { padding: 34px 22px; }
    .lp-cta .lp-btn { width: 100%; }
    .lp-foot p { margin-left: 0; }
}
@media (prefers-reduced-motion: reduce) {
    .lp *, .lp *::before, .lp *::after { animation: none !important; transition: none !important; }
    .lp [data-rev], .lp-hero__txt > *, .lp-hero__vis, .lp-perfil__txt li { opacity: 1; transform: none; }
    .lp-pasos__n, .lp-hero h1 span::after { transform: none; }
    .lp-pasos::before { transform: scaleX(1); }
}
</style>
