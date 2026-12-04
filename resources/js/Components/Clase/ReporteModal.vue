<script setup>
/**
 * Reporte de la clase. Primero se abre un modal para elegir el periodo (en el concentrado anual se pueden
 * elegir varios) y después el reporte se ve en otro modal, con descarga en PDF o Excel.
 * Lo abren los botones del encabezado de la clase.
 */
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { FilePdfOutlined, FileExcelOutlined, LoadingOutlined, ExportOutlined, CalendarOutlined, CheckCircleFilled, EyeOutlined, SwapOutlined } from '@ant-design/icons-vue';
import SgModal from '@/Components/SgModal.vue';

const props = defineProps({ open: Boolean, classId: { type: Number, required: true }, report: { type: Object, default: null } });
const emit = defineEmits(['update:open']);

const periods = ref([]);
const current = ref(null);
const sel = ref([]);              // periodos elegidos
const paso = ref('elegir');       // elegir | ver
const loading = ref(true);
const multi = computed(() => !props.report?.period);   // concentrado anual: varios periodos

watch(() => props.open, async (v) => {
    if (!v) return;
    paso.value = 'elegir';
    loading.value = true;
    if (!periods.value.length) {
        const { data } = await axios.get(route('docente.reportes.opciones', props.classId));
        periods.value = data.periods;
        current.value = data.current ?? data.periods[0]?.value ?? null;
    }
    sel.value = multi.value ? periods.value.map((p) => p.value) : [current.value];
});
function toggle(id) {
    if (!multi.value) { sel.value = [id]; return; }
    sel.value = sel.value.includes(id) ? sel.value.filter((x) => x !== id) : [...sel.value, id];
}
const todos = computed(() => sel.value.length === periods.value.length);
const fecha = (d) => (d ? new Date(d + 'T00:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'short' }) : '');
const nombres = computed(() => periods.value.filter((p) => sel.value.includes(p.value)).map((p) => p.label).join(', '));

const params = computed(() => ({
    class: props.classId, ...(props.report?.extra ?? {}),
    ...(multi.value ? (todos.value ? {} : { periodos: periods.value.filter((p) => sel.value.includes(p.value)).map((p) => p.value).join(',') }) : { periodo: sel.value[0] }),
}));
const url = (extra = {}) => (props.report ? route(props.report.route, { ...params.value, ...extra }) : '');
const ver = computed(() => url({ ver: 1 }));
function verReporte() { loading.value = true; paso.value = 'ver'; }
const cerrar = (v) => emit('update:open', v);
const color = computed(() => props.report?.color ?? '#e3262b');
</script>

<template>
    <!-- 1. Elegir el periodo -->
    <SgModal :open="open && paso === 'elegir'" :title="report?.title ?? ''" :subtitle="multi ? 'Elige los periodos que quieres en el reporte' : 'Elige de qué periodo quieres el reporte'"
        :icon="report?.icon" :color="`linear-gradient(135deg, ${color}, color-mix(in srgb, ${color} 55%, #0b2f55))`" width="min(640px, 96vw)"
        ok-text="Ver reporte" :ok-icon="EyeOutlined" :ok-disabled="!sel.length || sel[0] == null" @ok="verReporte" @update:open="cerrar">
        <div class="rp" :style="{ '--k': color }">
            <div v-if="multi" class="rp__top">
                <span>{{ sel.length }} de {{ periods.length }} periodos</span>
                <a @click="sel = todos ? [] : periods.map((p) => p.value)">{{ todos ? 'Quitar todos' : 'Elegir todos' }}</a>
            </div>
            <p v-if="!periods.length" class="rp__load"><LoadingOutlined /> Cargando periodos…</p>
            <div class="rp__grid">
                <button v-for="p in periods" :key="p.value" type="button" class="rp__p" :class="{ on: sel.includes(p.value) }" @click="toggle(p.value)">
                    <span class="rp__ic"><CheckCircleFilled v-if="sel.includes(p.value)" /><CalendarOutlined v-else /></span>
                    <span class="rp__t"><b>{{ p.label }}</b><small v-if="p.from">{{ fecha(p.from) }} – {{ fecha(p.to) }}</small><em v-if="p.value === current">Periodo actual</em></span>
                </button>
            </div>
        </div>
    </SgModal>

    <!-- 2. Ver el reporte -->
    <SgModal :open="open && paso === 'ver'" :title="report?.title ?? ''" :subtitle="nombres" :icon="report?.icon"
        :color="`linear-gradient(135deg, ${color}, color-mix(in srgb, ${color} 55%, #0b2f55))`" width="min(1180px, 97vw)" :footer="false" @update:open="cerrar">
        <div v-if="report" class="rm">
            <div class="rm__bar">
                <a-button @click="paso = 'elegir'"><SwapOutlined /> Cambiar periodo</a-button>
                <span class="rm__l"><CalendarOutlined /> {{ nombres }}</span>
                <span class="rm__sp" />
                <a :href="ver" target="_blank" rel="noopener"><a-button><ExportOutlined /> Abrir en pestaña</a-button></a>
                <a v-if="report.xlsx" :href="url({ formato: 'xlsx' })"><a-button class="rm__x"><FileExcelOutlined /> Excel</a-button></a>
                <a :href="url()"><a-button type="primary" danger><FilePdfOutlined /> Descargar PDF</a-button></a>
            </div>
            <div class="rm__stage">
                <div v-if="loading" class="rm__load"><LoadingOutlined /> Generando el reporte…</div>
                <iframe v-if="paso === 'ver'" :key="ver" :src="ver" :title="report.title" @load="loading = false" />
            </div>
        </div>
    </SgModal>
</template>

<style scoped>
.rp { display: flex; flex-direction: column; gap: 10px; }
.rp__top { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #64748b; font-weight: 600; }
.rp__top a { font-weight: 700; }
.rp__load { margin: 0; color: #64748b; }
.rp__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
.rp__p { display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 14px; border: 1.5px solid #e2e8f0; background: #fff; cursor: pointer; font-family: inherit; text-align: left;
    position: relative; transition: border-color .15s, background .15s, transform .15s; }
.rp__p:hover { border-color: color-mix(in srgb, var(--k) 50%, #e2e8f0); transform: translateY(-1px); }
.rp__p.on { border-color: var(--k); background: color-mix(in srgb, var(--k) 8%, #fff); }
.rp__ic { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; font-size: 17px; flex: none; color: #94a3b8; background: #f1f5f9; }
.rp__p.on .rp__ic { color: #fff; background: var(--k); }
.rp__t { display: flex; flex-direction: column; min-width: 0; }
.rp__t b { font-size: 14px; color: #0b2f55; }
.rp__t small { font-size: 11.5px; color: #64748b; }
.rp__t em { align-self: flex-start; margin-top: 3px; font-style: normal; font-size: 10px; font-weight: 800; color: #1f7a34; background: #e9f7ee; padding: 1px 7px; border-radius: 99px; }
.rm { display: flex; flex-direction: column; gap: 12px; }
.rm__bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.rm__l { font-size: 13px; font-weight: 700; color: #475569; display: inline-flex; gap: 6px; align-items: center; }
.rm__sp { flex: 1; }
.rm__x { color: #1f7a34 !important; border-color: #9bd3ab !important; }
.rm__stage { position: relative; height: min(72vh, 820px); border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; background: #f1f5f9; }
.rm__stage iframe { width: 100%; height: 100%; border: 0; }
.rm__load { position: absolute; inset: 0; display: grid; place-items: center; color: #64748b; font-weight: 600; background: #f8fafc; }
</style>
