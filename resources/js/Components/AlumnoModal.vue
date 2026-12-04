<script setup>
/**
 * Alta / edición del expediente del alumno (estilo de los formularios de SIGAM):
 * secciones con título y, en la primera, el cuadro de fotografía a la izquierda
 * (subir o tomar con la cámara) junto a los datos de identificación.
 */
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    UserAddOutlined, EditOutlined, IdcardOutlined, MailOutlined, PhoneOutlined, NumberOutlined,
    AlertOutlined, CameraOutlined, ReadOutlined, HomeOutlined, ContactsOutlined,
} from '@ant-design/icons-vue';
import SgModal from '@/Components/SgModal.vue';
import DateField from '@/Components/DateField.vue';
import AddressFields from '@/Components/AddressFields.vue';
import FotoCaja from '@/Components/FotoCaja.vue';

const props = defineProps({
    open: Boolean,
    student: { type: Object, default: null }, // null = alta
    options: { type: Object, required: true }, // statuses, groups
});
const emit = defineEmits(['update:open']);

const blank = () => ({
    enrollment_number: '', name: '', paternal_surname: '', maternal_surname: '', birth_date: null, curp: '', gender: null,
    email: '', phone: '', address: '', postal_code: '', colony: '', municipality: '', state: '', emergency_contact_name: '', emergency_contact_phone: '',
    status: 'activo', photo_publication_consent: false, photo: null, remove_photo: false, group_id: null,
});
const form = useForm(blank());
watch(() => props.open, (v) => {
    if (!v) return;
    form.clearErrors();
    Object.assign(form, blank(), props.student ? Object.fromEntries(Object.keys(blank()).map((k) => [k, props.student[k] ?? blank()[k]])) : {});
    form.photo = null;
    form.remove_photo = false;
}, { immediate: true });

const err = (k) => ({ 'validate-status': form.errors[k] ? 'error' : undefined, help: form.errors[k] });

function save() {
    const opts = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
        onError: () => setTimeout(() => document.querySelector('.am .ant-form-item-has-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' }), 50),
    };
    form.transform((d) => ({ ...d, remove_photo: d.remove_photo ? 1 : 0, photo_publication_consent: d.photo_publication_consent ? 1 : 0 }));
    props.student ? form.post(route('alumnos.update', props.student.id), opts) : form.post(route('alumnos.store'), opts);
}
</script>

<template>
    <SgModal :open="open" :title="student ? 'Editar expediente' : 'Registrar alumno'" :subtitle="student ? `${student.name} ${student.paternal_surname}` : 'La matrícula se asigna automáticamente si la dejas vacía'"
        :icon="student ? EditOutlined : UserAddOutlined" width="min(1040px, 96vw)" :loading="form.processing" @update:open="emit('update:open', $event)" @ok="save">
        <a-form layout="vertical" class="am">
            <!-- Identificación -->
            <section class="am__sec">
                <h4><IdcardOutlined /> Datos personales</h4>
                <div class="am__id">
                    <div>
                        <FotoCaja v-model="form.photo" :actual="student?.photo_url" @quitar="form.remove_photo = true" />
                        <p v-if="form.errors.photo" class="am__err">{{ form.errors.photo }}</p>
                    </div>
                    <div class="am__grid">
                        <a-form-item label="Nombre(s)" required v-bind="err('name')"><a-input v-model:value="form.name"><template #prefix><IdcardOutlined style="color: #1d7fc9" /></template></a-input></a-form-item>
                        <a-form-item label="Apellido paterno" required v-bind="err('paternal_surname')"><a-input v-model:value="form.paternal_surname" /></a-form-item>
                        <a-form-item label="Apellido materno" v-bind="err('maternal_surname')"><a-input v-model:value="form.maternal_surname" /></a-form-item>
                        <a-form-item label="Fecha de nacimiento" v-bind="err('birth_date')"><DateField v-model:value="form.birth_date" limite="nacimiento" /></a-form-item>
                        <a-form-item label="CURP" v-bind="err('curp')" class="am__hint-item">
                            <a-input v-upper v-model:value="form.curp" :maxlength="18" style="text-transform: uppercase" placeholder="18 caracteres" />
                            <small class="am__hint">Para entrar a SIGUE el alumno usa su correo.</small>
                        </a-form-item>
                        <a-form-item label="Sexo" v-bind="err('gender')">
                            <a-select v-model:value="form.gender" allow-clear placeholder="Selecciona" :options="[{ value: 'F', label: 'Mujer' }, { value: 'M', label: 'Hombre' }, { value: 'X', label: 'No binario' }]" />
                        </a-form-item>
                    </div>
                </div>
            </section>

            <!-- Escolar y contacto -->
            <div class="am__2">
                <section class="am__sec">
                    <h4><ReadOutlined /> Datos escolares</h4>
                    <div class="am__grid">
                        <a-form-item label="Matrícula" v-bind="err('enrollment_number')" class="am__hint-item">
                            <a-input v-model:value="form.enrollment_number" placeholder="Automática"><template #prefix><NumberOutlined style="color: #7c4ddb" /></template></a-input>
                            <small class="am__hint">Déjala vacía para generarla.</small>
                        </a-form-item>
                        <a-form-item label="Estado" v-bind="err('status')"><a-select v-model:value="form.status" :options="options.statuses" /></a-form-item>
                        <a-form-item v-if="!student" label="Inscribir en grupo" v-bind="err('group_id')" class="am__full am__hint-item">
                            <a-select v-model:value="form.group_id" allow-clear show-search option-filter-prop="label" :options="options.groups" placeholder="Opcional" />
                            <small class="am__hint">Queda pendiente de autorización en Inscripciones.</small>
                        </a-form-item>
                        <a-form-item class="am__full">
                            <a-checkbox v-model:checked="form.photo_publication_consent"><CameraOutlined /> Autoriza publicar su fotografía (anuario)</a-checkbox>
                        </a-form-item>
                    </div>
                </section>
                <section class="am__sec">
                    <h4><ContactsOutlined /> Contacto</h4>
                    <div class="am__grid one">
                        <a-form-item label="Correo" v-bind="err('email')"><a-input v-model:value="form.email" placeholder="correo@ejemplo.com"><template #prefix><MailOutlined style="color: #e0457b" /></template></a-input></a-form-item>
                        <a-form-item label="Teléfono" v-bind="err('phone')"><a-input v-digits="10" v-model:value="form.phone" placeholder="10 dígitos"><template #prefix><PhoneOutlined style="color: #2e9b43" /></template></a-input></a-form-item>
                    </div>
                </section>
            </div>

            <!-- Domicilio -->
            <section class="am__sec">
                <h4><HomeOutlined /> Domicilio</h4>
                <div class="am__grid"><AddressFields :form="form" :errors="form.errors" class="am__full" /></div>
            </section>

            <!-- Emergencia -->
            <section class="am__sec emer">
                <h4><AlertOutlined /> Contacto de emergencia</h4>
                <div class="am__grid">
                    <a-form-item label="Nombre" v-bind="err('emergency_contact_name')"><a-input v-model:value="form.emergency_contact_name" placeholder="¿A quién llamamos?"><template #prefix><AlertOutlined style="color: #e3262b" /></template></a-input></a-form-item>
                    <a-form-item label="Teléfono" v-bind="err('emergency_contact_phone')"><a-input v-digits="10" v-model:value="form.emergency_contact_phone" placeholder="10 dígitos"><template #prefix><PhoneOutlined style="color: #e3262b" /></template></a-input></a-form-item>
                </div>
            </section>
        </a-form>
    </SgModal>
</template>

<style scoped>
.am { display: flex; flex-direction: column; gap: 14px; }
.am__sec { border: 1px solid #e3eaf3; border-radius: 16px; padding: 14px 16px 2px; background: linear-gradient(180deg, #fbfdff, #fff 60%); }
.am__sec h4 { margin: 0 0 12px; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #1d7fc9; display: flex; gap: 8px; align-items: center; }
.am__sec.emer h4 { color: #c81e24; }
.am__sec.emer { background: linear-gradient(180deg, #fff9f9, #fff 60%); border-color: #f6dede; }
.am__id { display: flex; gap: 20px; align-items: flex-start; }
.am__grid { flex: 1; min-width: 0; display: grid; grid-template-columns: 1fr 1fr; column-gap: 14px; }
.am__grid.one { grid-template-columns: 1fr; }
.am__full { grid-column: 1 / -1; }
.am__2 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 14px; }
.am__hint { display: block; margin-top: 4px; font-size: 11.5px; color: #64748b; }
.am__err { margin: 6px 0 0; font-size: 12px; color: #c81e24; width: 180px; }
@media (max-width: 820px) {
    .am__id { flex-direction: column; align-items: center; }
    .am__grid, .am__2 { grid-template-columns: 1fr; }
    .am__id .am__grid { width: 100%; }
}
</style>
