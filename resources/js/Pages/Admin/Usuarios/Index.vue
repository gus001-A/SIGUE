<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
    UsergroupAddOutlined, PlusOutlined, KeyOutlined, PoweroffOutlined, UserOutlined, SafetyOutlined, ClockCircleOutlined,
    FlagOutlined, SettingOutlined, EditOutlined, MailOutlined, PhoneOutlined, LockOutlined, CheckCircleOutlined, StopOutlined,
    IdcardOutlined, CrownOutlined, ReadOutlined, TeamOutlined, SmileOutlined, BankOutlined, DatabaseOutlined, GlobalOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHead from '@/Components/PageHead.vue';
import StatCard from '@/Components/StatCard.vue';
import SgTable from '@/Components/SgTable.vue';
import SgModal from '@/Components/SgModal.vue';
import { confirmAction } from '@/lib/notify';

/** global: vista del superadministrador (todas las instituciones y cuentas globales). */
const props = defineProps({ items: Array, options: Object, filters: Object, global: { type: Boolean, default: false } });
const page = usePage();
const me = page.props.auth.user.id;
const R = (n, id) => route((props.global ? 'superadmin.usuarios.' : 'usuarios.') + n, id);

const open = ref(false);
const editing = ref(null);
const blank = { name: '', paternal_surname: '', maternal_surname: '', email: '', phone: '', institution_id: null, campus_id: null, is_active: true, roles: [], password: '', assign_campus: false };
const form = useForm({ ...blank });
const err = (k) => ({ 'validate-status': form.errors[k] ? 'error' : undefined, help: form.errors[k] });

// Cada usuario tiene un solo rol.
const rol = computed({ get: () => form.roles[0] ?? null, set: (v) => (form.roles = v ? [v] : []) });
const esGlobal = computed(() => (props.options.globales ?? []).includes(rol.value));
const planteles = computed(() => props.options.institutions?.find((i) => i.value === form.institution_id)?.campuses ?? []);
watch(() => form.institution_id, (v, antes) => { if (antes !== undefined && v !== antes && !planteles.value.some((c) => c.value === form.campus_id)) form.campus_id = null; });

function create() { editing.value = null; Object.assign(form, blank); form.clearErrors(); open.value = true; }
function edit(r) {
    editing.value = r;
    Object.assign(form, { ...blank, ...r, roles: r.roles.slice(0, 1), password: '', assign_campus: !!r.campus_id });
    form.clearErrors(); open.value = true;
}
function submit() {
    if (!props.global) form.campus_id = form.assign_campus ? page.props.campus?.id : null;
    else if (esGlobal.value) { form.institution_id = null; form.campus_id = null; }
    const o = { preserveScroll: true, onSuccess: () => (open.value = false) };
    editing.value ? form.put(R('update', editing.value.id), o) : form.post(R('store'), o);
}
const toggle = (r) => confirmAction({ title: r.is_active ? '¿Desactivar usuario?' : '¿Activar usuario?', tone: r.is_active ? 'delete' : 'success',
    content: r.is_active ? `${r.full_name} ya no podrá iniciar sesión.` : `${r.full_name} podrá volver a iniciar sesión.`, okText: r.is_active ? 'Sí, desactivar' : 'Sí, activar',
    onOk: () => router.post(R('toggle', r.id), {}, { preserveScroll: true }) });
const resetPwd = (r) => confirmAction({ title: '¿Restablecer contraseña?', content: 'Se generará una contraseña temporal para ' + r.email, tone: 'warn', okText: 'Sí, restablecer',
    onOk: () => router.post(R('password', r.id), {}, { preserveScroll: true }) });

// Ícono y color de cada rol
const ESTILOS = {
    superadmin: { i: GlobalOutlined, c: '#0b3f6e' }, director: { i: CrownOutlined, c: '#7c3aed' }, admin: { i: SettingOutlined, c: '#1d7fc9' },
    docente: { i: ReadOutlined, c: '#2e9b43' }, tutor: { i: TeamOutlined, c: '#f39200' }, alumno: { i: SmileOutlined, c: '#e0457b' },
    depurador: { i: DatabaseOutlined, c: '#0f766e' },
};
const estilo = (slug) => ESTILOS[slug] ?? { i: SafetyOutlined, c: '#64748b' };
const nombreCompleto = computed(() => [form.name, form.paternal_surname, form.maternal_surname].filter((x) => x?.trim()).join(' '));
const iniciales = computed(() => ((form.name?.trim()[0] ?? '') + (form.paternal_surname?.trim()[0] ?? '')).toUpperCase() || '?');
const rolElegido = computed(() => props.options.roles.find((r) => r.value === rol.value));
const institucionElegida = computed(() => props.options.institutions?.find((i) => i.value === form.institution_id)?.label);

const roleOptions = props.options.roles.map((r) => ({ value: r.label, label: r.label }));
const columns = [
    { title: 'Usuario', key: 'name', icon: UserOutlined, filterValue: (r) => `${r.full_name} ${r.email}` },
    { title: 'Rol', key: 'roles', icon: SafetyOutlined, filter: 'select', filterOptions: roleOptions, filterValue: (r) => r.role_names },
    ...(props.global ? [{ title: 'Institución', key: 'institution', icon: BankOutlined, filter: 'select', filterValue: (r) => r.institution ?? 'Global (sin institución)' }] : []),
    { title: 'Plantel', key: 'campus', icon: FlagOutlined, filter: 'select', filterValue: (r) => r.campus ?? 'Todos los planteles' },
    { title: 'Último acceso', key: 'last_login', dataIndex: 'last_login', icon: ClockCircleOutlined, width: 160 },
    { title: 'Estado', key: 'active', icon: CheckCircleOutlined, width: 120, filter: 'select', filterValue: (r) => (r.is_active ? 'Activo' : 'Inactivo') },
    { title: 'Acciones', key: 'actions', icon: SettingOutlined, width: 150, align: 'center' },
];
</script>

<template>
    <AppLayout title="Usuarios">
        <PageHead title="Usuarios" :subtitle="global ? 'Usuarios de todas las instituciones y cuentas globales (administradores generales y depuradores del banco)' : 'Cuentas de acceso de la institución (cada usuario tiene un solo rol)'" :icon="UsergroupAddOutlined">
            <template #actions><a-button type="primary" size="large" @click="create"><template #icon><PlusOutlined /></template>Nuevo usuario</a-button></template>
        </PageHead>

        <div class="sg-stats">
            <StatCard label="Usuarios" :value="items.length" :icon="UserOutlined" color="indigo" />
            <StatCard label="Activos" :value="items.filter((u) => u.is_active).length" :icon="CheckCircleOutlined" color="green" />
            <StatCard label="Inactivos" :value="items.filter((u) => !u.is_active).length" :icon="StopOutlined" color="red" />
            <StatCard label="Nunca han ingresado" :value="items.filter((u) => !u.last_login).length" :icon="ClockCircleOutlined" color="amber" />
        </div>

        <a-card :bordered="false" class="sg-fill">
            <SgTable :columns="columns" :data-source="items" unit="usuarios">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'name'">
                        <div class="sg-who"><span class="sg-av">{{ record.name[0] }}{{ record.paternal_surname?.[0] }}</span><span><b>{{ record.full_name }}</b><small><MailOutlined /> {{ record.email }}</small></span></div>
                    </template>
                    <template v-else-if="column.key === 'roles'"><span v-for="(r, i) in record.role_names" :key="r" class="sg-chip" :style="{ '--c': estilo(record.roles[i]).c, margin: '2px' }"><component :is="estilo(record.roles[i]).i" /> {{ r }}</span></template>
                    <template v-else-if="column.key === 'institution'"><span class="sg-chip" :style="{ '--c': record.institution ? '#0b3f6e' : '#0f766e' }"><BankOutlined v-if="record.institution" /><GlobalOutlined v-else /> {{ record.institution || 'Global' }}</span></template>
                    <template v-else-if="column.key === 'campus'"><span class="sg-chip" style="--c: #f39200"><FlagOutlined /> {{ record.campus || 'Todos' }}</span></template>
                    <template v-else-if="column.key === 'last_login'">{{ record.last_login || 'Nunca' }}</template>
                    <template v-else-if="column.key === 'active'"><a-badge :status="record.is_active ? 'success' : 'default'" :text="record.is_active ? 'Activo' : 'Inactivo'" /></template>
                    <template v-else-if="column.key === 'actions'">
                        <div class="sg-actions">
                            <a-tooltip title="Editar"><a-button class="sg-ab navy" @click="edit(record)"><EditOutlined /></a-button></a-tooltip>
                            <a-tooltip title="Restablecer contraseña"><a-button class="sg-ab orange" @click="resetPwd(record)"><KeyOutlined /></a-button></a-tooltip>
                            <a-tooltip v-if="record.id !== me" :title="record.is_active ? 'Desactivar' : 'Activar'"><a-button class="sg-ab" :class="record.is_active ? 'red' : 'green'" @click="toggle(record)"><PoweroffOutlined /></a-button></a-tooltip>
                        </div>
                    </template>
                </template>
            </SgTable>
        </a-card>

        <SgModal v-model:open="open" :title="editing ? 'Editar usuario' : 'Nuevo usuario'" :subtitle="editing ? editing.email : 'Cuenta de acceso a SIGUE'" :icon="UsergroupAddOutlined" :loading="form.processing" @ok="submit">
            <a-form layout="vertical" class="um">
                <!-- Vista previa de la cuenta -->
                <div class="um-prev">
                    <span class="um-av">{{ iniciales }}</span>
                    <div class="um-prev__txt">
                        <b>{{ nombreCompleto || 'Nombre del usuario' }}</b>
                        <small><MailOutlined /> {{ form.email || 'correo@ejemplo.mx' }}</small>
                    </div>
                    <div class="um-prev__chips">
                        <span v-if="rolElegido" class="um-chip" :style="{ '--c': estilo(rolElegido.value).c }"><component :is="estilo(rolElegido.value).i" /> {{ rolElegido.label }}</span>
                        <span v-else class="um-chip vacio">Sin rol</span>
                        <span v-if="global && !esGlobal && institucionElegida" class="um-chip" style="--c: #0b3f6e"><BankOutlined /> {{ institucionElegida }}</span>
                    </div>
                </div>

                <section class="um-card">
                    <div class="sg-sec" style="--c: #1d7fc9"><IdcardOutlined /> Datos personales</div>
                    <div class="um-g3">
                        <a-form-item label="Nombre(s)" required v-bind="err('name')"><a-input v-model:value="form.name" placeholder="Ej. Elena"><template #prefix><UserOutlined style="color: #1d7fc9" /></template></a-input></a-form-item>
                        <a-form-item label="Apellido paterno" v-bind="err('paternal_surname')"><a-input v-model:value="form.paternal_surname" placeholder="Ej. Salazar" /></a-form-item>
                        <a-form-item label="Apellido materno" v-bind="err('maternal_surname')"><a-input v-model:value="form.maternal_surname" placeholder="Ej. Díaz" /></a-form-item>
                    </div>
                </section>

                <section class="um-card">
                    <div class="sg-sec" style="--c: #e0457b"><LockOutlined /> Acceso y contacto</div>
                    <div class="um-g3">
                        <a-form-item label="Correo" required v-bind="err('email')"><a-input v-model:value="form.email" placeholder="usuario@escuela.mx"><template #prefix><MailOutlined style="color: #e0457b" /></template></a-input></a-form-item>
                        <a-form-item :label="editing ? 'Nueva contraseña' : 'Contraseña'" v-bind="err('password')" :extra="editing ? 'Déjala vacía para no cambiarla' : 'Vacía = se genera una temporal'">
                            <a-input-password v-model:value="form.password" placeholder="••••••••"><template #prefix><LockOutlined style="color: #f39200" /></template></a-input-password>
                        </a-form-item>
                        <a-form-item label="Teléfono" v-bind="err('phone')" extra="Opcional"><a-input v-digits="10" v-model:value="form.phone" placeholder="10 dígitos"><template #prefix><PhoneOutlined style="color: #2e9b43" /></template></a-input></a-form-item>
                    </div>
                </section>

                <section class="um-card">
                    <div class="sg-sec" style="--c: #2e9b43"><SafetyOutlined /> Rol del usuario <span class="um-count">Elige solo uno</span></div>
                    <p v-if="editing?.id === me" class="um-aviso"><LockOutlined /> No puedes cambiar tu propio rol.</p>
                    <a-form-item v-bind="err('roles')" class="um-roles-fi">
                        <a-radio-group v-model:value="rol" :disabled="editing?.id === me" class="roles">
                            <label v-for="r in options.roles" :key="r.value" class="role" :class="{ on: rol === r.value, off: editing?.id === me }" :style="{ '--c': estilo(r.value).c }">
                                <span class="role__ic"><component :is="estilo(r.value).i" /></span>
                                <span class="role__txt"><b>{{ r.label }}</b><small>{{ r.description }}</small></span>
                                <a-radio :value="r.value" class="role__ck" />
                            </label>
                        </a-radio-group>
                    </a-form-item>
                </section>

                <!-- Superadministrador: institución y plantel del usuario -->
                <section v-if="global" class="um-card">
                    <div class="sg-sec" style="--c: #0b3f6e"><BankOutlined /> Institución</div>
                    <p v-if="esGlobal" class="um-global"><GlobalOutlined /> {{ rolElegido?.label }} es una cuenta global: no pertenece a ninguna institución.</p>
                    <div v-else class="um-g2">
                        <a-form-item label="Institución" required v-bind="err('institution_id')">
                            <a-select v-model:value="form.institution_id" :options="options.institutions" show-search option-filter-prop="label" placeholder="Elige la institución" :disabled="editing?.id === me" />
                        </a-form-item>
                        <a-form-item label="Plantel" v-bind="err('campus_id')" extra="Vacío = todos los planteles">
                            <a-select v-model:value="form.campus_id" :options="planteles" allow-clear placeholder="Todos los planteles" :disabled="!form.institution_id || editing?.id === me" />
                        </a-form-item>
                    </div>
                </section>

                <label v-else class="um-plantel" :class="{ on: form.assign_campus }">
                    <span class="role__ic" style="--c: #f39200"><FlagOutlined /></span>
                    <span class="role__txt"><b>Limitar al plantel {{ page.props.campus?.name }}</b><small>{{ form.assign_campus ? 'Solo verá la información de este plantel.' : 'Tiene acceso a todos los planteles.' }}</small></span>
                    <a-switch v-model:checked="form.assign_campus" />
                </label>
            </a-form>
        </SgModal>
    </AppLayout>
</template>

<style scoped>
.um { display: flex; flex-direction: column; gap: 14px; padding-bottom: 12px; }
.um-g3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 14px; }
.um-g3 :deep(.ant-form-item) { margin-bottom: 4px; }
.um-g3 :deep(.ant-form-item-extra) { font-size: 11px; color: #94a3b8; min-height: 0; }

/* Vista previa */
.um-prev { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 16px; background: linear-gradient(135deg, #f0f7fd, #effaf8); border: 1px solid #dbeaf6; flex-wrap: wrap; }
.um-av { width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center; flex: none; font-weight: 800; font-size: 16px; color: #fff; background: linear-gradient(135deg, #1d7fc9, #14a39a); box-shadow: 0 8px 16px -8px rgba(29, 127, 201, .7); }
.um-prev__txt { display: flex; flex-direction: column; min-width: 0; flex: 1; }
.um-prev__txt b { font-size: 15px; color: #0b2f55; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.um-prev__txt small { font-size: 12px; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.um-prev__chips { display: flex; gap: 6px; flex-wrap: wrap; }
.um-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 99px; font-size: 11.5px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); }
.um-chip.vacio { color: #94a3b8; background: #f1f5f9; }

.um-card { padding: 14px 16px 10px; border: 1px solid #eef2f7; border-radius: 16px; background: #fff; }
.um-card :deep(.sg-sec) { margin-bottom: 12px; }
.um-count { margin-left: auto; font-size: 11.5px; font-weight: 700; color: #2e9b43; background: #eaf7ec; padding: 2px 10px; border-radius: 99px; }
.um-aviso { margin: -4px 0 10px; font-size: 12px; color: #b45309; }
.um-roles-fi { margin-bottom: 4px !important; }
.um-g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 14px; }
.um-g2 :deep(.ant-form-item) { margin-bottom: 4px; }
.um-g2 :deep(.ant-form-item-extra) { font-size: 11px; color: #94a3b8; min-height: 0; }
.um-global { margin: 0 0 6px; padding: 10px 12px; border-radius: 12px; background: #ecfdf5; color: #0f766e; font-size: 12.5px; font-weight: 600; }

/* Roles como tarjetas */
.roles { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; width: 100%; }
.role { position: relative; display: flex; gap: 10px; align-items: center; padding: 10px 12px; border: 1.5px solid #e8edf3; border-radius: 14px; cursor: pointer; background: #fff; transition: border-color .15s, background .15s, box-shadow .15s, transform .15s; min-width: 0; }
.role:hover { border-color: color-mix(in srgb, var(--c) 45%, #fff); transform: translateY(-1px); }
.role.on { border-color: var(--c); background: color-mix(in srgb, var(--c) 6%, #fff); box-shadow: 0 8px 18px -12px var(--c); }
.role.off { cursor: not-allowed; opacity: .75; transform: none; }
.role__ic { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; flex: none; font-size: 16px; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); transition: all .15s; }
.role.on .role__ic, .um-plantel.on .role__ic { color: #fff; background: var(--c); }
.role__txt { display: flex; flex-direction: column; min-width: 0; flex: 1; white-space: normal; overflow-wrap: anywhere; }
.role__txt b { font-size: 13.5px; color: #0f172a; }
.role__txt small { font-size: 11.5px; color: #94a3b8; line-height: 1.35; }
.role__ck { margin-left: auto; }

/* Plantel */
.um-plantel { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border: 1.5px dashed #f5c98a; border-radius: 14px; background: #fffaf2; cursor: pointer; transition: all .15s; }
.um-plantel.on { border-style: solid; border-color: #f39200; background: #fff4e3; }

@media (max-width: 760px) { .roles, .um-g3, .um-g2 { grid-template-columns: 1fr; } }
</style>
