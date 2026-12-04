<script setup>
/** Examen del alumno en la app (formulario tipo Google Forms). */
import MobileLayout from '@/Layouts/MobileLayout.vue';
import ExamTaker from '@/Components/Classroom/ExamTaker.vue';

const props = defineProps({ student: Object, children: Array, isGuardian: Boolean, exam: Object, attempt: Object, canAnswer: Boolean });
</script>

<template>
    <MobileLayout :title="exam.title" subtitle="Examen" :back="route('app.tarea', exam.id)" tint="#6d44cf">
        <ExamTaker :exam="exam" :attempt="attempt" :can-answer="canAnswer" app />
    </MobileLayout>
</template>
