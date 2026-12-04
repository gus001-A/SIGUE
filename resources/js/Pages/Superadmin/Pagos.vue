<script setup>
/**
 * Pagos de las instituciones (solo superadministrador): lo que SIGUE le cobra a cada cliente.
 * Resumen de cobranza, estado por institución, cargos por periodo y pagos recibidos con comprobante.
 */
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    DollarOutlined, PlusOutlined, BankOutlined, WalletOutlined, WarningOutlined, RiseOutlined, CalendarOutlined, FileTextOutlined,
    CheckCircleOutlined, ClockCircleOutlined, StopOutlined, DeleteOutlined, EditOutlined, PaperClipOutlined, ThunderboltOutlined,
    SettingOutlined, SolutionOutlined, CreditCardOutlined, SwapOutlined, MoneyCollectOutlined, CloudUploadOutlined, UndoOutlined,
    UserOutlined, NumberOutlined, BarChartOutlined, HistoryOutlined, CheckCircleFilled, SafetyCertificateOutlined, MailOutlined,
} from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHead from '@/Components/PageHead.vue';
import StatCard from '@/Components/StatCard.vue';
import SgTable from '@/Components/SgTable.vue';
import SgModal from '@/Components/SgModal.vue';
import { money } from '@/lib/format';
import { confirmDelete, confirmAction } from '@/lib/notify';

const props = defineProps({ institutions: Array, charges: Array, payments: Array, stats: Object, months: Array, methods: Array, cycles: Array });

const tab = ref('resumen');
const fecha = (d) => (d ? new Date(d + 'T00:00:00').toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' }) : '—');
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const hoy = () => iso(new Date());
const instById = computed(() => Object.fromEntries(props.institutions.map((i) => [i.id, i])));
const cycleOf = (v) => props.cycles.find((c) => c.value === v);
const methodIcon = { transferencia: SwapOutlined, deposito: BankOutlined, efectivo: MoneyCollectOutlined, tarjeta: CreditCardOutlined, otro: WalletOutlined };

const ST = {
    pendiente: ['Pendiente', '#1d7fc9', ClockCircleOutlined],
    parcial: ['Pago parcial', '#7c4ddb', ClockCircleOutlined],
    vencido: ['Vencido', '#e3262b', WarningOutlined],
    vencido_parcial: ['Vencido (parcial)', '#e3262b', WarningOutlined],
    pagado: ['Pagado', '#2e9b43', CheckCircleOutlined],
    cancelado: ['Cancelado', '#94a3b8', StopOutlined],
};
const st = (s) => ST[s] ?? [s, '#64748b', ClockCircleOutlined];

// ---------------- Resumen ----------------
const maxMonth = computed(() => Math.max(1, ...props.months.map((m) => m.total)));
const debtors = computed(() => props.institutions.filter((i) => i.overdue > 0).sort((a, b) => b.overdue - a.overdue));
const upcoming = computed(() => props.charges.filter((c) => ['pendiente', 'parcial'].includes(c.display_status)).sort((a, b) => a.due_date.localeCompare(b.due_date)).slice(0, 6));
const unconfigured = computed(() => props.institutions.filter((i) => !i.billing_cycle || !i.billing_amount).length);
const daysTo = (d) => Math.round((new Date(d + 'T00:00:00') - new Date(hoy() + 'T00:00:00')) / 86400000);

// ---------------- Tablas ----------------
const instCols = [
    { title: 'Institución', key: 'name', icon: BankOutlined, filterValue: (i) => `${i.name} ${i.short_name ?? ''}` },
    { title: 'Cobro', key: 'billing', icon: SettingOutlined, width: 190, filter: 'select', filterValue: (i) => (i.billing_cycle ? cycleOf(i.billing_cycle)?.label : 'Sin configurar') },
    { title: 'Licencia', key: 'license', icon: SafetyCertificateOutlined, width: 150, filter: false },
    { title: 'Saldo', key: 'balance', icon: WalletOutlined, width: 170, filter: 'select', filterValue: (i) => (i.overdue > 0 ? 'Con adeudo vencido' : i.balance > 0 ? 'Por pagar' : 'Al corriente') },
    { title: 'Último pago', key: 'last', icon: HistoryOutlined, width: 150, filter: false },
    { title: 'Acciones', key: 'actions', width: 190, align: 'center' },
];
const chargeCols = [
    { title: 'Institución', key: 'institution', dataIndex: 'institution', icon: BankOutlined, width: 170, filter: 'select' },
    { title: 'Concepto', key: 'concept', icon: FileTextOutlined, filterValue: (c) => c.concept },
    { title: 'Vence', key: 'due', icon: CalendarOutlined, width: 130, filter: false },
    { title: 'Importe', key: 'amount', icon: DollarOutlined, width: 170, filter: false },
    { title: 'Estado', key: 'status', icon: CheckCircleOutlined, width: 150, filter: 'select', filterValue: (c) => st(c.display_status)[0] },
    { title: 'Acciones', key: 'actions', width: 170, align: 'center' },
];
const payCols = [
    { title: 'Fecha', key: 'date', icon: CalendarOutlined, width: 130, filter: false },
    { title: 'Institución', key: 'institution', dataIndex: 'institution', icon: BankOutlined, width: 170, filter: 'select' },
    { title: 'Concepto', key: 'charge', icon: FileTextOutlined, filterValue: (p) => `${p.charge ?? 'Pago a cuenta'} ${p.reference ?? ''}` },
    { title: 'Método', key: 'method', icon: CreditCardOutlined, width: 150, filter: 'select', filterValue: (p) => p.method_label },
    { title: 'Importe', key: 'amount', icon: DollarOutlined, width: 130, filter: false },
    { title: 'Acciones', key: 'actions', width: 120, align: 'center' },
];

// ---------------- Condiciones de cobro ----------------
const bOpen = ref(false);
const bInst = ref(null);
const bForm = useForm({ billing_cycle: 'mensual', billing_amount: null, billing_due_days: 10, billing_contact: '' });
function editBilling(i) {
    bInst.value = i;
    Object.assign(bForm, { billing_cycle: i.billing_cycle ?? 'mensual', billing_amount: i.billing_amount, billing_due_days: i.billing_due_days ?? 10, billing_contact: i.billing_contact ?? i.email ?? '' });
    bForm.clearErrors();
    bOpen.value = true;
}
const saveBilling = () => bForm.put(route('superadmin.pagos.condiciones', bInst.value.id), { preserveScroll: true, onSuccess: () => (bOpen.value = false) });
const perMonth = computed(() => (bForm.billing_amount && cycleOf(bForm.billing_cycle) ? bForm.billing_amount / cycleOf(bForm.billing_cycle).months : 0));

// ---------------- Cargos ----------------
const cOpen = ref(false);
const cEditing = ref(null);
const cForm = useForm({ institution_id: null, concept: '', amount: null, period_start: null, period_end: null, due_date: null, notes: '' });
const instOptions = computed(() => props.institutions.map((i) => ({ value: i.id, label: i.name })));
function newCharge(inst = null) {
    cEditing.value = null;
    cForm.reset();
    cForm.clearErrors();
    if (inst) suggestCharge(inst.id);
    cOpen.value = true;
}
/** Propone concepto, periodo, importe y vencimiento según las condiciones de cobro. */
function suggestCharge(id) {
    cForm.institution_id = id;
    const i = instById.value[id];
    if (!i?.billing_cycle || !i.billing_amount || cEditing.value) return;
    const start = i.next_period_start ? new Date(i.next_period_start + 'T00:00:00') : new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    const end = new Date(start.getFullYear(), start.getMonth() + cycleOf(i.billing_cycle).months, start.getDate() - 1);
    const due = new Date(start.getFullYear(), start.getMonth(), start.getDate() + (i.billing_due_days ?? 10));
    const mes = (d) => d.toLocaleDateString('es-MX', { month: 'long', year: 'numeric' });
    Object.assign(cForm, {
        concept: `Suscripción SIGUE ${cycleOf(i.billing_cycle).label.toLowerCase()} · ${mes(start) === mes(end) ? mes(start) : `${mes(start)} – ${mes(end)}`}`,
        amount: i.billing_amount, period_start: iso(start), period_end: iso(end), due_date: iso(due),
    });
}
function editCharge(c) {
    cEditing.value = c;
    Object.assign(cForm, { institution_id: c.institution_id, concept: c.concept, amount: c.amount, period_start: c.period_start, period_end: c.period_end, due_date: c.due_date, notes: c.notes ?? '' });
    cForm.clearErrors();
    cOpen.value = true;
}
const saveCharge = () => (cEditing.value
    ? cForm.put(route('superadmin.pagos.cargos.update', cEditing.value.id), { preserveScroll: true, onSuccess: () => (cOpen.value = false) })
    : cForm.post(route('superadmin.pagos.cargos.store'), { preserveScroll: true, onSuccess: () => (cOpen.value = false) }));
const cancelCharge = (c) => confirmAction({
    title: c.status === 'cancelado' ? '¿Reactivar el cargo?' : '¿Cancelar el cargo?', content: c.concept, tone: c.status === 'cancelado' ? 'ask' : 'warn',
    okText: c.status === 'cancelado' ? 'Sí, reactivar' : 'Sí, cancelar',
    onOk: () => router.post(route('superadmin.pagos.cargos.cancelar', c.id), {}, { preserveScroll: true }),
});
const removeCharge = (c) => confirmDelete({
    title: '¿Eliminar el cargo?', content: `${c.concept} · ${money(c.amount)}`,
    onOk: () => router.delete(route('superadmin.pagos.cargos.destroy', c.id), { preserveScroll: true }),
});
const generate = () => confirmAction({
    title: '¿Generar los cargos del siguiente periodo?', tone: 'ask', okText: 'Sí, generar',
    content: 'Se crea un cargo para cada institución con ciclo e importe configurados, continuando donde terminó su último periodo. Las suspendidas no se incluyen.',
    onOk: () => router.post(route('superadmin.pagos.cargos.generar'), {}, { preserveScroll: true }),
});

// ---------------- Pagos ----------------
const pOpen = ref(false);
const pForm = useForm({ institution_id: null, institution_charge_id: null, amount: null, paid_at: hoy(), method: 'transferencia', reference: '', notes: '', receipt: null, extend_license: true });
const openCharges = computed(() => props.charges.filter((c) => c.institution_id === pForm.institution_id && c.status === 'pendiente'));
const chargeOptions = computed(() => openCharges.value.map((c) => ({ value: c.id, label: `${c.concept} · saldo ${money(c.balance)}` })));
const pCharge = computed(() => props.charges.find((c) => c.id === pForm.institution_charge_id));
function newPayment(inst = null, charge = null) {
    pForm.reset();
    pForm.clearErrors();
    pForm.paid_at = hoy();
    if (charge) { pForm.institution_id = charge.institution_id; pickCharge(charge.id); }
    else if (inst) pickInst(inst.id);
    pOpen.value = true;
}
function pickInst(id) {
    pForm.institution_id = id;
    pForm.institution_charge_id = null;
    const first = openCharges.value.slice().sort((a, b) => a.due_date.localeCompare(b.due_date))[0];
    if (first) pickCharge(first.id);
}
function pickCharge(id) {
    pForm.institution_charge_id = id;
    const c = props.charges.find((x) => x.id === id);
    if (c) pForm.amount = c.balance;
}
const fileIn = ref(null);
function pickFile(e) {
    const f = e.target.files?.[0];
    e.target.value = '';
    if (f) pForm.receipt = f;
}
function savePayment() {
    pForm.transform((d) => ({ ...d, extend_license: d.extend_license && pCharge.value?.period_end ? 1 : 0 }))
        .post(route('superadmin.pagos.store'), { forceFormData: true, preserveScroll: true, onSuccess: () => (pOpen.value = false) });
}
const removePayment = (p) => confirmDelete({
    title: '¿Eliminar el pago?', content: `${p.institution} · ${money(p.amount)} del ${fecha(p.paid_at)}. El cargo vuelve a quedar pendiente.`,
    onOk: () => router.delete(route('superadmin.pagos.destroy', p.id), { preserveScroll: true }),
});

// ---------------- Estado de cuenta ----------------
const ecInst = ref(null);
const ecRows = computed(() => {
    if (!ecInst.value) return [];
    const id = ecInst.value.id;
    const rows = [
        ...props.charges.filter((c) => c.institution_id === id && c.status !== 'cancelado').map((c) => ({ key: `c${c.id}`, date: c.period_start ?? c.due_date, concept: c.concept, cargo: c.amount, abono: 0, extra: `Vence ${fecha(c.due_date)}`, status: c.display_status })),
        ...props.payments.filter((p) => p.institution_id === id).map((p) => ({ key: `p${p.id}`, date: p.paid_at, concept: `Pago · ${p.method_label}${p.reference ? ' · ' + p.reference : ''}`, cargo: 0, abono: p.amount, extra: p.charge ?? 'Pago a cuenta', receipt: p.receipt_url })),
    ].sort((a, b) => a.date.localeCompare(b.date) || (a.cargo ? -1 : 1));
    let saldo = 0;
    return rows.map((r) => ({ ...r, saldo: (saldo = Math.round((saldo + r.cargo - r.abono) * 100) / 100) }));
});
const licState = (i) => {
    if (!i.license_expires_at) return ['Sin vencimiento', '#14a39a'];
    const d = daysTo(i.license_expires_at);
    return d < 0 ? [`Vencida · ${fecha(i.license_expires_at)}`, '#e3262b'] : d <= 30 ? [`Vence en ${d} días`, '#f39200'] : [`Hasta ${fecha(i.license_expires_at)}`, '#2e9b43'];
};
</script>

<template>
    <AppLayout title="Pagos de instituciones">
        <PageHead title="Pagos de instituciones" subtitle="Cobranza de SIGUE a sus clientes: cargos por periodo, pagos recibidos y renovación de licencias" :icon="DollarOutlined">
            <template #actions>
                <a-button size="large" @click="generate"><template #icon><ThunderboltOutlined /></template>Generar cargos</a-button>
                <a-button size="large" @click="newCharge()"><template #icon><FileTextOutlined /></template>Nuevo cargo</a-button>
                <a-button type="primary" size="large" @click="newPayment()"><template #icon><PlusOutlined /></template>Registrar pago</a-button>
            </template>
        </PageHead>

        <div class="sg-stats">
            <StatCard label="Cobrado este mes" :value="money(stats.month)" :icon="DollarOutlined" color="green" />
            <StatCard label="Cobrado en el año" :value="money(stats.year)" :icon="RiseOutlined" color="violet" />
            <StatCard label="Por cobrar" :value="money(stats.pending)" :icon="WalletOutlined" color="indigo" />
            <StatCard label="Vencido" :value="money(stats.overdue)" :hint="stats.debtors ? `${stats.debtors} institución(es) con adeudo` : 'Todas al corriente'" :icon="WarningOutlined" color="red" />
            <StatCard label="Ingreso mensual" :value="money(stats.mrr)" hint="Recurrente estimado" :icon="BarChartOutlined" color="amber" />
        </div>

        <a-card :bordered="false" class="pg">
            <a-tabs v-model:active-key="tab">
                <!-- ============ RESUMEN ============ -->
                <a-tab-pane key="resumen"><template #tab><span class="sg-tab"><BarChartOutlined /> Resumen</span></template>
                    <div class="rs">
                        <section class="box rs__chart">
                            <h4><BarChartOutlined /> Cobrado por mes <small>últimos 12 meses</small></h4>
                            <div class="bars">
                                <div v-for="m in months" :key="m.key" class="bar">
                                    <span class="bar__v">{{ m.total ? money(m.total).replace('.00', '') : '' }}</span>
                                    <span class="bar__c"><i :style="{ height: `${Math.max(m.total ? 4 : 0, (m.total / maxMonth) * 100)}%` }" /></span>
                                    <small>{{ m.label }}</small>
                                </div>
                            </div>
                        </section>
                        <section class="box">
                            <h4 class="red"><WarningOutlined /> Adeudos vencidos</h4>
                            <div v-if="!debtors.length" class="ok"><CheckCircleFilled /> Ninguna institución tiene pagos vencidos.</div>
                            <button v-for="i in debtors" :key="i.id" type="button" class="li" @click="ecInst = i">
                                <span class="li__av red">{{ (i.short_name || i.name).slice(0, 2).toUpperCase() }}</span>
                                <span class="li__t"><b>{{ i.name }}</b><small>{{ i.open_charges }} cargo(s) abierto(s)</small></span>
                                <b class="li__m red">{{ money(i.overdue) }}</b>
                            </button>
                        </section>
                        <section class="box">
                            <h4><CalendarOutlined /> Próximos vencimientos</h4>
                            <div v-if="!upcoming.length" class="ok"><CheckCircleFilled /> No hay cargos pendientes por vencer.</div>
                            <div v-for="c in upcoming" :key="c.id" class="li">
                                <span class="li__date"><b>{{ new Date(c.due_date + 'T00:00:00').getDate() }}</b><small>{{ new Date(c.due_date + 'T00:00:00').toLocaleDateString('es-MX', { month: 'short' }) }}</small></span>
                                <span class="li__t"><b>{{ c.institution }}</b><small>{{ c.concept }}</small></span>
                                <span class="li__r"><b>{{ money(c.balance) }}</b><small :class="{ warn: daysTo(c.due_date) <= 5 }">{{ daysTo(c.due_date) === 0 ? 'Vence hoy' : `En ${daysTo(c.due_date)} días` }}</small></span>
                                <a-tooltip title="Registrar pago"><a-button size="small" class="sg-ab green" @click="newPayment(null, c)"><DollarOutlined /></a-button></a-tooltip>
                            </div>
                        </section>
                        <section v-if="unconfigured" class="box tip">
                            <SettingOutlined />
                            <span><b>{{ unconfigured }} institución(es) sin condiciones de cobro.</b> Configura su ciclo e importe en la pestaña «Instituciones» para poder generar sus cargos automáticamente.</span>
                            <a-button @click="tab = 'instituciones'">Configurar</a-button>
                        </section>
                    </div>
                </a-tab-pane>

                <!-- ============ INSTITUCIONES ============ -->
                <a-tab-pane key="instituciones"><template #tab><span class="sg-tab"><BankOutlined /> Instituciones</span></template>
                    <SgTable :columns="instCols" :data-source="institutions" unit="instituciones" :fill="false" :max-height="520">
                        <template #bodyCell="{ column, record: i }">
                            <template v-if="column.key === 'name'">
                                <div class="who"><span class="li__av">{{ (i.short_name || i.name).slice(0, 2).toUpperCase() }}</span>
                                    <span><b>{{ i.name }}</b><small>{{ i.billing_contact || i.email || 'Sin contacto de cobro' }}</small></span></div>
                            </template>
                            <template v-else-if="column.key === 'billing'">
                                <button v-if="i.billing_cycle && i.billing_amount" type="button" class="bill" @click="editBilling(i)">
                                    <b>{{ money(i.billing_amount) }}</b><small>{{ cycleOf(i.billing_cycle)?.label }} · {{ i.billing_due_days }} días para pagar</small>
                                </button>
                                <button v-else type="button" class="bill none" @click="editBilling(i)"><SettingOutlined /> Configurar cobro</button>
                            </template>
                            <template v-else-if="column.key === 'license'">
                                <span class="dot" :style="{ '--k': licState(i)[1] }">{{ licState(i)[0] }}</span>
                            </template>
                            <template v-else-if="column.key === 'balance'">
                                <div class="bal">
                                    <b :class="{ red: i.overdue > 0, green: !i.balance }">{{ i.balance ? money(i.balance) : 'Al corriente' }}</b>
                                    <small v-if="i.overdue > 0" class="red">{{ money(i.overdue) }} vencido</small>
                                    <small v-else-if="i.balance">Por pagar</small>
                                </div>
                            </template>
                            <template v-else-if="column.key === 'last'">
                                <div v-if="i.last_payment" class="bal"><b>{{ money(i.last_payment.amount) }}</b><small>{{ fecha(i.last_payment.date) }}</small></div>
                                <small v-else class="muted">Sin pagos</small>
                            </template>
                            <template v-else-if="column.key === 'actions'">
                                <div class="acts">
                                    <a-tooltip title="Registrar pago"><a-button size="small" class="sg-ab green" @click="newPayment(i)"><DollarOutlined /></a-button></a-tooltip>
                                    <a-tooltip title="Nuevo cargo"><a-button size="small" class="sg-ab blue" @click="newCharge(i)"><FileTextOutlined /></a-button></a-tooltip>
                                    <a-tooltip title="Estado de cuenta"><a-button size="small" class="sg-ab purple" @click="ecInst = i"><SolutionOutlined /></a-button></a-tooltip>
                                    <a-tooltip title="Condiciones de cobro"><a-button size="small" class="sg-ab navy" @click="editBilling(i)"><SettingOutlined /></a-button></a-tooltip>
                                </div>
                            </template>
                        </template>
                    </SgTable>
                </a-tab-pane>

                <!-- ============ CARGOS ============ -->
                <a-tab-pane key="cargos"><template #tab><span class="sg-tab"><FileTextOutlined /> Cargos <em class="cnt">{{ charges.length }}</em></span></template>
                    <SgTable :columns="chargeCols" :data-source="charges" unit="cargos" :fill="false" :max-height="520">
                        <template #bodyCell="{ column, record: c }">
                            <template v-if="column.key === 'institution'"><b class="ink">{{ c.institution }}</b></template>
                            <template v-else-if="column.key === 'concept'">
                                <div class="bal"><b class="ink">{{ c.concept }}</b><small v-if="c.period_start">{{ fecha(c.period_start) }} – {{ fecha(c.period_end) }}</small></div>
                            </template>
                            <template v-else-if="column.key === 'due'">{{ fecha(c.due_date) }}</template>
                            <template v-else-if="column.key === 'amount'">
                                <div class="bal"><b class="ink">{{ money(c.amount) }}</b>
                                    <small v-if="c.paid && c.balance">Pagado {{ money(c.paid) }} · resta {{ money(c.balance) }}</small></div>
                            </template>
                            <template v-else-if="column.key === 'status'">
                                <span class="tag" :style="{ '--k': st(c.display_status)[1] }"><component :is="st(c.display_status)[2]" /> {{ st(c.display_status)[0] }}</span>
                            </template>
                            <template v-else-if="column.key === 'actions'">
                                <div class="acts">
                                    <a-tooltip v-if="c.status === 'pendiente'" title="Registrar pago"><a-button size="small" class="sg-ab green" @click="newPayment(null, c)"><DollarOutlined /></a-button></a-tooltip>
                                    <a-tooltip title="Editar"><a-button size="small" class="sg-ab blue" :disabled="c.status === 'cancelado'" @click="editCharge(c)"><EditOutlined /></a-button></a-tooltip>
                                    <a-tooltip v-if="!c.paid" :title="c.status === 'cancelado' ? 'Reactivar' : 'Cancelar'"><a-button size="small" class="sg-ab orange" @click="cancelCharge(c)"><component :is="c.status === 'cancelado' ? UndoOutlined : StopOutlined" /></a-button></a-tooltip>
                                    <a-tooltip v-if="!c.paid" title="Eliminar"><a-button size="small" class="sg-ab red" @click="removeCharge(c)"><DeleteOutlined /></a-button></a-tooltip>
                                </div>
                            </template>
                        </template>
                    </SgTable>
                </a-tab-pane>

                <!-- ============ PAGOS ============ -->
                <a-tab-pane key="pagos"><template #tab><span class="sg-tab"><DollarOutlined /> Pagos recibidos <em class="cnt">{{ payments.length }}</em></span></template>
                    <SgTable :columns="payCols" :data-source="payments" unit="pagos" :fill="false" :max-height="520">
                        <template #bodyCell="{ column, record: p }">
                            <template v-if="column.key === 'date'">{{ fecha(p.paid_at) }}</template>
                            <template v-else-if="column.key === 'institution'"><b class="ink">{{ p.institution }}</b></template>
                            <template v-else-if="column.key === 'charge'">
                                <div class="bal"><b class="ink">{{ p.charge ?? 'Pago a cuenta' }}</b>
                                    <small>{{ [p.reference && `Ref. ${p.reference}`, p.registered_by && `Registró ${p.registered_by}`].filter(Boolean).join(' · ') }}</small></div>
                            </template>
                            <template v-else-if="column.key === 'method'"><span class="mth"><component :is="methodIcon[p.method] ?? WalletOutlined" /> {{ p.method_label }}</span></template>
                            <template v-else-if="column.key === 'amount'"><b class="green">{{ money(p.amount) }}</b></template>
                            <template v-else-if="column.key === 'actions'">
                                <div class="acts">
                                    <a-tooltip v-if="p.receipt_url" title="Ver comprobante"><a :href="p.receipt_url" target="_blank"><a-button size="small" class="sg-ab blue"><PaperClipOutlined /></a-button></a></a-tooltip>
                                    <a-tooltip title="Eliminar"><a-button size="small" class="sg-ab red" @click="removePayment(p)"><DeleteOutlined /></a-button></a-tooltip>
                                </div>
                            </template>
                        </template>
                    </SgTable>
                </a-tab-pane>
            </a-tabs>
        </a-card>

        <!-- ============ Registrar pago ============ -->
        <SgModal v-model:open="pOpen" title="Registrar pago" subtitle="Pago recibido de una institución" :icon="DollarOutlined" color="linear-gradient(135deg, #2e9b43, #14a39a)"
            width="min(820px, 96vw)" ok-text="Registrar pago" :loading="pForm.processing" @ok="savePayment">
            <a-form layout="vertical" class="g2 pf">
                <a-form-item label="Institución" required class="full" :validate-status="pForm.errors.institution_id ? 'error' : undefined" :help="pForm.errors.institution_id">
                    <div class="ico"><BankOutlined style="color: #0b3f6e" /><a-select :value="pForm.institution_id" show-search option-filter-prop="label" :options="instOptions" placeholder="Selecciona la institución" @change="pickInst" /></div>
                </a-form-item>
                <a-form-item label="Cargo que se paga" class="full" :validate-status="pForm.errors.institution_charge_id ? 'error' : undefined" :help="pForm.errors.institution_charge_id">
                    <div class="ico"><FileTextOutlined style="color: #1d7fc9" /><a-select :value="pForm.institution_charge_id" allow-clear :options="chargeOptions" :disabled="!pForm.institution_id"
                        :placeholder="pForm.institution_id ? (chargeOptions.length ? 'Elige el cargo' : 'Sin cargos pendientes: se registra como pago a cuenta') : 'Primero elige la institución'"
                        @change="(v) => (v ? pickCharge(v) : (pForm.institution_charge_id = null))" /></div>
                </a-form-item>
                <a-form-item label="Importe" required :validate-status="pForm.errors.amount ? 'error' : undefined" :help="pForm.errors.amount">
                    <a-input-number v-model:value="pForm.amount" :min="0.01" :precision="2" prefix="$" style="width: 100%" />
                </a-form-item>
                <a-form-item label="Fecha de pago" required :validate-status="pForm.errors.paid_at ? 'error' : undefined" :help="pForm.errors.paid_at">
                    <a-date-picker v-model:value="pForm.paid_at" value-format="YYYY-MM-DD" format="DD/MM/YYYY" style="width: 100%" />
                </a-form-item>
                <a-form-item label="Método de pago" class="full">
                    <div class="mths">
                        <button v-for="m in methods" :key="m.value" type="button" class="mt" :class="{ on: pForm.method === m.value }" @click="pForm.method = m.value">
                            <component :is="methodIcon[m.value] ?? WalletOutlined" /><span>{{ m.label }}</span>
                        </button>
                    </div>
                </a-form-item>
                <a-form-item label="Referencia / folio" :validate-status="pForm.errors.reference ? 'error' : undefined" :help="pForm.errors.reference">
                    <a-input v-model:value="pForm.reference" placeholder="Ej. SPEI 0123456"><template #prefix><NumberOutlined style="color: #7c4ddb" /></template></a-input>
                </a-form-item>
                <a-form-item label="Comprobante" :validate-status="pForm.errors.receipt ? 'error' : undefined" :help="pForm.errors.receipt">
                    <button type="button" class="up" :class="{ has: pForm.receipt }" @click="fileIn?.click()">
                        <component :is="pForm.receipt ? PaperClipOutlined : CloudUploadOutlined" />
                        <span>{{ pForm.receipt ? pForm.receipt.name : 'Subir PDF o imagen (máx. 5 MB)' }}</span>
                    </button>
                    <input ref="fileIn" type="file" accept=".pdf,image/*" hidden @change="pickFile" />
                </a-form-item>
                <a-form-item label="Notas" class="full"><a-textarea v-model:value="pForm.notes" :rows="2" placeholder="Opcional" /></a-form-item>
                <div v-if="pCharge?.period_end" class="full ext" :class="{ on: pForm.extend_license }" @click="pForm.extend_license = !pForm.extend_license">
                    <a-checkbox :checked="pForm.extend_license" @click.stop @change="(e) => (pForm.extend_license = e.target.checked)" />
                    <span><b><SafetyCertificateOutlined /> Renovar la licencia hasta el {{ fecha(pCharge.period_end) }}</b>
                        <small>Fin del periodo que se paga. Si la institución estaba suspendida, se reactiva.</small></span>
                </div>
            </a-form>
        </SgModal>

        <!-- ============ Cargo ============ -->
        <SgModal v-model:open="cOpen" :title="cEditing ? 'Editar cargo' : 'Nuevo cargo'" subtitle="Lo que la institución debe pagar" :icon="FileTextOutlined"
            color="linear-gradient(135deg, #0b3f6e, #1d7fc9)" width="min(780px, 96vw)" :loading="cForm.processing" @ok="saveCharge">
            <a-form layout="vertical" class="g2 pf">
                <a-form-item label="Institución" required class="full" :validate-status="cForm.errors.institution_id ? 'error' : undefined" :help="cForm.errors.institution_id">
                    <div class="ico"><BankOutlined style="color: #0b3f6e" /><a-select :value="cForm.institution_id" show-search option-filter-prop="label" :options="instOptions" :disabled="!!cEditing" placeholder="Selecciona la institución" size="large" @change="suggestCharge" /></div>
                </a-form-item>
                <a-form-item label="Concepto" required class="full" :validate-status="cForm.errors.concept ? 'error' : undefined" :help="cForm.errors.concept">
                    <a-input v-model:value="cForm.concept" placeholder="Ej. Suscripción SIGUE mensual · noviembre 2026"><template #prefix><FileTextOutlined style="color: #1d7fc9" /></template></a-input>
                </a-form-item>
                <a-form-item label="Inicio del periodo" :validate-status="cForm.errors.period_start ? 'error' : undefined" :help="cForm.errors.period_start">
                    <a-date-picker v-model:value="cForm.period_start" value-format="YYYY-MM-DD" format="DD/MM/YYYY" style="width: 100%" placeholder="Opcional" />
                </a-form-item>
                <a-form-item label="Fin del periodo" :validate-status="cForm.errors.period_end ? 'error' : undefined" :help="cForm.errors.period_end">
                    <a-date-picker v-model:value="cForm.period_end" value-format="YYYY-MM-DD" format="DD/MM/YYYY" style="width: 100%" placeholder="Opcional" />
                </a-form-item>
                <a-form-item label="Importe" required :validate-status="cForm.errors.amount ? 'error' : undefined" :help="cForm.errors.amount">
                    <a-input-number v-model:value="cForm.amount" :min="0.01" :precision="2" prefix="$" style="width: 100%" />
                </a-form-item>
                <a-form-item label="Fecha límite de pago" required :validate-status="cForm.errors.due_date ? 'error' : undefined" :help="cForm.errors.due_date">
                    <a-date-picker v-model:value="cForm.due_date" value-format="YYYY-MM-DD" format="DD/MM/YYYY" style="width: 100%" />
                </a-form-item>
                <a-form-item label="Notas" class="full"><a-textarea v-model:value="cForm.notes" :rows="2" placeholder="Opcional" /></a-form-item>
            </a-form>
            <p v-if="!cEditing && cForm.institution_id && !instById[cForm.institution_id]?.billing_cycle" class="hint"><SettingOutlined /> Esta institución no tiene condiciones de cobro; captura el cargo a mano o configúralas para que se llenen solas.</p>
        </SgModal>

        <!-- ============ Condiciones de cobro ============ -->
        <SgModal v-model:open="bOpen" title="Condiciones de cobro" :subtitle="bInst?.name" :icon="SettingOutlined" color="linear-gradient(135deg, #f39200, #e3262b)"
            width="min(680px, 96vw)" :loading="bForm.processing" @ok="saveBilling">
            <a-form layout="vertical" class="pf">
                <a-form-item label="Ciclo de cobro">
                    <div class="cyc">
                        <button v-for="c in cycles" :key="c.value" type="button" class="mt" :class="{ on: bForm.billing_cycle === c.value }" @click="bForm.billing_cycle = c.value">
                            <CalendarOutlined /><span>{{ c.label }}</span><small>{{ c.months === 1 ? 'cada mes' : `cada ${c.months} meses` }}</small>
                        </button>
                    </div>
                </a-form-item>
                <div class="g2">
                    <a-form-item label="Importe por periodo" :validate-status="bForm.errors.billing_amount ? 'error' : undefined" :help="bForm.errors.billing_amount || (perMonth ? `Equivale a ${money(perMonth)} al mes` : null)">
                        <a-input-number v-model:value="bForm.billing_amount" :min="0" :precision="2" prefix="$" style="width: 100%" />
                    </a-form-item>
                    <a-form-item label="Días para pagar" :validate-status="bForm.errors.billing_due_days ? 'error' : undefined" :help="bForm.errors.billing_due_days || 'Desde el inicio de cada periodo'">
                        <a-input-number v-model:value="bForm.billing_due_days" :min="0" :max="90" style="width: 100%"><template #addonAfter>días</template></a-input-number>
                    </a-form-item>
                    <a-form-item label="Contacto de cobro" class="full" :validate-status="bForm.errors.billing_contact ? 'error' : undefined" :help="bForm.errors.billing_contact">
                        <a-input v-model:value="bForm.billing_contact" placeholder="Nombre o correo de quien paga"><template #prefix><UserOutlined style="color: #1d7fc9" /></template></a-input>
                    </a-form-item>
                </div>
            </a-form>
        </SgModal>

        <!-- ============ Estado de cuenta ============ -->
        <SgModal :open="!!ecInst" title="Estado de cuenta" :subtitle="ecInst?.name" :icon="SolutionOutlined" color="linear-gradient(135deg, #7c4ddb, #1d7fc9)"
            width="min(900px, 96vw)" :footer="false" @update:open="ecInst = null">
            <template v-if="ecInst">
                <div class="ec__kpis">
                    <span><small>Pagado en total</small><b class="green">{{ money(ecInst.paid_total) }}</b></span>
                    <span><small>Saldo pendiente</small><b>{{ money(ecInst.balance) }}</b></span>
                    <span><small>Vencido</small><b :class="{ red: ecInst.overdue > 0 }">{{ money(ecInst.overdue) }}</b></span>
                    <span><small>Licencia</small><b :style="{ color: licState(ecInst)[1] }">{{ licState(ecInst)[0] }}</b></span>
                </div>
                <a-empty v-if="!ecRows.length" description="Sin movimientos" />
                <table v-else class="ec">
                    <thead><tr><th>Fecha</th><th>Concepto</th><th class="n">Cargo</th><th class="n">Abono</th><th class="n">Saldo</th></tr></thead>
                    <tbody>
                        <tr v-for="r in ecRows" :key="r.key" :class="{ pay: r.abono }">
                            <td>{{ fecha(r.date) }}</td>
                            <td><b>{{ r.concept }}</b><small>{{ r.extra }}<a v-if="r.receipt" :href="r.receipt" target="_blank"> · <PaperClipOutlined /> comprobante</a></small></td>
                            <td class="n">{{ r.cargo ? money(r.cargo) : '' }}</td>
                            <td class="n green">{{ r.abono ? money(r.abono) : '' }}</td>
                            <td class="n"><b :class="{ red: r.saldo > 0 }">{{ money(r.saldo) }}</b></td>
                        </tr>
                    </tbody>
                </table>
                <div class="ec__acts">
                    <a-button @click="newCharge(ecInst)"><FileTextOutlined /> Nuevo cargo</a-button>
                    <a-button type="primary" @click="newPayment(ecInst)"><DollarOutlined /> Registrar pago</a-button>
                </div>
            </template>
        </SgModal>
    </AppLayout>
</template>

<style scoped>
.pg :deep(.ant-card-body) { padding-top: 6px; }
.sg-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
@media (max-width: 1100px) { .sg-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.cnt { font-style: normal; font-size: 11px; font-weight: 800; background: #eef4fb; color: #1d7fc9; padding: 0 7px; border-radius: 99px; }
.ink { color: #0b2f55; }
.green { color: #2e9b43 !important; }
.red { color: #e3262b !important; }
.muted { color: #94a3b8; }

/* Resumen */
.rs { display: grid; grid-template-columns: 1.5fr 1fr; gap: 14px; }
.rs__chart { grid-row: span 2; }
.box { border: 1px solid #e3eaf3; border-radius: 16px; padding: 14px 16px; background: linear-gradient(180deg, #fbfdff, #fff 60%); min-width: 0; }
.box h4 { margin: 0 0 12px; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #1d7fc9; display: flex; gap: 8px; align-items: center; }
.box h4 small { letter-spacing: 0; text-transform: none; font-weight: 600; color: #94a3b8; }
.box h4.red { color: #e3262b; }
.bars { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 6px; height: 260px; align-items: end; }
.bar { display: flex; flex-direction: column; align-items: center; gap: 4px; height: 100%; min-width: 0; }
.bar__v { font-size: 10px; font-weight: 700; color: #2e9b43; white-space: nowrap; transform: rotate(-35deg); transform-origin: center; height: 22px; }
.bar__c { flex: 1; width: 100%; display: flex; align-items: flex-end; justify-content: center; background: #f4f7fb; border-radius: 8px; }
.bar__c i { display: block; width: 70%; border-radius: 8px 8px 4px 4px; background: linear-gradient(180deg, #34b552, #14a39a); transition: height .6s cubic-bezier(.16, 1, .3, 1); }
.bar small { font-size: 10.5px; color: #64748b; white-space: nowrap; }
.ok { display: flex; gap: 8px; align-items: center; color: #2e9b43; font-weight: 600; font-size: 13px; padding: 8px 0; }
.li { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 12px; width: 100%; border: 0; background: none; font: inherit; text-align: left; }
button.li { cursor: pointer; }
button.li:hover { background: #fff3f3; }
.li + .li { border-top: 1px dashed #eef2f7; }
.li__av { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; flex: none; font-weight: 900; font-size: 12px; color: #fff; background: linear-gradient(135deg, #0b3f6e, #1d7fc9); }
.li__av.red { background: linear-gradient(135deg, #e3262b, #f39200); }
.li__t { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.li__t b { color: #0b2f55; font-size: 13.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.li__t small { color: #64748b; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.li__m { font-size: 14px; }
.li__date { width: 40px; height: 42px; border-radius: 11px; flex: none; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #eef4fb; color: #1d7fc9; line-height: 1.1; }
.li__date b { font-size: 16px; }
.li__date small { font-size: 10.5px; text-transform: uppercase; font-weight: 700; }
.li__r { display: flex; flex-direction: column; align-items: flex-end; }
.li__r b { color: #0b2f55; font-size: 13.5px; }
.li__r small { font-size: 11.5px; color: #64748b; }
.li__r small.warn { color: #f39200; font-weight: 700; }
.tip { grid-column: 1 / -1; display: flex; gap: 12px; align-items: center; background: #fff8ec; border-color: #fde2b8; color: #7a4b00; font-size: 13px; }
.tip > .anticon { font-size: 20px; color: #f39200; }
.tip span { flex: 1; }
@media (max-width: 900px) { .rs { grid-template-columns: 1fr; } .rs__chart { grid-row: auto; } }

/* Tablas */
.who { display: flex; gap: 10px; align-items: center; }
.who > span:last-child { display: flex; flex-direction: column; min-width: 0; }
.who b { color: #0b2f55; }
.who small { color: #94a3b8; font-size: 12px; }
.bill { display: flex; flex-direction: column; align-items: flex-start; border: 0; background: none; padding: 0; cursor: pointer; font: inherit; text-align: left; }
.bill b { color: #0b2f55; }
.bill small { color: #64748b; font-size: 11.5px; }
.bill:hover b { color: #1d7fc9; }
.bill.none { flex-direction: row; gap: 6px; align-items: center; color: #f39200; font-weight: 700; font-size: 12.5px; border: 1.5px dashed #fbd38d; border-radius: 99px; padding: 3px 12px; }
.bal { display: flex; flex-direction: column; }
.bal small { font-size: 11.5px; color: #64748b; }
.dot { display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 600; color: var(--k); }
.dot::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: var(--k); }
.tag { display: inline-flex; gap: 5px; align-items: center; font-size: 12px; font-weight: 700; color: var(--k); background: color-mix(in srgb, var(--k) 10%, #fff); border: 1px solid color-mix(in srgb, var(--k) 25%, #fff); padding: 2px 10px; border-radius: 99px; }
.mth { display: inline-flex; gap: 6px; align-items: center; color: #334155; }
.acts { display: flex; gap: 6px; justify-content: center; }

/* Formularios */
.g2 { display: grid; grid-template-columns: 1fr 1fr; column-gap: 14px; }
.g2 .full { grid-column: 1 / -1; }
.mths { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
.cyc { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.mt { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 10px 6px; border-radius: 12px; border: 1.5px solid #e3eaf3; background: #fff; cursor: pointer; font: inherit; color: #64748b; transition: all .15s; }
.mt .anticon { font-size: 18px; }
.mt span { font-size: 12.5px; font-weight: 700; }
.mt small { font-size: 11px; color: #94a3b8; }
.mt:hover { border-color: #9fd3ae; }
.mt.on { border-color: #2e9b43; background: #f0faf3; color: #2e9b43; box-shadow: 0 8px 18px -14px #2e9b43; }
.up { width: 100%; height: 40px; display: flex; gap: 8px; align-items: center; justify-content: center; border: 1.5px dashed #c8d6e5; border-radius: 10px; background: #fafcff; color: #1d7fc9; cursor: pointer; font: inherit; font-size: 13px; font-weight: 600; overflow: hidden; }
.up span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.up.has { border-style: solid; border-color: #9fd3ae; background: #f0faf3; color: #2e9b43; }
.ext { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: 14px; border: 1.5px solid #e3eaf3; cursor: pointer; margin-bottom: 8px; }
.ext.on { border-color: #14a39a; background: #effaf8; }
.ext span { display: flex; flex-direction: column; }
.ext b { color: #0b2f55; display: inline-flex; gap: 6px; align-items: center; }
.ext small { color: #64748b; font-size: 12px; }
/* Campos de los modales: todos a la misma altura, con ícono y fondo blanco */
.pf :deep(.ant-input-affix-wrapper), .pf :deep(.ant-picker), .pf :deep(.ant-input-number), .pf :deep(.ant-input-number-group-wrapper),
.pf :deep(.ant-select:not(.ant-select-customize-input) .ant-select-selector) { height: 40px; background: #fff; }
.pf :deep(.ant-input-affix-wrapper), .pf :deep(.ant-picker) { padding-top: 0; padding-bottom: 0; }
.pf :deep(.ant-input-number) { display: flex; align-items: center; }
.pf :deep(.ant-input-number-input) { height: 38px; font-weight: 600; color: #0b2f55; }
.pf :deep(.ant-input-number-prefix) { color: #2e9b43; font-weight: 800; }
.pf :deep(.ant-input-number-group-addon) { border-radius: 0 10px 10px 0; background: #f4f7fb; color: #64748b; font-weight: 600; }
.pf :deep(.ant-input-number-group-wrapper .ant-input-number) { border-radius: 10px 0 0 10px; }
.pf :deep(.ant-select-single .ant-select-selector .ant-select-selection-item),
.pf :deep(.ant-select-single .ant-select-selector .ant-select-selection-placeholder) { line-height: 38px; }
.pf :deep(.ant-select-single .ant-select-selector .ant-select-selection-search-input) { height: 38px; }
.pf :deep(.ant-select-disabled .ant-select-selector) { background: #f6f8fb; }
.pf :deep(textarea.ant-input) { background: #fff; }
.ico { position: relative; }
.ico > .anticon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); z-index: 2; pointer-events: none; font-size: 14px; }
.ico :deep(.ant-select .ant-select-selector) { padding-left: 34px !important; }
.ico :deep(.ant-select .ant-select-selection-search) { left: 34px !important; }
.pf .up { height: 40px; }
.hint { margin: 0 0 8px; font-size: 12.5px; color: #b45309; display: flex; gap: 6px; align-items: center; }
@media (max-width: 700px) { .g2, .mths, .cyc { grid-template-columns: 1fr 1fr; } }

/* Estado de cuenta */
.ec__kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
.ec__kpis span { display: flex; flex-direction: column; padding: 10px 12px; border-radius: 12px; background: #f6f9fc; border: 1px solid #e8eef5; }
.ec__kpis small { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
.ec__kpis b { font-size: 16px; color: #0b2f55; }
.ec { width: 100%; border-collapse: collapse; font-size: 13px; }
.ec th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; padding: 8px 10px; border-bottom: 2px solid #e8eef5; }
.ec td { padding: 9px 10px; border-bottom: 1px solid #f0f4f8; vertical-align: top; }
.ec td small { display: block; color: #94a3b8; font-size: 11.5px; }
.ec td b { color: #0b2f55; }
.ec tr.pay td { background: #f7fcf8; }
.ec .n { text-align: right; white-space: nowrap; }
.ec__acts { display: flex; justify-content: flex-end; gap: 8px; margin: 14px 0 6px; }
@media (max-width: 700px) { .ec__kpis { grid-template-columns: 1fr 1fr; } }
</style>
