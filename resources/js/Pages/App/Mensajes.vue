<script setup>
/**
 * App · Mensajes (alumnos, tutores y docentes), como una app de chat:
 *  - Bandeja con búsqueda, no leídos y botón para escribir un mensaje nuevo.
 *  - Chat a pantalla completa con burbujas, palomitas de leído, "escribiendo…" y envío inmediato.
 * Usa las mismas rutas que la mensajería web (bandeja, feed incremental, responder, nuevo).
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import {
    EditOutlined, SendOutlined, SearchOutlined, CalendarOutlined, MessageOutlined, NotificationOutlined, CheckOutlined, CloseOutlined, ArrowDownOutlined,
    LoadingOutlined, InboxOutlined, UserOutlined,
} from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple } from '@/lib/ripple';
import { message } from '@/lib/notify';

const props = defineProps({ me: Number, open: { type: Number, default: null }, to: { type: Number, default: null }, recipients: Array, students: Array, kinds: Array, teacherApp: Boolean });

const KIND = {
    mensaje: { c: '#1d7fc9', icon: MessageOutlined, t: 'Mensaje' },
    reunion: { c: '#7c4ddb', icon: CalendarOutlined, t: 'Reunión' },
    comunicado: { c: '#f39200', icon: NotificationOutlined, t: 'Comunicado' },
};
const kindOf = (k) => KIND[k] ?? KIND.mensaje;
const AVC = ['#1d7fc9', '#7c4ddb', '#f39200', '#12a4a0', '#e0457b', '#2e9b43', '#e8533b'];
const avColor = (s = '') => AVC[[...s].reduce((t, ch) => t + ch.charCodeAt(0), 0) % AVC.length];

// ================= Bandeja =================
const conversations = ref([]);
const loading = ref(true);
const search = ref('');
const filter = ref('todos');
const shown = computed(() => conversations.value.filter((c) => filter.value === 'todos' || c.unread));
const unreadTotal = computed(() => conversations.value.reduce((t, c) => t + c.unread, 0));
async function loadList() {
    try {
        const { data } = await axios.get(route('mensajes.conversaciones'), { params: search.value ? { buscar: search.value } : {} });
        conversations.value = data.conversations;
    } catch (e) { /* reintento */ } finally { loading.value = false; }
}
let tSearch = null;
const searchLater = () => { clearTimeout(tSearch); tSearch = setTimeout(loadList, 300); };
function when(iso) {
    if (!iso) return '';
    const d = new Date(iso), now = new Date();
    if (d.toDateString() === now.toDateString()) return d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
    const y = new Date(now); y.setDate(now.getDate() - 1);
    if (d.toDateString() === y.toDateString()) return 'Ayer';
    return d.toLocaleDateString('es-MX', { day: 'numeric', month: 'short' });
}

// ================= Chat =================
const current = ref(null);
const box = ref(null);
const text = ref('');
const seenUpTo = ref(0);
const typing = ref(null);
const below = ref(0);
let lastActivity = Date.now();
let lastPing = 0;

const lastId = () => { const ok = (current.value?.items ?? []).filter((m) => typeof m.id === 'number'); return ok.length ? ok[ok.length - 1].id : 0; };
const atBottom = () => { const el = box.value?.closest('.mbody'); return !el || el.scrollHeight - el.scrollTop - el.clientHeight < 90; };
async function toBottom(smooth = false) {
    await nextTick();
    const el = box.value?.closest('.mbody');
    if (el) el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
    below.value = 0;
}
async function openThread(id) {
    try {
        const { data } = await axios.get(route('mensajes.feed', id));
        current.value = { thread: data.thread, items: data.items };
        seenUpTo.value = data.seen_up_to ?? 0;
        typing.value = data.typing;
        const c = conversations.value.find((x) => x.id === id);
        if (c) c.unread = 0;
        history.replaceState(history.state, '', route('app.mensajes', { conversacion: id }));
        lastActivity = Date.now();
        toBottom();
        schedule(0);
    } catch (e) { message.error('No se pudo abrir la conversación.'); }
}
let polling = false;
async function poll() {
    if (!current.value || polling) return;
    polling = true;
    const id = current.value.thread.id;
    try {
        const { data } = await axios.get(route('mensajes.feed', id), { params: { desde: lastId(), leer: document.hidden ? 0 : 1 } });
        if (current.value?.thread.id !== id) return;
        seenUpTo.value = data.seen_up_to ?? seenUpTo.value;
        typing.value = data.typing;
        const known = new Set(current.value.items.map((m) => m.id));
        const fresh = data.items.filter((m) => !known.has(m.id));
        if (fresh.length) {
            const bottom = atBottom();
            let list = current.value.items;
            for (const n of fresh.filter((m) => m.mine)) {
                const pend = list.find((m) => m.state === 'sending' && m.body.trim() === n.body.trim());
                if (pend) list = list.filter((m) => m !== pend);
            }
            current.value.items = [...list, ...fresh];
            lastActivity = Date.now();
            if (bottom) toBottom(true); else below.value += fresh.filter((m) => !m.mine).length;
        }
    } catch (e) { /* reintento */ } finally { polling = false; }
}
let tChat = null;
function schedule(wait = null) {
    clearTimeout(tChat);
    if (!current.value) return;
    const idle = Date.now() - lastActivity;
    const ms = wait ?? (document.hidden ? 15000 : typing.value || idle < 30000 ? 2500 : idle < 120000 ? 5000 : 9000);
    tChat = setTimeout(async () => { await poll(); schedule(); }, ms);
}
async function send() {
    const body = text.value.trim();
    if (!body || !current.value) return;
    const temp = { id: 't' + Date.now(), body, mine: true, at: new Date().toISOString(), state: 'sending' };
    current.value.items.push(temp);
    text.value = '';
    toBottom(true);
    lastActivity = Date.now();
    try {
        const { data } = await axios.post(route('mensajes.reply', current.value.thread.id), { body }, { headers: { Accept: 'application/json' } });
        const i = current.value.items.indexOf(temp);
        if (i >= 0 && !current.value.items.some((m) => m.id === data.item.id)) current.value.items.splice(i, 1, data.item);
        else if (i >= 0) current.value.items.splice(i, 1);
        loadList();
    } catch (e) {
        temp.state = 'error';
        message.error('No se pudo enviar. Toca el mensaje para reintentar.');
    }
}
function retry(m) {
    if (m.state !== 'error') return;
    current.value.items = current.value.items.filter((x) => x !== m);
    text.value = m.body;
    send();
}
function onType() {
    if (!current.value || Date.now() - lastPing < 3000) return;
    lastPing = Date.now();
    axios.post(route('mensajes.escribiendo', current.value.thread.id)).catch(() => {});
}
const time = (iso) => (iso ? new Date(iso).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }) : '');
const dayOf = (iso) => (iso ? new Date(iso).toDateString() : '');
const dayLabel = (iso) => {
    const d = new Date(iso), now = new Date();
    if (d.toDateString() === now.toDateString()) return 'Hoy';
    const y = new Date(now); y.setDate(now.getDate() - 1);
    if (d.toDateString() === y.toDateString()) return 'Ayer';
    return d.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long' });
};

// ================= Nuevo mensaje =================
const compose = ref({ open: false, sending: false, recipient_id: undefined, student_id: props.students?.[0]?.value ?? null, kind: 'mensaje', subject: '', body: '', meeting_at: null, error: '' });
const openCompose = () => (compose.value = { ...compose.value, open: true, error: '', subject: '', body: '', recipient_id: undefined, meeting_at: null });
async function sendNew() {
    const c = compose.value;
    if (!c.recipient_id) { c.error = 'Elige a quién le escribes.'; return; }
    if (!c.subject.trim() || !c.body.trim()) { c.error = 'Escribe el asunto y el mensaje.'; return; }
    c.sending = true; c.error = '';
    try {
        const { data } = await axios.post(route('mensajes.store'), {
            recipient_id: c.recipient_id, student_id: c.student_id, kind: c.kind, subject: c.subject.trim(), body: c.body.trim(), meeting_at: c.kind === 'reunion' ? c.meeting_at : null,
        }, { headers: { Accept: 'application/json' } });
        c.open = false;
        await loadList();
        openThread(data.id);
    } catch (e) {
        c.error = Object.values(e.response?.data?.errors ?? {})[0]?.[0] ?? 'No se pudo enviar el mensaje.';
    } finally { c.sending = false; }
}

let tList = null;
const onVisible = () => { if (!document.hidden) { loadList(); if (current.value) schedule(0); } };
onMounted(async () => {
    await loadList();
    if (props.open) openThread(props.open);
    else if (props.to && props.recipients.some((r) => r.value === props.to)) {
        history.replaceState(history.state, '', location.pathname);
        openCompose();
        compose.value.recipient_id = props.to;
    }
    tList = setInterval(() => { if (!current.value && !document.hidden) loadList(); }, 15000);
    document.addEventListener('visibilitychange', onVisible);
});
onBeforeUnmount(() => { clearInterval(tList); clearTimeout(tChat); clearTimeout(tSearch); document.removeEventListener('visibilitychange', onVisible); });
</script>

<template>
    <MobileLayout :title="current ? current.thread.other : 'Mensajes'" :subtitle="current ? current.thread.subject : unreadTotal ? `${unreadTotal} sin leer` : ''"
        :back="current ? route('app.mensajes') : null" :tint="current ? kindOf(current.thread.kind).c : null">
        <!-- ===== Bandeja ===== -->
        <div v-if="!current" class="ib">
            <label class="ib__search"><SearchOutlined /><input v-model="search" placeholder="Buscar persona o asunto" @input="searchLater" /></label>
            <div class="ib__tabs">
                <button type="button" :class="{ on: filter === 'todos' }" @click="filter = 'todos'">Todos</button>
                <button type="button" :class="{ on: filter === 'noleidos' }" @click="filter = 'noleidos'">No leídos <i v-if="unreadTotal">{{ unreadTotal }}</i></button>
            </div>
            <p v-if="loading" class="ib__empty"><LoadingOutlined /> Cargando…</p>
            <div v-else-if="!shown.length" class="ib__empty">
                <span class="ib__big"><InboxOutlined /></span>
                <b>{{ filter === 'noleidos' ? 'No tienes mensajes sin leer' : 'Aún no tienes mensajes' }}</b>
                <small>Escribe a {{ teacherApp ? 'padres, alumnos o a la dirección' : 'tus profesores o a la dirección' }} con el botón <b>Nuevo</b>.</small>
            </div>
            <button v-for="c in shown" :key="c.id" v-ripple type="button" class="cv" :class="{ unread: c.unread }" @click="openThread(c.id)">
                <span class="cv__av" :style="{ background: avColor(c.other) }">{{ c.other_initials }}<i :style="{ background: kindOf(c.kind).c }"><component :is="kindOf(c.kind).icon" /></i></span>
                <span class="cv__t">
                    <span class="cv__top"><b>{{ c.other }}</b><small>{{ when(c.last_at) }}</small></span>
                    <span class="cv__sub">{{ c.subject }}<template v-if="c.student"> · {{ c.student }}</template></span>
                    <span class="cv__last"><CheckOutlined v-if="c.last_mine" /> {{ c.last }}</span>
                </span>
                <em v-if="c.unread" class="cv__n">{{ c.unread }}</em>
            </button>
        </div>

        <!-- ===== Chat ===== -->
        <div v-else ref="box" class="ch">
            <div class="ch__head" :style="{ '--k': kindOf(current.thread.kind).c }">
                <span><component :is="kindOf(current.thread.kind).icon" /> {{ current.thread.kind_label }}</span>
                <span v-if="current.thread.student"><UserOutlined /> {{ current.thread.student }}</span>
                <span v-if="current.thread.meeting_at"><CalendarOutlined /> {{ current.thread.meeting_at }}</span>
            </div>
            <template v-for="(m, i) in current.items" :key="m.id">
                <div v-if="i === 0 || dayOf(m.at) !== dayOf(current.items[i - 1].at)" class="ch__day"><span>{{ dayLabel(m.at) }}</span></div>
                <div class="bb" :class="{ mine: m.mine, err: m.state === 'error' }" @click="retry(m)">
                    <p>{{ m.body }}</p>
                    <small>{{ time(m.at) }}
                        <template v-if="m.mine">
                            <LoadingOutlined v-if="m.state === 'sending'" />
                            <CloseOutlined v-else-if="m.state === 'error'" />
                            <span v-else class="ck" :class="{ seen: seenUpTo >= m.id }"><CheckOutlined /><CheckOutlined /></span>
                        </template>
                    </small>
                </div>
            </template>
            <div v-if="typing" class="bb typing"><span /><span /><span /></div>
            <button v-if="below" type="button" class="ch__below" @click="toBottom(true)"><ArrowDownOutlined /> {{ below }} nuevo{{ below === 1 ? '' : 's' }}</button>
        </div>

        <template v-if="!current" #fab>
            <button v-ripple type="button" class="fab" @click="openCompose"><EditOutlined /> Nuevo</button>
        </template>

        <!-- Escribir en el chat (reemplaza la navegación inferior) -->
        <template v-if="current" #bottom>
            <div v-if="current.thread.readonly" class="cp cp--ro">Conversación de tu hijo(a): solo consulta.</div>
            <form v-else class="cp" @submit.prevent="send">
                <textarea v-model="text" rows="1" maxlength="5000" placeholder="Escribe un mensaje" @input="onType" @keydown.enter.exact.prevent="send" />
                <button v-ripple type="submit" class="cp__send" :disabled="!text.trim()" aria-label="Enviar"><SendOutlined /></button>
            </form>
        </template>

        <!-- Hoja: mensaje nuevo -->
        <template #sheet>
            <Transition name="fade"><div v-if="compose.open" class="scrim" @click="compose.open = false" /></Transition>
            <Transition name="up">
                <section v-if="compose.open" class="nw">
                    <i class="nw__grab" />
                    <h3><EditOutlined /> Mensaje nuevo</h3>
                    <label class="nw__f"><span>Para</span>
                        <a-select v-model:value="compose.recipient_id" :options="recipients" show-search option-filter-prop="label" placeholder="Busca a la persona" size="large"
                            :get-popup-container="(t) => t.parentNode" />
                    </label>
                    <label v-if="students?.length > 1" class="nw__f"><span>Sobre</span>
                        <a-select v-model:value="compose.student_id" :options="students" size="large" :get-popup-container="(t) => t.parentNode" />
                    </label>
                    <div class="nw__kinds">
                        <button v-for="k in kinds" :key="k.value" type="button" :class="{ on: compose.kind === k.value }" :style="{ '--k': kindOf(k.value).c }" @click="compose.kind = k.value">
                            <component :is="kindOf(k.value).icon" /> {{ k.label }}
                        </button>
                    </div>
                    <label v-if="compose.kind === 'reunion'" class="nw__f"><span>Fecha propuesta</span>
                        <a-date-picker v-model:value="compose.meeting_at" show-time value-format="YYYY-MM-DD HH:mm" format="D MMM YYYY, HH:mm" size="large" style="width: 100%" input-read-only />
                    </label>
                    <label class="nw__f"><span>Asunto</span><input v-model="compose.subject" maxlength="150" placeholder="¿De qué se trata?" /></label>
                    <label class="nw__f"><span>Mensaje</span><textarea v-model="compose.body" rows="4" maxlength="5000" placeholder="Escribe tu mensaje" /></label>
                    <p v-if="compose.error" class="nw__err">{{ compose.error }}</p>
                    <div class="nw__act">
                        <button v-ripple type="button" class="btn out" @click="compose.open = false">Cancelar</button>
                        <button v-ripple type="button" class="btn fill" :disabled="compose.sending" @click="sendNew"><LoadingOutlined v-if="compose.sending" /><SendOutlined v-else /> Enviar</button>
                    </div>
                </section>
            </Transition>
        </template>
    </MobileLayout>
</template>

<style scoped>
.ib { padding: 6px 14px 110px; display: flex; flex-direction: column; gap: 8px; }
.ib__search { display: flex; align-items: center; gap: 10px; height: 48px; padding: 0 16px; border-radius: 16px; background: var(--m-surface); box-shadow: var(--m-shadow); color: var(--m-on-var); }
.ib__search input { flex: 1; border: 0; outline: 0; background: none; font: inherit; font-size: 15px; color: var(--m-on); }
.ib__tabs { display: flex; gap: 6px; padding: 4px 0 2px; }
.ib__tabs button { border: 0; border-radius: 99px; padding: 7px 14px; font-weight: 700; font-size: 13px; background: var(--m-surface-2); color: var(--m-on-var); cursor: pointer; }
.ib__tabs button.on { background: linear-gradient(135deg, #1d7fc9, #12a4a0); color: #fff; }
.ib__tabs i { font-style: normal; margin-left: 4px; background: #e8533b; color: #fff; padding: 0 7px; border-radius: 99px; font-size: 11px; }
.ib__empty { display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center; padding: 40px 20px; color: var(--m-on-var); }
.ib__big { width: 64px; height: 64px; border-radius: 20px; display: grid; place-items: center; font-size: 28px; color: #fff; background: linear-gradient(135deg, #12a4a0, #1d7fc9); margin-bottom: 6px; }
.ib__empty b { color: var(--m-on); font-size: 15px; }
.ib__empty small { font-size: 13px; }
.cv { display: flex; align-items: center; gap: 12px; padding: 12px; border: 0; border-radius: 20px; background: var(--m-surface); box-shadow: var(--m-shadow); text-align: left; cursor: pointer; color: var(--m-on); }
.cv.unread { background: linear-gradient(90deg, #eaf4fc, #fff 70%); }
.cv__av { position: relative; width: 48px; height: 48px; border-radius: 50%; display: grid; place-items: center; color: #fff; font-weight: 800; font-size: 16px; flex: none; }
.cv__av i { position: absolute; right: -3px; bottom: -3px; width: 20px; height: 20px; border-radius: 50%; display: grid; place-items: center; font-size: 10px; color: #fff; border: 2px solid #fff; font-style: normal; }
.cv__t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
.cv__top { display: flex; align-items: baseline; gap: 8px; }
.cv__top b { flex: 1; min-width: 0; font-size: 14.5px; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cv__top small { font-size: 11.5px; color: var(--m-on-var); flex: none; }
.cv.unread .cv__top small { color: #1d7fc9; font-weight: 800; }
.cv__sub { font-size: 12.5px; font-weight: 700; color: #3a4a60; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cv__last { font-size: 12.5px; color: var(--m-on-var); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cv.unread .cv__last { color: var(--m-on); font-weight: 600; }
.cv__n { flex: none; min-width: 22px; height: 22px; padding: 0 7px; border-radius: 99px; background: #1d7fc9; color: #fff; font-style: normal; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
.fab { position: absolute; right: 18px; bottom: 96px; z-index: 6; display: inline-flex; align-items: center; gap: 8px; height: 56px; padding: 0 22px; border: 0; border-radius: 18px; cursor: pointer;
    font-size: 15px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #12a4a0, #1d7fc9); box-shadow: 0 14px 26px -12px rgba(18, 164, 160, .9); }

.ch { padding: 8px 12px 18px; display: flex; flex-direction: column; gap: 4px; min-height: 100%;
    background: radial-gradient(600px 300px at 100% 0, color-mix(in srgb, var(--m-primary) 8%, transparent), transparent 70%); }
.ch__head { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; margin-bottom: 6px; }
.ch__head span { display: inline-flex; gap: 5px; align-items: center; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 99px; background: var(--m-surface); color: var(--k); box-shadow: var(--m-shadow); }
.ch__day { display: flex; justify-content: center; margin: 10px 0 4px; }
.ch__day span { font-size: 11.5px; font-weight: 700; color: var(--m-on-var); background: var(--m-surface-2); padding: 3px 12px; border-radius: 99px; text-transform: capitalize; }
.bb { align-self: flex-start; max-width: 82%; padding: 9px 12px 6px; border-radius: 18px 18px 18px 6px; background: var(--m-surface); box-shadow: 0 1px 2px rgba(15, 31, 51, .08); }
.bb p { margin: 0; font-size: 14.5px; line-height: 1.45; white-space: pre-wrap; word-break: break-word; color: var(--m-on); }
.bb small { display: flex; justify-content: flex-end; align-items: center; gap: 4px; font-size: 10.5px; color: var(--m-on-var); margin-top: 2px; }
.bb.mine { align-self: flex-end; border-radius: 18px 18px 6px 18px; background: linear-gradient(135deg, #1d7fc9, #0f5a99); }
.bb.mine p { color: #fff; }
.bb.mine small { color: rgba(255, 255, 255, .8); }
.bb.err { background: #fdeaea; cursor: pointer; }
.bb.err p { color: #b3261e; }
.ck { display: inline-flex; }
.ck .anticon + .anticon { margin-left: -6px; }
.ck.seen { color: #9fe3ff; }
.bb.typing { display: flex; gap: 4px; padding: 12px 14px; }
.bb.typing span { width: 7px; height: 7px; border-radius: 50%; background: #94a3b8; animation: dot 1.2s infinite; }
.bb.typing span:nth-child(2) { animation-delay: .2s; } .bb.typing span:nth-child(3) { animation-delay: .4s; }
@keyframes dot { 0%, 60%, 100% { opacity: .3; transform: translateY(0); } 30% { opacity: 1; transform: translateY(-3px); } }
.ch__below { position: sticky; bottom: 8px; align-self: center; border: 0; border-radius: 99px; padding: 7px 14px; font-weight: 800; font-size: 12.5px; color: #fff; background: #1d7fc9;
    box-shadow: 0 8px 18px -8px rgba(29, 127, 201, .9); cursor: pointer; }

.cp { flex: none; display: flex; align-items: flex-end; gap: 8px; padding: 8px 10px calc(8px + env(safe-area-inset-bottom)); background: var(--m-surface); box-shadow: 0 -8px 20px -16px rgba(15, 31, 51, .5); }
.cp--ro { justify-content: center; font-size: 13px; font-weight: 600; color: var(--m-on-var, #64748b); padding: 14px; }
.cp textarea { flex: 1; min-height: 44px; max-height: 120px; resize: none; border: 0; outline: 0; border-radius: 22px; padding: 11px 16px; font: inherit; font-size: 15px; background: var(--m-surface-2); color: var(--m-on); field-sizing: content; }
.cp__send { width: 46px; height: 46px; border-radius: 50%; border: 0; flex: none; display: grid; place-items: center; font-size: 18px; color: #fff; cursor: pointer;
    background: linear-gradient(135deg, #12a4a0, #1d7fc9); box-shadow: 0 8px 16px -8px rgba(29, 127, 201, .9); }
.cp__send:disabled { opacity: .45; cursor: default; }

.scrim { position: absolute; inset: 0; background: rgba(15, 31, 51, .45); z-index: 20; }
.nw { position: absolute; left: 0; right: 0; bottom: 0; z-index: 21; max-height: 92%; overflow-y: auto; background: var(--m-surface); border-radius: 28px 28px 0 0;
    padding: 8px 18px calc(18px + env(safe-area-inset-bottom)); display: flex; flex-direction: column; gap: 12px; box-shadow: 0 -16px 40px -16px rgba(15, 31, 51, .4); }
.nw__grab { align-self: center; width: 40px; height: 5px; border-radius: 3px; background: var(--m-outline-var); margin-bottom: 4px; }
.nw h3 { margin: 0; font-size: 19px; font-weight: 800; display: flex; gap: 10px; align-items: center; color: var(--m-on); }
.nw h3 .anticon { width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #12a4a0, #1d7fc9); font-size: 16px; }
.nw__f { display: flex; flex-direction: column; gap: 6px; }
.nw__f > span { font-size: 12.5px; font-weight: 800; color: var(--m-on-var); }
.nw__f input, .nw__f textarea { border: 1.5px solid var(--m-outline-var); border-radius: 14px; padding: 11px 14px; font: inherit; font-size: 15px; outline: 0; background: var(--m-surface-1); resize: vertical; }
.nw__f input:focus, .nw__f textarea:focus { border-color: var(--m-primary); background: #fff; }
.nw__f :deep(.ant-select-selector) { border-radius: 14px !important; }
.nw__kinds { display: flex; gap: 6px; flex-wrap: wrap; }
.nw__kinds button { display: inline-flex; gap: 6px; align-items: center; border: 1.5px solid var(--m-outline-var); background: #fff; border-radius: 99px; padding: 7px 13px; font-size: 13px; font-weight: 700; color: var(--m-on-var); cursor: pointer; }
.nw__kinds button.on { border-color: var(--k); background: color-mix(in srgb, var(--k) 12%, #fff); color: var(--k); }
.nw__err { margin: 0; color: var(--m-error); font-size: 13px; font-weight: 700; }
.nw__act { display: flex; gap: 10px; }
.btn { flex: 1; height: 50px; border: 0; border-radius: 16px; font-size: 15px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
.btn.out { background: var(--m-primary-c); color: var(--m-primary-d); }
.btn.fill { color: #fff; background: linear-gradient(135deg, #12a4a0, #1d7fc9); }
.btn:disabled { opacity: .5; }
.fade-enter-active, .fade-leave-active { transition: opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.up-enter-active, .up-leave-active { transition: transform .25s cubic-bezier(.2, 0, 0, 1); }
.up-enter-from, .up-leave-to { transform: translateY(100%); }
</style>
