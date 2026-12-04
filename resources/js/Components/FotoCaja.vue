<script setup>
/**
 * Cuadro de fotografía (como en SIGAM): vista previa grande, "Subir foto", "Tomar foto" con la
 * cámara del equipo (o del celular) y "Quitar". Entrega un File en v-model.
 *   <FotoCaja v-model="form.photo" :actual="alumno?.photo_url" @quitar="form.remove_photo = true" />
 */
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { CameraOutlined, UploadOutlined, DeleteOutlined, UserOutlined, CheckOutlined, ReloadOutlined, CloseOutlined } from '@ant-design/icons-vue';
import { message } from '@/lib/notify';

const foto = defineModel({ type: [File, null], default: null });
const props = defineProps({ actual: { type: String, default: null }, maxMb: { type: Number, default: 3 }, color: { type: String, default: '#1d7fc9' } });
const emit = defineEmits(['quitar']);

const quitada = ref(false);
const previa = ref(null);
watch(foto, (f) => {
    if (previa.value) URL.revokeObjectURL(previa.value);
    previa.value = f ? URL.createObjectURL(f) : null;
    if (f) quitada.value = false;
}, { immediate: true });
watch(() => props.actual, () => (quitada.value = false));
const src = computed(() => previa.value || (!quitada.value ? props.actual : null));

const input = ref(null);
function elegir(e) {
    const f = e.target.files?.[0];
    e.target.value = '';
    if (!f) return;
    if (!f.type.startsWith('image/')) { message.warning('Elige una imagen (JPG o PNG).'); return; }
    if (f.size > props.maxMb * 1048576) { message.warning(`La foto puede pesar máximo ${props.maxMb} MB.`); return; }
    foto.value = f;
}
function quitar() {
    foto.value = null;
    quitada.value = true;
    emit('quitar');
}

// ---- Cámara ----
const camara = ref(false);
const video = ref(null);
const capturada = ref(null);
let stream = null;
const inputCamara = ref(null);
async function abrirCamara() {
    if (!navigator.mediaDevices?.getUserMedia) { inputCamara.value?.click(); return; } // celular sin acceso: usa la cámara nativa
    capturada.value = null;
    camara.value = true;
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 960 } }, audio: false });
        await nextTick();
        if (video.value) { video.value.srcObject = stream; await video.value.play(); }
    } catch (e) {
        camara.value = false;
        message.warning('No se pudo usar la cámara. Revisa los permisos del navegador.');
    }
}
function cerrarCamara() {
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    camara.value = false;
}
function capturar() {
    const v = video.value;
    if (!v) return;
    const lado = Math.min(v.videoWidth, v.videoHeight);
    const c = document.createElement('canvas');
    c.width = 720; c.height = 720;
    c.getContext('2d').drawImage(v, (v.videoWidth - lado) / 2, (v.videoHeight - lado) / 2, lado, lado, 0, 0, 720, 720);
    capturada.value = c.toDataURL('image/jpeg', 0.9);
}
async function usarCaptura() {
    const blob = await (await fetch(capturada.value)).blob();
    foto.value = new File([blob], 'foto.jpg', { type: 'image/jpeg' });
    cerrarCamara();
}
onBeforeUnmount(() => { cerrarCamara(); if (previa.value) URL.revokeObjectURL(previa.value); });
</script>

<template>
    <div class="fc" :style="{ '--fc': color }">
        <div class="fc__caja" :class="{ vacia: !src }" @click="!src && input?.click()">
            <img v-if="src" :src="src" alt="Fotografía" />
            <template v-else><CameraOutlined /><small>Sin foto</small></template>
            <span v-if="foto" class="fc__nueva">Nueva</span>
        </div>
        <button type="button" class="fc__b" @click="input?.click()"><UploadOutlined /> Subir foto</button>
        <button type="button" class="fc__b" @click="abrirCamara"><CameraOutlined /> Tomar foto</button>
        <button v-if="src" type="button" class="fc__b quitar" @click="quitar"><DeleteOutlined /> Quitar</button>
        <small class="fc__ayuda">JPG o PNG · máx. {{ maxMb }} MB</small>
        <input ref="input" type="file" accept="image/*" hidden @change="elegir" />
        <input ref="inputCamara" type="file" accept="image/*" capture="user" hidden @change="elegir" />

        <a-modal :open="camara" :footer="null" :width="460" centered destroy-on-close :closable="false" @cancel="cerrarCamara">
            <div class="cam">
                <div class="cam__h"><b><CameraOutlined /> Tomar foto</b><button type="button" @click="cerrarCamara"><CloseOutlined /></button></div>
                <div class="cam__v">
                    <img v-if="capturada" :src="capturada" alt="" />
                    <video v-show="!capturada" ref="video" autoplay playsinline muted />
                    <i v-if="!capturada" class="cam__guia" />
                </div>
                <div class="cam__a">
                    <template v-if="!capturada">
                        <a-button size="large" @click="cerrarCamara">Cancelar</a-button>
                        <a-button type="primary" size="large" @click="capturar"><CameraOutlined /> Capturar</a-button>
                    </template>
                    <template v-else>
                        <a-button size="large" @click="capturada = null"><ReloadOutlined /> Repetir</a-button>
                        <a-button type="primary" size="large" @click="usarCaptura"><CheckOutlined /> Usar esta foto</a-button>
                    </template>
                </div>
            </div>
        </a-modal>
    </div>
</template>

<style scoped>
.fc { display: flex; flex-direction: column; gap: 8px; width: 180px; flex: none; }
.fc__caja { position: relative; width: 180px; height: 180px; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px;
    background: linear-gradient(160deg, color-mix(in srgb, var(--fc) 10%, #fff), color-mix(in srgb, var(--fc) 4%, #fff)); border: 1.5px solid color-mix(in srgb, var(--fc) 25%, #fff); }
.fc__caja.vacia { cursor: pointer; border-style: dashed; color: color-mix(in srgb, var(--fc) 70%, #0b2f55); }
.fc__caja.vacia:hover { border-color: var(--fc); }
.fc__caja.vacia .anticon { font-size: 36px; }
.fc__caja small { font-size: 12.5px; font-weight: 600; color: #64748b; }
.fc__caja img { width: 100%; height: 100%; object-fit: cover; }
.fc__nueva { position: absolute; top: 8px; left: 8px; font-size: 10.5px; font-weight: 800; color: #fff; background: #2e9b43; padding: 2px 8px; border-radius: 99px; }
.fc__b { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 36px; border-radius: 10px; border: 1px solid #d9e2ec; background: #fff; color: #1f2d3d;
    font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: border-color .15s, color .15s; }
.fc__b:hover { border-color: var(--fc); color: var(--fc); }
.fc__b.quitar { color: #c81e24; border-color: #f4c7c7; }
.fc__ayuda { font-size: 11.5px; color: #94a3b8; text-align: center; }
.cam__h { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.cam__h b { font-size: 16px; display: inline-flex; gap: 8px; align-items: center; }
.cam__h button { border: 0; background: #f1f5f9; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; }
.cam__v { position: relative; aspect-ratio: 1; border-radius: 16px; overflow: hidden; background: #000; }
.cam__v video, .cam__v img { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
.cam__v img { transform: none; }
.cam__guia { position: absolute; inset: 14%; border-radius: 50%; border: 3px dashed rgba(255, 255, 255, .6); pointer-events: none; }
.cam__a { display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px; }
</style>
