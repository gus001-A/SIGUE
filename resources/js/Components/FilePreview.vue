<script setup>
/**
 * Miniatura con vista previa de un archivo: imagen, primera página del PDF o video.
 * Acepta un archivo guardado ({ name, url }) o uno recién elegido (File). Al darle clic se abre en el visor.
 *   <FilePreview :file="f" />            <FilePreview :local="fileObject" />
 */
import { computed, onBeforeUnmount } from 'vue';
import { FilePdfOutlined, FileWordOutlined, FileExcelOutlined, FileOutlined, PlayCircleFilled, FilePptOutlined } from '@ant-design/icons-vue';
import { openFile, fileKind } from '@/lib/viewer';

const props = defineProps({
    file: { type: Object, default: null },     // { name, url }
    local: { type: Object, default: null },    // File
    height: { type: Number, default: 120 },
    subtitle: { type: String, default: 'Archivo adjunto' },
});
let blob = null;
const src = computed(() => {
    if (props.file) return props.file.url;
    if (blob) URL.revokeObjectURL(blob);
    blob = props.local ? URL.createObjectURL(props.local) : null;
    return blob;
});
onBeforeUnmount(() => blob && URL.revokeObjectURL(blob));
const name = computed(() => props.file?.name ?? props.local?.name ?? '');
const kind = computed(() => fileKind(name.value, props.file?.url ?? '', props.local?.type ?? ''));
const ext = computed(() => name.value.split('.').pop().toLowerCase());
const ICON = computed(() => (['doc', 'docx', 'odt', 'rtf'].includes(ext.value) ? [FileWordOutlined, '#0461d8'] : ['xls', 'xlsx', 'csv', 'ods'].includes(ext.value) ? [FileExcelOutlined, '#1d8a4e']
    : ['ppt', 'pptx', 'odp'].includes(ext.value) ? [FilePptOutlined, '#d24726'] : [FileOutlined, '#64748b']));
const open = () => openFile({ url: src.value, name: name.value, title: name.value, subtitle: props.subtitle, download: props.local ? src.value : null });
</script>

<template>
    <button type="button" class="fp" :class="`is-${kind}`" :style="{ '--h': height + 'px' }" :title="name" @click.stop="open">
        <span class="fp__stage">
            <img v-if="kind === 'image'" :src="src" alt="" loading="lazy" />
            <iframe v-else-if="kind === 'pdf'" :src="src + '#toolbar=0&navpanes=0&view=FitH'" tabindex="-1" title="" />
            <template v-else-if="kind === 'video'">
                <video :src="src + (file ? '#t=0.5' : '')" preload="metadata" muted playsinline />
                <PlayCircleFilled class="fp__play" />
            </template>
            <component :is="ICON[0]" v-else class="fp__ic" :style="{ color: ICON[1] }" />
        </span>
        <span class="fp__n"><FilePdfOutlined v-if="kind === 'pdf'" style="color: #d9363e" /><b>{{ name }}</b></span>
    </button>
</template>

<style scoped>
.fp { display: flex; flex-direction: column; width: 100%; min-width: 0; padding: 0; border: 1px solid #e1e8f0; border-radius: 12px; background: #fff; overflow: hidden; cursor: pointer;
    font-family: inherit; text-align: left; transition: border-color .15s, box-shadow .15s; }
.fp:hover { border-color: #1d7fc9; box-shadow: 0 8px 18px -14px rgba(29, 127, 201, .9); }
.fp__stage { position: relative; height: var(--h); display: grid; place-items: center; overflow: hidden; background: #f1f5f9; }
.fp__stage img, .fp__stage video { width: 100%; height: 100%; object-fit: cover; }
.fp__stage iframe { width: 100%; height: calc(var(--h) * 3); border: 0; pointer-events: none; align-self: start; background: #fff; }
.is-video .fp__stage { background: #0b1220; }
.fp__play { position: absolute; font-size: 38px; color: #fff; filter: drop-shadow(0 2px 6px rgba(0, 0, 0, .5)); }
.fp__ic { font-size: 40px; }
.fp__n { display: flex; align-items: center; gap: 6px; padding: 7px 10px; border-top: 1px solid #eef2f7; font-size: 12px; min-width: 0; }
.fp__n b { font-weight: 600; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
