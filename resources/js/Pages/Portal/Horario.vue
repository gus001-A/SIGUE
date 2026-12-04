<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { MailOutlined, ScheduleOutlined, ClockCircleOutlined, EnvironmentOutlined, UserOutlined, ReadOutlined, TeamOutlined } from '@ant-design/icons-vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalHeader from '@/Components/PortalHeader.vue';
import SemanaHorario from '@/Components/SemanaHorario.vue';

const props = defineProps({ student: Object, children: Array, isGuardian: Boolean, schedule: Array, days: Object, teachers: Array, break: { type: Object, default: null } });
const PALETTE = ['#1d7fc9', '#14a39a', '#2e9b43', '#f39200', '#e3262b', '#7c4ddb', '#e0457b', '#0f5a99'];
const colorOf = (subject) => PALETTE[Math.max(0, props.teachers.findIndex((t) => t.subject === subject)) % PALETTE.length];
/** Clases para la cuadrícula alineada por hora (el receso lo pone el componente en su propia fila). */
const items = computed(() => props.schedule.map((s) => ({
    day: s.day, starts_at: s.starts_at, ends_at: s.ends_at, title: s.subject, color: colorOf(s.subject),
    lines: [{ icon: UserOutlined, text: s.teacher }, { icon: EnvironmentOutlined, text: s.room }],
})));
const canMessage = usePage().props.auth.permissions.includes('mensajes.usar');
</script>

<template>
    <AppLayout title="Horario">
        <PortalHeader :student="student" :children="children" :is-guardian="isGuardian" title="Horario y docentes" />

        <div class="sg-row-fill">
            <a-card :bordered="false" class="sg-fill" style="flex: 1; min-width: 0">
                <template #title><span class="sg-card-title" style="--c: #14a39a"><ScheduleOutlined /> Horario semanal</span></template>
                <div class="sg-scroll">
                    <a-empty v-if="!schedule.length" description="Sin horario registrado" />
                    <SemanaHorario v-else :items="items" :days="days" :break="props.break" />
                </div>
            </a-card>

            <a-card :bordered="false" class="sg-fill teachers">
                <template #title><span class="sg-card-title" style="--c: #7c4ddb"><TeamOutlined /> Docentes</span></template>
                <div class="sg-scroll">
                    <div v-for="t in teachers" :key="t.subject" class="sg-li" :style="{ '--c': colorOf(t.subject) }">
                        <span class="sg-li__ic"><ReadOutlined /></span>
                        <span class="sg-li__txt"><b>{{ t.subject }}</b><small>{{ t.teacher || 'Sin docente asignado' }}</small></span>
                        <a-tooltip v-if="canMessage && t.user_id" title="Enviar mensaje"><Link :href="route('mensajes.index', { para: t.user_id })"><a-button class="sg-ab green" size="small"><MailOutlined /></a-button></Link></a-tooltip>
                    </div>
                </div>
            </a-card>
        </div>
    </AppLayout>
</template>

<style scoped>
.brk { display: flex; justify-content: space-between; align-items: center; margin: 6px 0; padding: 6px 10px; border-radius: 10px; font-size: 12px; color: #b45309; border: 1px dashed #f5c26b;
    background: repeating-linear-gradient(135deg, #fff7e6, #fff7e6 8px, #fdecc8 8px, #fdecc8 16px); }
.brk b { letter-spacing: .04em; }
.teachers { width: 300px; flex: none; }
@media (max-width: 900px) { .teachers { width: 100%; } }
</style>
