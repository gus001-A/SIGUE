<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    BarChartOutlined, TrophyOutlined, CalendarOutlined, UserOutlined, WarningOutlined, SolutionOutlined, DollarOutlined,
    BankOutlined, IdcardOutlined, LineChartOutlined, TeamOutlined, WalletOutlined, FileTextOutlined, ArrowRightOutlined,
    FilePdfOutlined, FileExcelOutlined, SearchOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ reports: { type: Array, default: () => [] } });

/** Estilo por categoría: color e ícono. */
const CAT = {
    'Académicos': { icon: TrophyOutlined, c: '#2e9b43' },
    'Asistencia': { icon: CalendarOutlined, c: '#1d7fc9' },
    'Docentes': { icon: UserOutlined, c: '#7c4ddb' },
    'Conductual': { icon: WarningOutlined, c: '#e3262b' },
    'Administrativo': { icon: SolutionOutlined, c: '#0f5a99' },
    'Financiero': { icon: DollarOutlined, c: '#f39200' },
    'Institucional': { icon: BankOutlined, c: '#14a39a' },
};
const style = (cat) => CAT[cat] ?? { icon: BarChartOutlined, c: '#1d7fc9' };

const ICON = {
    calificaciones: TrophyOutlined, kardex: IdcardOutlined, promedios: LineChartOutlined, asistencia: CalendarOutlined, docentes: TeamOutlined,
    incidencias: WarningOutlined, inscripciones: SolutionOutlined, pagos: DollarOutlined, adeudos: WalletOutlined, estadisticas: BarChartOutlined,
};

const q = ref('');
const norm = (s) => (s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const groups = computed(() => {
    const term = norm(q.value);
    const list = props.reports.filter((r) => !term || norm(`${r.title} ${r.description} ${r.category}`).includes(term));
    const order = Object.keys(CAT);
    const byCat = {};
    list.forEach((r) => (byCat[r.category] ??= []).push(r));
    return Object.entries(byCat)
        .sort(([a], [b]) => (order.indexOf(a) + 99) % 99 - (order.indexOf(b) + 99) % 99)
        .map(([category, items]) => ({ category, items, ...style(category) }));
});

const open = (r) => router.visit(route('reportes.ver', r.key));
</script>

<template>
    <AppLayout title="Reportes">
        <div class="rp">
            <!-- Encabezado simple con búsqueda -->
            <header class="rp-head">
                <div class="rp-head__tx">
                    <h1>Reportes</h1>
                    <p>Indicadores y listados académicos, de asistencia, conducta y finanzas, con exportación a PDF, Excel y CSV.</p>
                </div>
                <div class="rp-head__tools">
                    <span class="rp-fmts"><span style="--e: #d9363e"><FilePdfOutlined /> PDF</span><span style="--e: #1d8a4e"><FileExcelOutlined /> Excel</span><span style="--e: #0461d8"><FileTextOutlined /> CSV</span></span>
                    <a-input v-model:value="q" allow-clear placeholder="Buscar reporte…" class="rp-search">
                        <template #prefix><SearchOutlined style="color: #94a3b8" /></template>
                    </a-input>
                </div>
            </header>

            <!-- Secciones por categoría -->
            <div class="rp-grid">
                <section v-for="g in groups" :key="g.category" class="rp-sec" :class="{ wide: g.items.length > 2 }" :style="{ '--c': g.c }">
                    <div class="rp-sec__head">
                        <span class="rp-sec__ic"><component :is="g.icon" /></span>
                        <span class="rp-sec__tx"><b>{{ g.category }}</b><small>{{ g.items.length }} {{ g.items.length === 1 ? 'reporte disponible' : 'reportes disponibles' }}</small></span>
                        <em class="rp-sec__n">{{ g.items.length }}</em>
                    </div>
                    <div class="rp-cards">
                        <button v-for="r in g.items" :key="r.key" type="button" class="rp-card" :title="r.description" @click="open(r)">
                            <span class="rp-card__ic"><component :is="ICON[r.key] ?? FileTextOutlined" /></span>
                            <span class="rp-card__tx">
                                <b>{{ r.title }}</b>
                                <span class="rp-card__go"><FileTextOutlined /> VER REPORTE</span>
                            </span>
                            <ArrowRightOutlined class="rp-card__arrow" />
                        </button>
                    </div>
                </section>

                <div v-if="!groups.length" class="rp-empty">
                    <BarChartOutlined /> {{ q ? 'Ningún reporte coincide con la búsqueda.' : 'No tienes reportes disponibles.' }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.rp { display: flex; flex-direction: column; gap: 14px; }

/* Encabezado */
.rp-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 2px 4px 0; }
.rp-head h1 { margin: 0; font-size: 26px; font-weight: 800; color: #0b2f55; line-height: 1.1; padding-left: 12px; border-left: 4px solid #0f5a99; }
.rp-head p { margin: 6px 0 0 16px; font-size: 13.5px; color: #64748b; }
.rp-head__tools { display: flex; align-items: center; gap: 10px; }
.rp-search { width: 280px; border-radius: 10px; }
.rp-fmts { display: flex; gap: 6px; }
.rp-fmts span { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 99px; font-size: 11.5px; font-weight: 700;
    color: var(--e); background: color-mix(in srgb, var(--e) 10%, #fff); border: 1px solid color-mix(in srgb, var(--e) 22%, #fff); }

/* Rejilla de secciones: cabe todo en pantalla sin scroll */
.rp-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; align-items: start; }
.rp-sec.wide { grid-column: span 2; }
.rp-sec {
    border-radius: 16px; padding: 12px 12px 12px;
    background: linear-gradient(180deg, color-mix(in srgb, var(--c) 7%, #fff), color-mix(in srgb, var(--c) 3%, #fff));
    border: 1px solid color-mix(in srgb, var(--c) 22%, #fff);
}
.rp-sec__head { display: flex; align-items: center; gap: 12px; padding: 2px 4px 12px; }
.rp-sec__ic { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 17px;
    background: var(--c); box-shadow: 0 6px 14px -8px var(--c); }
.rp-sec__tx { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.rp-sec__tx b { font-size: 13.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #0b2f55; }
.rp-sec__tx small { font-size: 12px; color: #64748b; }
.rp-sec__n { flex: none; font-style: normal; min-width: 26px; height: 22px; padding: 0 8px; border-radius: 99px; display: grid; place-items: center;
    font-size: 11.5px; font-weight: 800; color: color-mix(in srgb, var(--c) 80%, #0b1f3a); background: color-mix(in srgb, var(--c) 12%, #fff);
    border: 1px solid color-mix(in srgb, var(--c) 28%, #fff); }

.rp-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; }
.rp-card {
    display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 12px; border: 1px solid #e6ebf1; background: #fff;
    text-align: left; font-family: inherit; cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; min-width: 0;
}
.rp-card:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--c) 45%, #fff); box-shadow: 0 10px 22px -16px color-mix(in srgb, var(--c) 80%, #0b1f3a); }
.rp-card__ic { flex: none; width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; font-size: 17px;
    color: var(--c); background: color-mix(in srgb, var(--c) 10%, #fff); border: 1px solid color-mix(in srgb, var(--c) 22%, #fff); }
.rp-card__tx { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 5px; }
.rp-card__tx b { font-size: 13.5px; font-weight: 700; color: #0b2f55; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.rp-card__go { display: inline-flex; align-items: center; gap: 5px; padding: 1px 9px; border-radius: 99px; font-size: 10.5px; font-weight: 800; letter-spacing: .04em;
    color: color-mix(in srgb, var(--c) 82%, #0b1f3a); background: color-mix(in srgb, var(--c) 9%, #fff); border: 1px solid color-mix(in srgb, var(--c) 25%, #fff); }
.rp-card__arrow { flex: none; color: #b6c2d1; transition: transform .15s, color .15s; }
.rp-card:hover .rp-card__arrow { color: var(--c); transform: translateX(3px); }

.rp-empty { grid-column: 1 / -1; text-align: center; color: #5d7085; padding: 22px 8px; border: 1.5px dashed #e1e8f0; border-radius: 12px; display: flex; gap: 8px; justify-content: center; align-items: center; }

@media (max-width: 1200px) { .rp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 760px) {
    .rp-grid { grid-template-columns: 1fr; }
    .rp-sec.wide { grid-column: auto; }
    .rp-head__tools { width: 100%; flex-wrap: wrap; }
    .rp-search { width: 100%; }
}
</style>
