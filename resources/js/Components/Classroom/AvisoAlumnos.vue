<script setup>
/**
 * El docente decide si avisa a los alumnos (y tutores) de la actividad y, si tiene fecha límite,
 * cuánto tiempo antes de la entrega se les manda un recordatorio (solo a quienes no han entregado).
 */
import { computed } from 'vue';
import { BellOutlined } from '@ant-design/icons-vue';

const props = defineProps({ notify: { type: Boolean, default: true }, remind: { type: Number, default: null }, due: { type: String, default: null } });
const emit = defineEmits(['update:notify', 'update:remind']);
const OPTS = [
    { value: null, label: 'Sin recordatorio' }, { value: 60, label: '1 hora antes' }, { value: 180, label: '3 horas antes' }, { value: 720, label: '12 horas antes' },
    { value: 1440, label: '1 día antes' }, { value: 2880, label: '2 días antes' }, { value: 4320, label: '3 días antes' }, { value: 10080, label: '1 semana antes' },
];
const remindVal = computed({ get: () => props.remind ?? null, set: (v) => emit('update:remind', v) });
</script>

<template>
    <div class="av" :class="{ on: notify }">
        <label class="av__sw">
            <span><b><BellOutlined /> Avisar a los alumnos</b><small>{{ notify ? 'Reciben el aviso al publicarse (también sus tutores)' : 'No se les enviará ningún aviso' }}</small></span>
            <a-switch :checked="notify" size="small" @change="(v) => { emit('update:notify', v); if (!v) emit('update:remind', null); }" />
        </label>
        <template v-if="notify">
            <a-select v-model:value="remindVal" :options="OPTS" :disabled="!due" style="width: 100%" />
            <small class="av__h">{{ due ? 'Recordatorio a quienes aún no entregan' : 'Pon una fecha límite para programar el recordatorio' }}</small>
        </template>
    </div>
</template>

<style scoped>
.av { display: flex; flex-direction: column; gap: 8px; padding: 10px 12px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fafbfd; }
.av.on { border-color: #bfe0f5; background: #f4faff; }
.av__sw { display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; }
.av__sw > span { display: flex; flex-direction: column; min-width: 0; }
.av__sw b { font-size: 13px; color: #0b2f55; display: inline-flex; gap: 6px; align-items: center; }
.av__sw small, .av__h { font-size: 11.5px; color: #64748b; }
</style>
