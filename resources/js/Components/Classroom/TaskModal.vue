<script setup>
/**
 * Detalle completo del trabajo de clase al darle clic en el tablón: instrucciones, vista previa de los
 * archivos y videos, rúbrica, ajustes del examen, datos de la entrega y avance; con Calificar, Editar y Eliminar.
 */
import { computed } from 'vue';
import {
    FileTextOutlined, ProjectOutlined, ExperimentOutlined, FormOutlined, CalendarOutlined, TrophyOutlined, TagOutlined, FolderOutlined,
    InboxOutlined, CheckCircleOutlined, CommentOutlined, LinkOutlined, EditOutlined, DeleteOutlined, CheckSquareOutlined, EyeInvisibleOutlined,
    EyeOutlined, ClockCircleOutlined, BellOutlined, FieldTimeOutlined, ScheduleOutlined, GoogleOutlined, PaperClipOutlined, TableOutlined, HourglassOutlined,
} from '@ant-design/icons-vue';
import SgModal from '@/Components/SgModal.vue';
import FilePreview from '@/Components/FilePreview.vue';

const props = defineProps({
    open: Boolean, item: { type: Object, default: null }, teacher: { type: String, default: '' },
    periods: { type: Array, default: () => [] },
});
const emit = defineEmits(['update:open', 'grade', 'edit', 'remove']);
const T = {
    tarea: { i: FileTextOutlined, c: '#1e8e3e', l: 'Tarea' }, proyecto: { i: ProjectOutlined, c: '#7c4ddb', l: 'Proyecto' },
    actividad: { i: ExperimentOutlined, c: '#12a4a0', l: 'Actividad' }, examen: { i: FormOutlined, c: '#1967d2', l: 'Examen' },
};
const REMIND = { 60: '1 hora antes', 180: '3 horas antes', 720: '12 horas antes', 1440: '1 día antes', 2880: '2 días antes', 4320: '3 días antes', 10080: '1 semana antes' };
const t = computed(() => T[props.item?.type] ?? T.tarea);
const a = computed(() => props.item ?? {});
const periodo = computed(() => props.periods.find((p) => p.value === a.value.period_id)?.label ?? '—');
const pend = computed(() => Math.max(0, (a.value.students_total ?? 0) - (a.value.submissions_count ?? 0)));
const pct = computed(() => (a.value.students_total ? Math.round((a.value.submissions_count / a.value.students_total) * 100) : 0));
const videos = computed(() => (a.value.links ?? []).filter((l) => l.youtube));
const otros = computed(() => (a.value.links ?? []).filter((l) => !l.youtube));
const rubMax = computed(() => (a.value.rubric ?? []).reduce((s, c) => s + Math.max(0, ...c.levels.map((l) => l.points)), 0));
const act = (e) => { emit('update:open', false); emit(e, props.item); };
</script>

<template>
    <SgModal :open="open" :title="a.title ?? ''" :subtitle="item ? `${t.l} · publicada por ${teacher || 'ti'} el ${a.created_label || a.created_date}` : ''" :icon="t.i"
        :color="`linear-gradient(135deg, ${t.c}, color-mix(in srgb, ${t.c} 60%, #0b2f55))`" width="min(1240px, 97vw)" :footer="false" @update:open="emit('update:open', $event)">
        <div v-if="item" class="tm" :style="{ '--k': t.c }">
            <!-- Columna principal -->
            <div class="tm__main">
                <p v-if="!a.is_published" class="tm__draft"><EyeInvisibleOutlined /> Borrador: tus alumnos todavía no lo ven.</p>
                <section class="tm__sec">
                    <h4><FileTextOutlined /> Instrucciones</h4>
                    <p v-if="a.description" class="tm__desc">{{ a.description }}</p>
                    <p v-else class="tm__none">Sin instrucciones.</p>
                </section>

                <section v-if="a.files?.length" class="tm__sec">
                    <h4><PaperClipOutlined /> Archivos <em>{{ a.files.length }}</em></h4>
                    <div class="tm__files"><FilePreview v-for="f in a.files" :key="f.url" :file="f" :height="150" subtitle="Archivo de la tarea" /></div>
                </section>

                <section v-if="videos.length" class="tm__sec">
                    <h4><EyeOutlined /> Videos <em>{{ videos.length }}</em></h4>
                    <div class="tm__vids">
                        <div v-for="l in videos" :key="l.url" class="tm__vid">
                            <iframe :src="`https://www.youtube-nocookie.com/embed/${l.youtube}`" :title="l.title" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen />
                            <a :href="l.url" target="_blank" rel="noopener">{{ l.title }}</a>
                        </div>
                    </div>
                </section>

                <section v-if="otros.length" class="tm__sec">
                    <h4><LinkOutlined /> Enlaces</h4>
                    <div class="tm__links">
                        <a v-for="l in otros" :key="l.url" :href="l.url" target="_blank" rel="noopener">
                            <span class="tm__lic"><GoogleOutlined v-if="l.kind === 'drive'" /><LinkOutlined v-else /></span>
                            <span class="tm__lt"><b>{{ l.title }}</b><small>{{ l.host }}</small></span>
                        </a>
                    </div>
                </section>

                <section v-if="a.rubric?.length" class="tm__sec">
                    <h4><TableOutlined /> Rúbrica <em>{{ rubMax }} pts</em></h4>
                    <div class="tm__rub">
                        <div v-for="(c, ci) in a.rubric" :key="ci" class="tm__rc">
                            <div class="tm__rn"><b>{{ c.name }}</b><small v-if="c.description">{{ c.description }}</small></div>
                            <div class="tm__rl">
                                <span v-for="(l, li) in c.levels" :key="li"><b>{{ l.points }} pts</b>{{ l.label }}<small v-if="l.description">{{ l.description }}</small></span>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="a.type === 'examen' && a.quiz" class="tm__sec">
                    <h4><FormOutlined /> Examen</h4>
                    <div class="tm__chips">
                        <span><FormOutlined /> {{ a.question_count ?? 0 }} preguntas</span>
                        <span><HourglassOutlined /> {{ a.quiz.time_limit ? `${a.quiz.time_limit} min` : 'Sin límite de tiempo' }}</span>
                        <span v-if="a.quiz.shuffle_questions">Preguntas en orden aleatorio</span>
                        <span v-if="a.quiz.shuffle_options">Opciones en orden aleatorio</span>
                        <span>{{ a.quiz.release === 'revision' ? 'Calificación al revisar' : 'Calificación inmediata' }}</span>
                        <span v-if="a.quiz.show_correct">Muestra las respuestas correctas</span>
                    </div>
                </section>
            </div>

            <!-- Columna lateral: datos y avance -->
            <aside class="tm__side">
                <div class="tm__prog">
                    <div class="tm__ring" :style="{ '--p': pct }"><b>{{ pct }}%</b><small>entregado</small></div>
                    <div class="tm__nums">
                        <span style="--s: #1d7fc9"><b>{{ a.submissions_count }}</b>Entregadas</span>
                        <span style="--s: #e3262b"><b>{{ pend }}</b>Sin entregar</span>
                        <span style="--s: #2e9b43"><b>{{ a.graded_count }}</b>Calificadas</span>
                        <span style="--s: #f39200"><b>{{ a.comments_count ?? 0 }}</b>Comentarios</span>
                    </div>
                </div>
                <dl class="tm__dl">
                    <div><dt><CalendarOutlined /> Entrega</dt><dd :class="{ late: a.overdue }">{{ a.due_full || 'Sin fecha de entrega' }}<small v-if="a.overdue"> · venció</small></dd></div>
                    <div><dt><TrophyOutlined /> Puntos</dt><dd>{{ a.max_score ?? '—' }}</dd></div>
                    <div><dt><ScheduleOutlined /> Periodo</dt><dd>{{ periodo }}</dd></div>
                    <div><dt><TagOutlined /> Criterio</dt><dd>{{ a.criterion || '—' }}</dd></div>
                    <div><dt><FolderOutlined /> Tema</dt><dd>{{ a.topic || 'Sin tema' }}</dd></div>
                    <div><dt><FieldTimeOutlined /> Entregas tarde</dt><dd>{{ a.accept_late ? 'Se aceptan' : 'No se aceptan' }}</dd></div>
                    <div><dt><BellOutlined /> Aviso a alumnos</dt><dd>{{ a.notify_students ? (REMIND[a.remind_before] ? `Sí · recordatorio ${REMIND[a.remind_before]}` : 'Sí') : 'No' }}</dd></div>
                    <div v-if="a.edited_date"><dt><EditOutlined /> Última modificación</dt><dd>{{ a.edited_date }}</dd></div>
                </dl>
                <div class="tm__acts">
                    <a-button type="primary" size="large" block class="tm__grade" @click="act('grade')"><CheckSquareOutlined /> Calificar entregas</a-button>
                    <div class="tm__two">
                        <a-button size="large" @click="act('edit')"><EditOutlined /> Editar</a-button>
                        <a-button danger size="large" @click="act('remove')"><DeleteOutlined /> Eliminar</a-button>
                    </div>
                </div>
            </aside>
        </div>
    </SgModal>
</template>

<style scoped>
.tm { display: grid; grid-template-columns: minmax(0, 1fr) 330px; gap: 20px; align-items: start; }
.tm__main { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
.tm__draft { margin: 0; padding: 8px 12px; border-radius: 12px; background: #fef7e0; color: #b06000; font-weight: 600; font-size: 13px; display: flex; gap: 8px; align-items: center; }
.tm__sec h4 { margin: 0 0 8px; font-size: 14.5px; color: #0b2f55; display: flex; align-items: center; gap: 8px; }
.tm__sec h4 > .anticon { color: var(--k); }
.tm__sec h4 em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #fff; background: var(--k); padding: 1px 8px; border-radius: 99px; }
.tm__desc { margin: 0; white-space: pre-wrap; font-size: 14.5px; color: #1e293b; line-height: 1.6; padding: 14px 16px; border-radius: 14px; background: #f8fafc; border: 1px solid #eef2f7; }
.tm__none { margin: 0; color: #94a3b8; font-size: 13px; }
.tm__files { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; }
.tm__vids { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
.tm__vid { display: flex; flex-direction: column; gap: 6px; }
.tm__vid iframe { width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 12px; background: #000; }
.tm__vid a { font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tm__links { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px; }
.tm__links a { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 12px; border: 1px solid #e6edf5; min-width: 0; }
.tm__links a:hover { border-color: #1d7fc9; }
.tm__lic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: #eaf4fc; color: #1d7fc9; flex: none; }
.tm__lt { display: flex; flex-direction: column; min-width: 0; }
.tm__lt b { font-size: 13px; color: #0b2f55; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tm__lt small { font-size: 11.5px; color: #94a3b8; }
.tm__rub { display: flex; flex-direction: column; gap: 8px; }
.tm__rc { display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 10px; padding: 10px 12px; border-radius: 12px; border: 1px solid #e6edf5; }
.tm__rn { display: flex; flex-direction: column; }
.tm__rn b { font-size: 13.5px; color: #0b2f55; }
.tm__rn small, .tm__rl small { font-size: 11.5px; color: #64748b; }
.tm__rl { display: flex; gap: 6px; flex-wrap: wrap; }
.tm__rl span { flex: 1; min-width: 120px; display: flex; flex-direction: column; padding: 6px 10px; border-radius: 10px; background: color-mix(in srgb, var(--k) 6%, #fff); font-size: 12.5px; color: #334155; }
.tm__rl b { color: var(--k); font-size: 12.5px; }
.tm__chips { display: flex; flex-wrap: wrap; gap: 6px; }
.tm__chips span { display: inline-flex; gap: 6px; align-items: center; padding: 5px 12px; border-radius: 99px; background: #eef4ff; color: #1e3a8a; font-size: 12.5px; font-weight: 600; }
.tm__side { position: sticky; top: 0; display: flex; flex-direction: column; gap: 12px; padding: 14px; border-radius: 16px; background: #f8fafc; border: 1px solid #eef2f7; }
.tm__prog { display: flex; align-items: center; gap: 14px; }
.tm__ring { width: 96px; height: 96px; border-radius: 50%; flex: none; display: flex; flex-direction: column; align-items: center; justify-content: center;
    background: radial-gradient(closest-side, #fff 78%, transparent 80% 100%), conic-gradient(var(--k) calc(var(--p) * 1%), #e2e8f0 0); }
.tm__ring b { font-size: 20px; color: #0b2f55; line-height: 1; }
.tm__ring small { font-size: 10.5px; color: #64748b; font-weight: 600; }
.tm__nums { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.tm__nums span { display: flex; flex-direction: column; padding: 6px 8px; border-radius: 10px; background: #fff; font-size: 11px; color: #64748b; font-weight: 600; border-left: 3px solid var(--s); }
.tm__nums b { font-size: 17px; color: #0b2f55; line-height: 1.1; }
.tm__dl { margin: 0; display: flex; flex-direction: column; border-radius: 12px; background: #fff; border: 1px solid #eef2f7; }
.tm__dl > div { display: flex; flex-direction: column; gap: 1px; padding: 8px 12px; border-top: 1px solid #f1f4f8; }
.tm__dl > div:first-child { border-top: 0; }
.tm__dl dt { font-size: 11.5px; color: #64748b; font-weight: 600; display: flex; gap: 6px; align-items: center; }
.tm__dl dt .anticon { color: var(--k); }
.tm__dl dd { margin: 0; font-size: 13.5px; font-weight: 700; color: #0b2f55; }
.tm__dl dd.late { color: #d93025; }
.tm__acts { display: flex; flex-direction: column; gap: 8px; }
.tm__two { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.tm__grade { background: var(--k) !important; border-color: var(--k) !important; font-weight: 700; }
@media (max-width: 900px) { .tm { grid-template-columns: 1fr; } .tm__side { position: static; } .tm__rc { grid-template-columns: 1fr; } }
</style>
