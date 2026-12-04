<script setup>
/**
 * Nuevo aviso o material dentro de Novedades (ocupa el espacio del tablón, no es un modal):
 * texto a la izquierda; archivos, enlaces y Banco de recursos a la derecha.
 */
import { computed, ref } from 'vue';
import {
    NotificationOutlined, FolderOpenOutlined, ArrowLeftOutlined, SendOutlined, PlusOutlined, DeleteOutlined, LinkOutlined, YoutubeOutlined, DatabaseOutlined,
} from '@ant-design/icons-vue';
import MultiFileInput from '@/Components/MultiFileInput.vue';
import BankResourcePicker from '@/Components/Classroom/BankResourcePicker.vue';

const props = defineProps({ form: { type: Object, required: true }, editing: { type: Object, default: null }, classId: { type: Number, required: true } });
const emit = defineEmits(['submit', 'cancel']);
const f = props.form;
const esMat = computed(() => f.type === 'material');
const err = (k) => ({ 'validate-status': f.errors[k] ? 'error' : undefined, help: f.errors[k] });
const linkErr = computed(() => Object.entries(f.errors).find(([k]) => k.startsWith('links'))?.[1]);
const fileErr = computed(() => f.errors.files || Object.entries(f.errors).find(([k]) => k.startsWith('files.'))?.[1]);
const bankOpen = ref(false);
const addFromBank = (list) => list.forEach((l) => { if (f.links.length < 10 && !f.links.some((x) => x.url === l.url)) f.links.push({ url: l.url, title: l.title }); });
</script>

<template>
    <section class="pcm" :style="{ '--k': esMat ? '#f39200' : '#1d7fc9', '--k2': esMat ? '#e0457b' : '#14a39a' }">
        <header class="pcm__h">
            <button type="button" class="pcm__back" title="Volver a Novedades" @click="emit('cancel')"><ArrowLeftOutlined /></button>
            <span class="pcm__ic"><FolderOpenOutlined v-if="esMat" /><NotificationOutlined v-else /></span>
            <div class="pcm__t">
                <b>{{ (editing ? 'Editar ' : 'Nuevo ') + (esMat ? 'material' : 'aviso') }}</b>
                <small>{{ esMat ? 'Diapositivas, PDF, videos o enlaces para la clase' : 'Lo verán todos los alumnos de la clase' }}</small>
            </div>
            <a-segmented v-if="!editing" v-model:value="f.type" class="pcm__type" :options="[{ value: 'aviso', label: 'Aviso' }, { value: 'material', label: 'Material' }]" />
        </header>

        <a-form layout="vertical" class="pcm__b">
            <div class="pcm__main">
                <a-form-item v-if="esMat" label="Título" required v-bind="err('title')"><a-input v-model:value="f.title" size="large" placeholder="Diapositivas del tema 3" /></a-form-item>
                <a-form-item :label="esMat ? 'Descripción (opcional)' : 'Aviso'" v-bind="err('body')" class="pcm__txt">
                    <a-textarea v-model:value="f.body" :rows="esMat ? 9 : 12" :placeholder="esMat ? 'Para qué es este material' : 'Escribe el aviso para tu clase'" />
                </a-form-item>
            </div>
            <div class="pcm__side">
                <a-form-item label="Archivos (hasta 5) · diapositivas, PDF, imágenes, videos" :validate-status="fileErr ? 'error' : undefined" :help="fileErr">
                    <MultiFileInput v-model="f.files" v-model:remove="f.remove_files" :current="editing?.files ?? []" :max="5" :max-mb="50" />
                </a-form-item>
                <a-form-item label="Enlaces (YouTube, Google Drive, sitios web)" :validate-status="linkErr ? 'error' : undefined" :help="linkErr">
                    <div class="pcm__links">
                        <div v-for="(l, i) in f.links" :key="i" class="pcm__lrow">
                            <a-input v-model:value="l.url" placeholder="https://www.youtube.com/watch?v=…"><template #prefix><YoutubeOutlined v-if="/youtu/.test(l.url)" style="color: #e3262b" /><LinkOutlined v-else /></template></a-input>
                            <a-input v-model:value="l.title" placeholder="Título (opcional)" />
                            <a-button class="sg-ab red" @click="f.links.splice(i, 1)"><DeleteOutlined /></a-button>
                        </div>
                        <div v-if="f.links.length < 10" class="pcm__lbtns">
                            <a-button type="dashed" @click="f.links.push({ url: '', title: '' })"><PlusOutlined /> Agregar enlace</a-button>
                            <a-button type="dashed" class="pcm__bank" @click="bankOpen = true"><DatabaseOutlined /> Banco de recursos</a-button>
                        </div>
                    </div>
                    <BankResourcePicker v-model:open="bankOpen" :class-id="classId" :max="10 - f.links.length" @add="addFromBank" />
                </a-form-item>
            </div>
        </a-form>

        <footer class="pcm__f">
            <a-button size="large" @click="emit('cancel')">Cancelar</a-button>
            <a-button type="primary" size="large" class="pcm__ok" :loading="f.processing" @click="emit('submit')"><SendOutlined /> {{ editing ? 'Guardar' : 'Publicar' }}</a-button>
        </footer>
    </section>
</template>

<style scoped>
.pcm { background: #fff; border: 1px solid #e1e8f0; border-radius: 20px; overflow: hidden; box-shadow: 0 18px 36px -28px rgba(10, 31, 68, .6); display: flex; flex-direction: column; }
.pcm__h { display: flex; align-items: center; gap: 12px; padding: 14px 18px; color: #fff; background: linear-gradient(135deg, var(--k), var(--k2)); }
.pcm__back { width: 36px; height: 36px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .18); color: #fff; cursor: pointer; font-size: 15px; flex: none; }
.pcm__back:hover { background: rgba(255, 255, 255, .3); }
.pcm__ic { width: 42px; height: 42px; border-radius: 13px; display: grid; place-items: center; font-size: 20px; background: rgba(255, 255, 255, .2); flex: none; }
.pcm__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.pcm__t b { font-size: 18px; font-weight: 800; }
.pcm__t small { font-size: 12.5px; opacity: .9; }
.pcm__type { flex: none; }
.pcm__b { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 20px; padding: 18px 20px 4px; }
.pcm { min-width: 0; }
.pcm__txt :deep(textarea) { font-size: 15px; line-height: 1.55; border-radius: 14px; }
.pcm__links { display: flex; flex-direction: column; gap: 6px; }
.pcm__lrow { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr) 36px; gap: 6px; }
.pcm__lbtns { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.pcm__bank { color: #0f5a99; border-color: #9cc3e6; }
.pcm__f { display: flex; justify-content: flex-end; gap: 10px; padding: 12px 20px 16px; border-top: 1px solid #eef2f7; }
.pcm__ok { background: linear-gradient(135deg, var(--k), var(--k2)) !important; border: 0 !important; min-width: 150px; font-weight: 700; }
@media (max-width: 1250px) { .pcm__b { grid-template-columns: 1fr; } .pcm__lrow { grid-template-columns: 1fr 36px; } .pcm__lrow > :nth-child(2) { grid-column: 1; } }
</style>
