<script setup>
/**
 * Trabajo de clase en el tablón de Novedades, como Google Classroom:
 * "Docente ha publicado una nueva tarea: Título" con la fecha y su menú ⋮.
 */
import { computed } from 'vue';
import { FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, MoreOutlined, EyeOutlined, EditOutlined, DeleteOutlined, CheckCircleFilled } from '@ant-design/icons-vue';

const props = defineProps({
    item: { type: Object, required: true },
    teacher: { type: String, default: '' },
    mode: { type: String, default: 'teacher' },   // teacher | student
});
const emit = defineEmits(['open', 'grade', 'edit', 'remove']);
const T = {
    tarea: { i: FileTextOutlined, c: '#1e8e3e', w: 'una nueva tarea' }, proyecto: { i: ProjectOutlined, c: '#7c4ddb', w: 'un nuevo proyecto' },
    actividad: { i: ExperimentOutlined, c: '#12a4a0', w: 'una nueva actividad' }, examen: { i: FormOutlined, c: '#1967d2', w: 'un nuevo examen' },
};
const t = computed(() => T[props.item.type] ?? T.tarea);
/** Estado para el alumno: entregada, calificada o falta entregar. */
const est = computed(() => {
    if (props.mode !== 'student') return null;
    const s = props.item.submission;
    if (s?.score != null) return { l: `${Number(s.score)}/${props.item.max_score}`, c: '#1e8e3e' };
    if (s?.submitted_at) return { l: 'Entregada', c: '#1e8e3e' };
    return props.item.overdue ? { l: 'Falta entregar', c: '#d93025' } : null;
});
</script>

<template>
    <article class="sw" :style="{ '--k': t.c }" @click="emit('open', item)">
        <span class="sw__ic"><component :is="t.i" /></span>
        <div class="sw__t">
            <b>{{ teacher || 'Tu docente' }} ha publicado {{ t.w }}: {{ item.title }}</b>
            <small>
                {{ item.created_date || item.created_label }}<template v-if="item.edited_date"> (Última modificación: {{ item.edited_date }})</template>
                <template v-if="item.topic"> · {{ item.topic }}</template>
                <span v-if="mode === 'teacher' && !item.is_published" class="sw__draft">Borrador</span>
            </small>
        </div>
        <span v-if="est" class="sw__st" :style="{ color: est.c }"><CheckCircleFilled v-if="est.c === '#1e8e3e'" /> {{ est.l }}</span>
        <a-dropdown v-if="mode === 'teacher'" :trigger="['click']" placement="bottomRight">
            <button type="button" class="sw__m" @click.stop><MoreOutlined /></button>
            <template #overlay>
                <a-menu>
                    <a-menu-item key="o" @click="emit('grade', item)"><EyeOutlined /> Ver entregas y calificar</a-menu-item>
                    <a-menu-item key="e" @click="emit('edit', item)"><EditOutlined /> Editar</a-menu-item>
                    <a-menu-item key="d" danger @click="emit('remove', item)"><DeleteOutlined /> Borrar</a-menu-item>
                </a-menu>
            </template>
        </a-dropdown>
    </article>
</template>

<style scoped>
.sw { display: flex; align-items: center; gap: 16px; padding: 14px 10px 14px 18px; border-radius: 16px; background: #fff; border: 1px solid #e1e8f0; cursor: pointer;
    box-shadow: 0 6px 16px -14px rgba(10, 31, 68, .4); transition: border-color .15s, box-shadow .15s; }
.sw:hover { border-color: color-mix(in srgb, var(--k) 35%, #e1e8f0); box-shadow: 0 2px 8px rgba(60, 64, 67, .15); }
.sw__ic { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; font-size: 18px; flex: none; color: color-mix(in srgb, var(--k) 85%, #0b2f55); background: color-mix(in srgb, var(--k) 22%, #fff); }
.sw__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.sw__t b { font-size: 14px; font-weight: 500; color: #1f1f1f; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sw__t small { font-size: 12.5px; color: #444746; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.sw__draft { font-size: 11px; font-weight: 700; color: #b06000; background: #fef7e0; padding: 1px 8px; border-radius: 99px; }
.sw__st { flex: none; font-size: 12.5px; font-weight: 600; display: inline-flex; gap: 5px; align-items: center; }
.sw__m { width: 38px; height: 38px; border-radius: 50%; border: 0; background: none; color: #444746; font-size: 18px; cursor: pointer; flex: none; }
.sw__m:hover { background: rgba(0, 0, 0, .06); }
</style>
