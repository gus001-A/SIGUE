<script setup>
/** App del docente · Clases: tarjetas como Google Classroom con alumnos y trabajos por calificar. */
import { router } from '@inertiajs/vue3';
import { TeamOutlined, FormOutlined, CheckSquareOutlined, CheckCircleFilled } from '@ant-design/icons-vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { ripple as vRipple, CLASS_THEMES } from '@/lib/ripple';

const props = defineProps({ classes: { type: Array, default: () => [] }, schedule: Array, days: Object });
const color = (i) => props.classes?.[i]?.color || CLASS_THEMES[i % CLASS_THEMES.length];
</script>

<template>
    <MobileLayout title="Clases">
        <div class="pg">
            <p v-if="!classes.length" class="empty">No tienes clases asignadas en este ciclo.</p>
            <article v-for="(c, i) in classes" :key="c.id" class="cc">
                <div v-ripple class="cc__h" :style="{ '--c': color(i) }" @click="router.visit(route('app.docente.clase', c.id))">
                    <b>{{ c.subject }}</b>
                    <span>{{ c.group }}<template v-if="c.level"> · {{ c.level }}</template></span>
                    <small><TeamOutlined /> {{ c.students }} alumnos</small>
                    <i class="d1" /><i class="d2" />
                </div>
                <div class="cc__f">
                    <span v-if="c.to_grade" class="pill warn"><FormOutlined /> {{ c.to_grade }} por calificar</span>
                    <span v-else class="pill ok"><CheckCircleFilled /> Al día</span>
                    <button v-ripple type="button" class="ib" title="Pasar lista" @click="router.visit(route('app.docente.lista', c.id))"><CheckSquareOutlined /></button>
                </div>
            </article>
        </div>
    </MobileLayout>
</template>

<style scoped>
.pg { padding: 6px 16px 28px; display: flex; flex-direction: column; gap: 14px; }
.empty { text-align: center; color: var(--m-on-var); padding: 40px 16px; background: var(--m-surface); border-radius: 22px; box-shadow: var(--m-shadow); font-weight: 500; }
.cc { background: var(--m-surface); border-radius: 22px; overflow: hidden; box-shadow: var(--m-shadow); }
.cc__h { position: relative; overflow: hidden; color: #fff; padding: 16px; display: flex; flex-direction: column; min-height: 112px; cursor: pointer;
    background: linear-gradient(135deg, var(--c) 0%, color-mix(in srgb, var(--c) 70%, #0b1f3a) 100%); }
.cc__h b { position: relative; z-index: 1; font-size: 21px; font-weight: 800; letter-spacing: -.02em; margin-right: 30px; }
.cc__h span { position: relative; z-index: 1; font-size: 13.5px; font-weight: 500; opacity: .95; margin-top: 2px; }
.cc__h small { position: relative; z-index: 1; align-self: flex-start; margin-top: auto; font-size: 12px; font-weight: 700; display: inline-flex; gap: 6px; align-items: center;
    background: rgba(255, 255, 255, .2); padding: 4px 10px; border-radius: 99px; }
.d1, .d2 { position: absolute; border-radius: 50%; pointer-events: none; }
.d1 { width: 170px; height: 170px; right: -55px; top: -80px; background: rgba(255, 255, 255, .16); }
.d2 { width: 90px; height: 90px; right: 64px; bottom: -58px; background: rgba(255, 255, 255, .1); border: 2px solid rgba(255, 255, 255, .18); }
.cc__f { display: flex; align-items: center; justify-content: space-between; padding: 10px 10px 10px 16px; }
.pill { font-size: 12px; font-weight: 800; padding: 5px 11px; border-radius: 99px; display: inline-flex; gap: 6px; align-items: center; }
.pill.warn { background: #fff0db; color: #b35f00; }
.pill.ok { background: #ddf3e5; color: #1f8a4c; }
.ib { width: 42px; height: 42px; border-radius: 13px; border: 0; background: var(--m-primary-c); font-size: 18px; color: var(--m-primary); cursor: pointer; }
</style>
